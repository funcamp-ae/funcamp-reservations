<?php

use App\Jobs\RestoreStoreRentalStock;
use App\Services\PublishStoreFulfillments;
use App\Services\StoreCustomerWhatsAppNotifications;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('store:broadcast-fulfillments', function (PublishStoreFulfillments $fulfillments): void {
    $fulfillments->run();
})->purpose('Broadcast that new store fulfillments are available');

Artisan::command('store:send-customer-whatsapp', function (StoreCustomerWhatsAppNotifications $notifications, WhatsAppService $whatsApp): void {
    $notifications->sendQueued($whatsApp);
})->purpose('Send queued WhatsApp status messages to store customers');

Artisan::command('store:restore-rental-stock', function (RestoreStoreRentalStock $job): void {
    $job->handle();
})->purpose('Return completed rentals to stock at the configured daily time');
