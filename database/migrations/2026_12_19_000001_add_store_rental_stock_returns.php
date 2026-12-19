<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The stock update and return log must commit in the same transaction.
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $engine = DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                ->where('TABLE_NAME', 'store_product_stock')->value('ENGINE');
            if (strcasecmp((string) $engine, 'InnoDB') !== 0) {
                DB::statement('ALTER TABLE store_product_stock ENGINE=InnoDB');
            }
        }

        Schema::table('store_products', function (Blueprint $table): void {
            $table->boolean('is_rentable')->default(false);
        });
        Schema::table('store_order_lines', function (Blueprint $table): void {
            $table->boolean('is_rentable_snapshot')->default(false);
            $table->index(['is_rentable_snapshot', 'id'], 'store_order_lines_rental_scan');
        });
        Schema::table('store_access_settings', function (Blueprint $table): void {
            $table->time('rental_return_time')->nullable();
        });

        Schema::create('store_rental_return_runs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->date('run_date')->primary();
            $table->unsignedInteger('restored_lines')->default(0);
            $table->unsignedBigInteger('restored_units')->default(0);
            $table->dateTime('completed_at')->nullable();
        });
        Schema::create('store_rental_returns', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->unsignedBigInteger('store_order_line_id')->primary();
            $table->unsignedBigInteger('store_order_id');
            $table->unsignedBigInteger('store_product_id');
            $table->unsignedInteger('quantity');
            $table->date('run_date')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_rental_returns');
        Schema::dropIfExists('store_rental_return_runs');
        Schema::table('store_access_settings', fn (Blueprint $table) => $table->dropColumn('rental_return_time'));
        Schema::table('store_order_lines', function (Blueprint $table): void {
            $table->dropIndex('store_order_lines_rental_scan');
            $table->dropColumn('is_rentable_snapshot');
        });
        Schema::table('store_products', fn (Blueprint $table) => $table->dropColumn('is_rentable'));
    }
};
