<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\WhatsappMessageTemplate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class StoreCustomerWhatsAppNotifications
{
    private const CHANNEL = 'customer_wa';

    public const TEMPLATES = [
        'received' => 'store_order_received',
        'preparing' => 'store_order_preparing',
        'completed' => 'store_order_completed',
    ];

    public const PLACEHOLDERS = [
        'ar' => [
            'customer' => '[اسم العميل]',
            'order' => '[رقم الطلب]',
            'camp' => '[نوع المخيم]',
            'date' => '[تاريخ الحجز]',
            'amount' => '[المبلغ]',
            'payment' => '[مدفوع / غير مدفوع]',
            'reservation' => '[رقم الحجز]',
        ],
        'en' => [
            'customer' => '[Customer Name]',
            'order' => '[Order ID]',
            'camp' => '[Camp Type & Number]',
            'date' => '[Booking Date]',
            'amount' => '[Amount]',
            'payment' => '[Paid / Unpaid]',
            'reservation' => '[Reservation ID]',
        ],
    ];

    public function advance(Builder $task, string $from, string $to): bool
    {
        return DB::transaction(function () use ($task, $from, $to): bool {
            $transition = (clone $task)->where('status', $from);
            $fulfillment = (clone $transition)->lockForUpdate()->first();
            if (! $fulfillment || $transition->update(['status' => $to, 'updated_at' => now('UTC')]) !== 1) {
                return false;
            }

            if ($from === 'new' && empty($fulfillment->first_alert_queued_at)) {
                $this->queue([$fulfillment->id], 'received');
            }
            $this->queue([$fulfillment->id], $to === 'delivered' ? 'completed' : 'preparing');

            return true;
        }, 3);
    }

    public function queueReceived(array $fulfillmentIds): void
    {
        $this->queue($fulfillmentIds, 'received');
    }

    public function sendQueued(WhatsAppService $whatsApp): void
    {
        if (! $this->available()) {
            return;
        }

        $alerts = DB::table('store_fulfillment_alerts')->where('channel', self::CHANNEL);
        $queued = (clone $alerts)->where('status', 'queued')->orderBy('id')->limit(25)->get();
        $hasCampSnapshot = $queued->isNotEmpty() && Schema::hasColumn('store_orders', 'camp_name_snapshot');
        foreach ($queued as $notification) {
            $alert = (clone $alerts)->where('id', $notification->id);
            if ((clone $alert)->where('status', 'queued')->update(['status' => 'sending', 'updated_at' => now('UTC')]) !== 1) {
                continue;
            }

            try {
                $status = $this->send($notification, $whatsApp, $hasCampSnapshot);
            } catch (Throwable $failure) {
                $status = 'failed';
                Log::warning('Store customer WhatsApp raised an exception', [
                    'alert_id' => $notification->id,
                    'error_type' => $failure::class,
                ]);
            }
            $alert->update(['status' => $status, 'updated_at' => now('UTC')]);
        }
    }

    private function queue(array $fulfillmentIds, string $kind): void
    {
        if (! $this->available()) {
            return;
        }

        $now = now('UTC');
        $records = DB::table('store_fulfillments as fulfillment')
            ->join('store_orders as orders', 'orders.id', '=', 'fulfillment.store_order_id')
            ->whereIn('fulfillment.id', $fulfillmentIds)
            ->where('orders.icamp_customer_id', '>', 0)
            ->get(['fulfillment.id', 'orders.icamp_customer_id'])
            ->map(fn (object $row): array => [
                'fulfillment_id' => $row->id,
                'recipient_id' => $row->icamp_customer_id,
                'kind' => $kind,
                'channel' => self::CHANNEL,
                'status' => 'queued',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        DB::table('store_fulfillment_alerts')->insertOrIgnore($records->all());
    }

    private function send(object $notification, WhatsAppService $whatsApp, bool $hasCampSnapshot): string
    {
        $recipient = Customer::query()
            ->join('store_orders as orders', 'orders.icamp_customer_id', '=', 'customers.id')
            ->join('store_fulfillments as fulfillment', 'fulfillment.store_order_id', '=', 'orders.id')
            ->where('fulfillment.id', $notification->fulfillment_id)
            ->where('customers.id', $notification->recipient_id)
            ->select('customers.id', 'customers.name', 'customers.phone', 'orders.id as store_order_id',
                'orders.icamp_order_id', 'orders.total_amount');
        if ($hasCampSnapshot) {
            $recipient->addSelect('orders.camp_name_snapshot');
        }
        $customer = $recipient->first();
        $templateKey = self::TEMPLATES[$notification->kind];
        $template = WhatsappMessageTemplate::getByType($templateKey);
        if (! $template || blank($customer?->phone)) {
            Log::warning('Store customer WhatsApp skipped', [
                'alert_id' => $notification->id,
                'template' => $templateKey,
                'reason' => $template ? 'missing_customer_phone' : 'missing_active_template',
            ]);

            return 'skipped';
        }

        $reservation = Order::find($customer->icamp_order_id);
        $reservation?->setRelation('customer', $customer);
        $camp = ($customer->camp_name_snapshot ?? null) ?: $reservation?->services->pluck('name')->unique()->join(' / ');
        $total = BigDecimal::of($customer->total_amount);
        $paid = ! $total->isZero() && DB::table('store_payments')
            ->where('store_order_id', $customer->store_order_id)
            ->where('status', 'paid')->whereNull('refund_status')->exists();
        $payment = $total->isZero() ? 'no_payment_required' : ($paid ? 'paid' : 'unpaid');
        $values = [
            'customer' => $customer->name,
            'order' => $customer->store_order_id,
            'camp' => $camp ?: '—',
            'date' => $reservation?->date ? CarbonImmutable::parse($reservation->date)->format('d/m/Y') : '—',
            'amount' => (string) $total->toScale(2, RoundingMode::HALF_UP),
            'reservation' => $customer->icamp_order_id ?? '—',
        ];
        $replacements = [
            '[Store Order ID]' => $customer->store_order_id,
            '[رقم طلب المتجر]' => $customer->store_order_id,
        ];
        foreach (self::PLACEHOLDERS as $language => $placeholders) {
            $values['payment'] = __('store_requests.'.$payment, [], $language);
            foreach ($placeholders as $field => $placeholder) {
                $replacements[$placeholder] = $values[$field];
            }
        }
        $message = $template->getBilingualMessage(null, $reservation, null, $customer->name, $replacements);

        return $whatsApp->sendTextMessage($customer->phone, $message) ? 'sent' : 'failed';
    }

    private function available(): bool
    {
        return Schema::hasColumns('store_fulfillment_alerts', ['kind', 'channel', 'status']);
    }
}
