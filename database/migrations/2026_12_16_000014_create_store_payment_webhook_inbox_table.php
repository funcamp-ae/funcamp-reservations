<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_payment_webhook_inbox', function (Blueprint $table): void {
            $table->id();
            $table->string('provider_scope', 32);
            $table->string('message_id', 255);
            $table->string('event_type', 128);
            $table->string('checkout_reference', 255);
            $table->string('order_reference', 255)->nullable();
            $table->dateTime('received_at');
            $table->dateTime('available_at');
            $table->dateTime('processed_at')->nullable();

            $table->unique(['provider_scope', 'message_id'], 'store_webhook_message_unique');
            $table->index(['provider_scope', 'processed_at', 'available_at'], 'store_webhook_pending');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_payment_webhook_inbox');
    }
};
