<?php

namespace App\Services;

use App\Events\StoreFulfillmentsChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class PublishStoreFulfillments
{
    public function __construct(
        private StoreFulfillmentWhatsAppNotifier $whatsAppNotifier,
        private StoreCustomerWhatsAppNotifications $customerNotifications,
    ) {}

    public function run(): void
    {
        if (! Schema::hasColumn('store_fulfillments', 'first_alert_queued_at')) {
            return;
        }

        $ids = DB::transaction(function (): array {
            $pending = DB::table('store_fulfillments')->where('status', 'new')->whereNull('first_alert_queued_at');
            $ids = (clone $pending)->orderBy('id')->limit(250)->lockForUpdate()->pluck('id')->all();
            if ($ids !== []) {
                $pending->whereIn('id', $ids)->update(['first_alert_queued_at' => now('UTC')]);
                $this->customerNotifications->queueReceived($ids);
            }

            return $ids;
        }, 3);
        if ($ids === []) {
            return;
        }

        event(new StoreFulfillmentsChanged());

        try {
            $this->whatsAppNotifier->notify($ids);
        } catch (Throwable $failure) {
            Log::warning('Store fulfillment WhatsApp batch failed', [
                'fulfillment_ids' => $ids,
                'error_type' => $failure::class,
            ]);
        }
    }
}
