<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('whatsapp_message_types')->insertOrIgnore([
            ['key' => 'store_order_received', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'store_order_preparing', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'store_order_completed', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        // Keep type keys that may already be used by configured templates.
    }
};
