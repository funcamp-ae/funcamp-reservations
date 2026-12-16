<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_fulfillment_alerts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('fulfillment_id');
            $table->unsignedBigInteger('recipient_id');
            $table->string('channel', 16);
            $table->string('status', 16)->default('queued')->index();
            $table->timestamps();

            $table->unique(['fulfillment_id', 'recipient_id', 'channel'], 'store_fulfillment_alert_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_fulfillment_alerts');
    }
};
