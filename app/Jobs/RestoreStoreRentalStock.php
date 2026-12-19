<?php

namespace App\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class RestoreStoreRentalStock
{
    public function handle(): void
    {
        if (! Schema::hasColumn('store_access_settings', 'rental_return_time') || ! Schema::hasTable('store_rental_returns')) {
            return;
        }

        $time = DB::table('store_access_settings')->where('id', 1)->value('rental_return_time');
        if ($time === null) {
            return;
        }

        $now = CarbonImmutable::now('Asia/Dubai');
        $day = $now->toDateString();
        $cutoff = $now->setTimeFromTimeString($time);
        if ($now->lt($cutoff) || DB::table('store_rental_return_runs')->where('run_date', $day)->exists()) {
            return;
        }

        DB::transaction(function () use ($day, $cutoff): void {
            if (! DB::table('store_rental_return_runs')->insertOrIgnore(['run_date' => $day])) {
                return;
            }

            $lines = DB::table('store_order_lines as line')
                ->join('store_orders as request', 'request.id', '=', 'line.store_order_id')
                ->join('store_fulfillments as fulfillment', 'fulfillment.store_order_id', '=', 'request.id')
                ->join('orders as reservation', 'reservation.id', '=', 'request.icamp_order_id')
                ->leftJoin('store_rental_returns as returned', 'returned.store_order_line_id', '=', 'line.id')
                ->whereNull('returned.store_order_line_id')
                ->where('line.item_type', 'product')->where('line.is_rentable_snapshot', true)
                ->where('request.status', 'confirmed')->where('fulfillment.status', 'delivered')
                ->where('fulfillment.updated_at', '<=', $cutoff->utc())
                ->where('reservation.date', '<=', $day)->whereNotNull('reservation.time_from')->whereNotNull('reservation.time_to')
                ->select('line.id', 'line.store_order_id', 'line.item_id', 'line.quantity', 'reservation.date',
                    'reservation.time_from', 'reservation.time_to');

            $restoredLines = 0;
            $restoredUnits = 0;
            foreach ($lines->lazyById(250, 'line.id', 'id') as $line) {
                $start = CarbonImmutable::parse("{$line->date} {$line->time_from}", 'Asia/Dubai');
                $end = CarbonImmutable::parse("{$line->date} {$line->time_to}", 'Asia/Dubai');
                if ($end->lt($start)) {
                    $end = $end->addDay();
                }
                if ($end->gt($cutoff)) {
                    continue;
                }

                if (! DB::table('store_rental_returns')->insertOrIgnore([
                    'store_order_line_id' => $line->id,
                    'store_order_id' => $line->store_order_id,
                    'store_product_id' => $line->item_id,
                    'quantity' => $line->quantity,
                    'run_date' => $day,
                ])) {
                    continue;
                }

                $updated = DB::table('store_product_stock')->where('store_product_id', $line->item_id)
                    ->where('available_quantity', '<=', 2147483647 - $line->quantity)
                    ->increment('available_quantity', $line->quantity, ['updated_at' => CarbonImmutable::now('UTC')]);
                if ($updated !== 1) {
                    throw new RuntimeException("Could not restore rental stock for store order line {$line->id}.");
                }

                $restoredLines++;
                $restoredUnits += $line->quantity;
            }

            DB::table('store_rental_return_runs')->where('run_date', $day)->update([
                'restored_lines' => $restoredLines,
                'restored_units' => $restoredUnits,
                'completed_at' => CarbonImmutable::now('UTC'),
            ]);
        }, 3);
    }
}
