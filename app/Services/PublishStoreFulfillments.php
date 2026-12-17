<?php

namespace App\Services;

use App\Events\StoreFulfillmentsChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PublishStoreFulfillments
{
    private StoreFulfillmentWhatsAppNotifier $whatsAppNotifier;

    public function __construct(StoreFulfillmentWhatsAppNotifier $whatsAppNotifier)
    {
        $this->whatsAppNotifier = $whatsAppNotifier;
    }

    public function run(): void
    {
        if (! Schema::hasColumn('store_fulfillments', 'first_alert_queued_at')) {
            return;
        }

        $pending = DB::table('store_fulfillments')->where('status', 'new')->whereNull('first_alert_queued_at');
        $ids = (clone $pending)->orderBy('id')->limit(250)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }

        event(new StoreFulfillmentsChanged());
        $this->whatsAppNotifier->notify($ids->all());

        $pending->whereIn('id', $ids)->update(['first_alert_queued_at' => now('UTC')]);
    }
}
