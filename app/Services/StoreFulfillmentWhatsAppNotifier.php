<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class StoreFulfillmentWhatsAppNotifier
{
    private WhatsAppService $whatsApp;

    public function __construct(WhatsAppService $whatsApp)
    {
        $this->whatsApp = $whatsApp;
    }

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
            ->get(['fulfillment.id as fulfillment_id', 'orders.id as order_id']);
        $linesByOrder = DB::table('store_order_lines')
            ->whereIn('store_order_id', $orders->pluck('order_id'))
            ->orderBy('id')
            ->get(['store_order_id', 'item_name_snapshot', 'quantity'])
            ->groupBy('store_order_id');

        foreach ($orders as $order) {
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

                $items = $linesByOrder->get($order->order_id, collect())
                    ->map(fn (object $line): string => $line->item_name_snapshot.' × '.$line->quantity)
                    ->implode(', ');
                $message = "A new store order is ready for fulfillment.\n"
                    ."Order #{$order->order_id}\n"
                    ."Items: {$items}\n"
                    .'Open: '.route('store-fulfillment.index');
                try {
                    $sent = $this->whatsApp->sendTextMessage($recipient->phone, $message);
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
