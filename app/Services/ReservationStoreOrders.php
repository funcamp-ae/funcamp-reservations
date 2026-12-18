<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ReservationStoreOrders
{
    public function __construct(private StoreCustomerWhatsAppNotifications $notifications) {}

    public function forReservation(int $reservationId): ?LengthAwarePaginator
    {
        if (! Schema::hasTable('store_orders')
            || ! Schema::hasTable('store_order_lines')
            || ! Schema::hasColumn('store_payments', 'refund_status')) {
            return null;
        }

        $query = $this->eligibleOrders($reservationId)->select(['id', 'created_at', 'status', 'total_amount', 'currency']);

        if (Schema::hasTable('store_fulfillments')) {
            $query->addSelect(['fulfillment_status' => DB::table('store_fulfillments')->select('status')
                ->whereColumn('store_order_id', 'store_orders.id')]);
        }
        $orders = $query->orderByDesc('id')->paginate(20);

        $lines = DB::table('store_order_lines')
            ->whereIn('store_order_id', $orders->getCollection()->pluck('id'))
            ->orderBy('id')
            ->get(['store_order_id', 'item_type', 'item_name_snapshot', 'quantity'])
            ->groupBy('store_order_id');

        return $orders->through(function (object $order) use ($lines): object {
            $order->lines = $lines->get($order->id, collect());

            return $order;
        });
    }

    public function startFulfillment(int $reservationId, int $storeOrderId): bool
    {
        if (! Schema::hasTable('store_fulfillments') || ! Schema::hasTable('store_orders')
            || ! Schema::hasColumn('store_payments', 'refund_status')) {
            return false;
        }

        $task = DB::table('store_fulfillments')->where('store_order_id', $storeOrderId)
            ->whereIn('store_order_id', $this->eligibleOrders($reservationId)->select('id'));

        return $this->notifications->advance($task, 'new', 'in_progress')
            || $task->exists();
    }

    /** @return array{latest_id: int, unread_count: int} */
    public function newFulfillmentIndicator(int $reservationId, int $afterId = 0): array
    {
        if (! Schema::hasTable('store_fulfillments') || ! Schema::hasTable('store_orders')
            || ! Schema::hasColumn('store_payments', 'refund_status')) {
            return ['latest_id' => 0, 'unread_count' => 0];
        }

        $result = DB::table('store_fulfillments')->where('status', 'new')->where('id', '>', $afterId)
            ->whereIn('store_order_id', $this->eligibleOrders($reservationId)->select('id'))
            ->selectRaw('MAX(id) AS latest_id, COUNT(*) AS unread_count')->first();

        return ['latest_id' => (int) $result->latest_id, 'unread_count' => (int) $result->unread_count];
    }

    private function eligibleOrders(int $reservationId): Builder
    {
        return DB::table('store_orders')->where('icamp_order_id', $reservationId)
            ->where('status', 'confirmed')
            ->where(function (Builder $eligible): void {
                $eligible->where('total_amount', 0)
                    ->orWhereExists(function (Builder $payment): void {
                        $payment->selectRaw('1')->from('store_payments')
                            ->whereColumn('store_payments.store_order_id', 'store_orders.id')
                            ->where('store_payments.status', 'paid')
                            ->whereNull('store_payments.refund_status');
                    });
            });
    }
}
