<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\ReservationStoreOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ReservationStoreOrdersController extends Controller
{
    public function __invoke(Request $request, Order $order, ReservationStoreOrders $storeOrders): View
    {
        abort_unless(Gate::any(['view', 'update'], $order), 403);

        return view('dashboard.funcamp-store.reservation-orders', [
            'order' => $order,
            'viewedFulfillmentId' => $storeOrders->newFulfillmentIndicator($order->getKey())['latest_id'],
            'requests' => $storeOrders->forReservation($order->getKey()),
            'canStartFulfillment' => $this->canStartFulfillment($request->user()),
        ]);
    }

    public function indicator(Request $request, Order $order, ReservationStoreOrders $storeOrders): JsonResponse
    {
        abort_unless(Gate::any(['view', 'update'], $order), 403);

        $input = $request->validate(['after' => ['sometimes', 'integer', 'min:0']]);

        return response()->json($storeOrders->newFulfillmentIndicator($order->getKey(), (int) ($input['after'] ?? 0)))
            ->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request, Order $order, int $storeOrderId, ReservationStoreOrders $storeOrders): RedirectResponse
    {
        abort_unless(Gate::any(['view', 'update'], $order) && $this->canStartFulfillment($request->user()), 403);
        abort_unless($storeOrders->startFulfillment($order->getKey(), $storeOrderId), 404);

        return redirect()->route('orders.my-requests', $order);
    }

    private function canStartFulfillment(User $user): bool
    {
        return $user->isActive() && ($user->getKey() === 1 || $user->hasAnyRole(['employee', 'admin', 'super-admin']));
    }
}
