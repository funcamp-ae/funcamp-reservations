<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['store_products', 'store_services'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'name_en')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('name_en')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['store_products', 'store_services'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'name_en')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('name_en');
                });
            }
        }
    }
};
