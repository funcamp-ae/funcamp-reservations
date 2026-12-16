<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReservationStoreOrders;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ReservationStoreOrdersController extends Controller
{
    public function __invoke(Order $order, ReservationStoreOrders $storeOrders): View
    {
        abort_unless(Gate::any(['view', 'update'], $order), 403);

        return view('dashboard.funcamp-store.reservation-orders', [
            'order' => $order,
            'requests' => $storeOrders->forReservation($order->getKey()),
        ]);
    }
}
