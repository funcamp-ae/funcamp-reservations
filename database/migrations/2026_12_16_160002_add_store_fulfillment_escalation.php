<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_fulfillment_alerts', function (Blueprint $table): void {
            $table->string('kind', 16)->default('new');
            $table->unique(['fulfillment_id', 'kind', 'recipient_id', 'channel'], 'store_fulfillment_alert_kind_unique');
            $table->dropUnique('store_fulfillment_alert_unique');
        });

        Schema::create('store_fulfillment_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedInteger('escalation_minutes');
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('store_fulfillment_alerts')->where('kind', 'escalation')->delete();
        Schema::table('store_fulfillment_alerts', function (Blueprint $table): void {
            $table->unique(['fulfillment_id', 'recipient_id', 'channel'], 'store_fulfillment_alert_unique');
            $table->dropUnique('store_fulfillment_alert_kind_unique');
            $table->dropColumn('kind');
        });

        Schema::dropIfExists('store_fulfillment_settings');
    }
};
