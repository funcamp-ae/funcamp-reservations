<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class StoreFulfillmentWhatsAppNotifier
{
    public function __construct(
        private WhatsAppService $whatsApp,
        private StoreFulfillmentOrderPdf $pdf,
    ) {}

    public function notify(array $fulfillmentIds): void
    {
        if ($fulfillmentIds === [] || ! Schema::hasTable('store_fulfillment_notification_recipients')) {
            return;
        }

        $recipientIds = DB::table('store_fulfillment_notification_recipients')->pluck('recipient_id');
        if ($recipientIds->isEmpty()) {
            return;
        }

        if (! Schema::hasColumns('store_fulfillment_alerts', ['kind', 'channel', 'status'])
            || ! Schema::hasTable('store_orders') || ! Schema::hasTable('store_order_lines')) {
            Log::warning('Store fulfillment WhatsApp tables are unavailable');

            return;
        }

        $recipients = User::query()->whereIn('id', $recipientIds)
            ->where('is_active', true)
            ->whereNotNull('phone')
            ->where('phone', '<>', '')
            ->get(['id', 'phone']);
        if ($recipients->isEmpty()) {
            return;
        }

        $orders = DB::table('store_fulfillments as fulfillment')
            ->join('store_orders as orders', 'orders.id', '=', 'fulfillment.store_order_id')
            ->whereIn('fulfillment.id', $fulfillmentIds)
            ->get(['fulfillment.id as fulfillment_id', 'orders.*']);
        $orderIds = $orders->pluck('id');
        $linesByOrder = DB::table('store_order_lines')
            ->whereIn('store_order_id', $orderIds)
            ->orderBy('id')
            ->get()
            ->groupBy('store_order_id');
        $reservations = Order::with('services:id,name')->whereIn('id', $orders->pluck('icamp_order_id'))
            ->get(['id', 'date'])->keyBy('id');
        $customers = DB::table('customers')->whereIn('id', $orders->pluck('icamp_customer_id'))
            ->get(['id', 'name', 'phone'])->keyBy('id');
        $paidOrders = Schema::hasColumn('store_payments', 'refund_status')
            ? DB::table('store_payments')->whereIn('store_order_id', $orderIds)
                ->where('status', 'paid')->whereNull('refund_status')->distinct()->pluck('store_order_id')->flip()
            : collect();

        foreach ($orders as $order) {
            $reservation = $reservations->get($order->icamp_order_id);
            $camp = ($order->camp_name_snapshot ?? null) ?: $reservation?->services->pluck('name')->unique()->join(' / ');
            $camp = $camp ?: '-';
            $customer = $customers->get($order->icamp_customer_id);
            $lines = $linesByOrder->get($order->id, collect());
            [$payment, $paymentLabel, $indicator] = match (true) {
                (float) $order->total_amount === 0.0 => ['NO PAYMENT REQUIRED', 'لا يتطلب الدفع', '⚪'],
                $paidOrders->has($order->id) => ['PAID', 'مدفوع بالكامل', '🟢'],
                default => ['PAYMENT NOT CONFIRMED', 'الدفع غير مؤكد', '🟠'],
            };
            $message = "🏕️ FUNCAMP / NEW STORE ORDER\n\n"
                ."📍 {$camp}\n"
                ."🧾 Order #{$order->id}\n"
                ."{$indicator} {$payment}";
            $attachment = null;

            foreach ($recipients as $recipient) {
                $now = now();
                $inserted = DB::table('store_fulfillment_alerts')->insertOrIgnore([
                    'fulfillment_id' => $order->fulfillment_id,
                    'kind' => 'new',
                    'recipient_id' => $recipient->id,
                    'channel' => 'whatsapp',
                    'status' => 'queued',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                if ($inserted === 0) {
                    continue;
                }

                try {
                    $attachment ??= $this->pdf->render($order, $lines, $reservation, $customer, $camp, $payment, $paymentLabel);
                    $sent = $this->whatsApp->sendFileContents($recipient->phone, "store-order-{$order->id}.pdf", $attachment, $message);
                } catch (Throwable $failure) {
                    $sent = false;
                    Log::warning('Store fulfillment WhatsApp send raised an exception', [
                        'fulfillment_id' => $order->fulfillment_id,
                        'recipient_id' => $recipient->id,
                        'error_type' => $failure::class,
                    ]);
                }

                DB::table('store_fulfillment_alerts')
                    ->where('fulfillment_id', $order->fulfillment_id)
                    ->where('kind', 'new')
                    ->where('recipient_id', $recipient->id)
                    ->where('channel', 'whatsapp')
                    ->update([
                        'status' => $sent ? 'sent' : 'failed',
                        'updated_at' => now(),
                    ]);

                if (! $sent) {
                    Log::warning('Store fulfillment WhatsApp notification failed', [
                        'fulfillment_id' => $order->fulfillment_id,
                        'recipient_id' => $recipient->id,
                    ]);
                }
            }
        }
    }
}
