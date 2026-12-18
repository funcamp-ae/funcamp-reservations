<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\StoreCustomerWhatsAppNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

final class StoreRequestsController extends Controller
{
    private const TRANSITIONS = [
        'new' => 'in_progress',
        'in_progress' => 'delivered',
        'in_transit' => 'delivered',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([...array_keys(self::TRANSITIONS), 'delivered', 'awaiting_payment'])],
            'late' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = ['filters' => $filters] + ($this->schemaReady() ? $this->dashboard($filters) : ['orders' => null]);

        $view = $request->header('X-Store-Requests-Refresh') === '1' && $data['orders'] !== null
            ? 'dashboard.funcamp-store.request-results'
            : 'dashboard.funcamp-store.requests';

        return response()->view($view, $data)->header('Cache-Control', 'private, no-store');
    }

    public function advance(Request $request, int $id, StoreCustomerWhatsAppNotifications $notifications): RedirectResponse
    {
        abort_unless($this->schemaReady(), 503);
        $input = $request->validate(['from' => ['required', Rule::in(array_keys(self::TRANSITIONS))]]);
        $from = $input['from'];

        abort_unless(DB::table('store_fulfillments')->where('store_order_id', $id)->exists(), 404);

        $task = DB::table('store_fulfillments')->where('store_order_id', $id)
            ->whereIn('store_order_id', DB::table('store_orders')->select('store_orders.id')->where('store_orders.id', $id)
                ->where('store_orders.status', 'confirmed')->where(function (Builder $orders): void {
                    $orders->where('store_orders.total_amount', 0)->addWhereExistsQuery($this->paidPayment(), 'or');
                }));
        $updated = $notifications->advance($task, $from, self::TRANSITIONS[$from]);

        return redirect()->route('funcamp-catalog.requests', ['order' => $id] + $request->only('date', 'q', 'status', 'late', 'page'))
            ->with($updated ? 'success' : 'warning', __('store_requests.'.($updated ? 'updated' : 'stale')));
    }

    private function dashboard(array $filters): array
    {
        $orders = DB::table('store_orders')
            ->leftJoin('store_fulfillments as fulfillment', 'fulfillment.store_order_id', '=', 'store_orders.id')
            ->whereIn('store_orders.status', ['confirmed', 'pending_payment']);

        if (! empty($filters['date'])) {
            $day = CarbonImmutable::parse($filters['date'], config('app.timezone'))->startOfDay();
            $orders->where('store_orders.created_at', '>=', $day->utc())
                ->where('store_orders.created_at', '<', $day->addDay()->utc());
        }

        $now = CarbonImmutable::now('UTC');
        $lateMinutes = Schema::hasTable('store_fulfillment_settings')
            ? DB::table('store_fulfillment_settings')->where('id', 1)->value('escalation_minutes')
            : null;
        $late = (clone $orders)->whereIn('fulfillment.status', array_keys(self::TRANSITIONS))
            ->where('fulfillment.created_at', '<=', $now->subMinutes($lateMinutes ?? 15));
        $counts = (clone $orders)->groupBy('fulfillment.status')
            ->selectRaw('fulfillment.status, COUNT(*) as total')->get();
        $summary = $counts->pluck('total', 'status');
        $summary['total'] = $counts->sum('total');
        $summary['late'] = $late->count();

        if (! empty($filters['late'])) {
            $orders = $late;
        }
        if (($filters['status'] ?? '') === 'awaiting_payment') {
            $orders->where('store_orders.status', 'pending_payment')->whereNull('fulfillment.status');
        } elseif (! empty($filters['status'])) {
            $orders->where('fulfillment.status', $filters['status']);
        }

        $search = ltrim(trim($filters['q'] ?? ''), '#');
        if ($search !== '') {
            $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $hasCampSnapshot = Schema::hasColumn('store_orders', 'camp_name_snapshot');
            $orders->where(function (Builder $query) use ($search, $pattern, $hasCampSnapshot): void {
                $query->whereExists(function (Builder $camp) use ($pattern): void {
                    $camp->from('order_service')->join('services', 'services.id', '=', 'order_service.service_id')
                        ->whereColumn('order_service.order_id', 'store_orders.icamp_order_id')
                        ->whereRaw("LOWER(services.name) LIKE ? ESCAPE '!'", [$pattern]);
                });
                if ($hasCampSnapshot) {
                    $query->orWhereRaw("LOWER(store_orders.camp_name_snapshot) LIKE ? ESCAPE '!'", [$pattern]);
                }
                if (ctype_digit($search) && strlen($search) <= 18) {
                    $query->orWhere('store_orders.id', (int) $search);
                }
            });
        }

        $paid = $this->paidPayment();
        $page = $orders->select('store_orders.*', 'fulfillment.status as fulfillment_status',
            'fulfillment.created_at as ready_at', 'fulfillment.updated_at as fulfillment_updated_at')
            ->selectRaw('CASE WHEN EXISTS ('.$paid->toSql().') THEN 1 ELSE 0 END as paid', $paid->getBindings())
            ->orderByDesc('store_orders.id')->paginate(7)->appends($filters);
        $reservations = Order::with('services:id,name')->whereIn('id', $page->pluck('icamp_order_id'))->get(['id', 'date'])->keyBy('id');
        $customers = DB::table('customers')->whereIn('id', $page->pluck('icamp_customer_id'))
            ->get(['id', 'name', 'phone', 'email'])->keyBy('id');
        foreach ($page as $order) {
            $reservation = $reservations->get($order->icamp_order_id);
            $order->camp = ($order->camp_name_snapshot ?? null)
                ?: $reservation?->services->pluck('name')->unique()->join(' / ');
            $order->reservation_date = $reservation?->date;
            $order->customer = $customers->get($order->icamp_customer_id);
            $order->display_status = $order->fulfillment_status ?? ($order->status === 'pending_payment' ? 'awaiting_payment' : 'fulfillment_awaiting');
            $readyAt = $order->ready_at ? CarbonImmutable::parse($order->ready_at, 'UTC') : null;
            $order->late = $readyAt && isset(self::TRANSITIONS[$order->display_status]) && $readyAt->lte($now->subMinutes($lateMinutes ?? 15));
            $start = $readyAt ?? ($order->created_at ? CarbonImmutable::parse($order->created_at, 'UTC') : null);
            $end = $order->display_status === 'delivered' && $order->fulfillment_updated_at
                ? CarbonImmutable::parse($order->fulfillment_updated_at, 'UTC') : $now;
            $seconds = $start ? max(0, (int) $start->diffInSeconds($end, false)) : null;
            $order->age = $seconds === null ? '—' : sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
            $order->payment = (float) $order->total_amount === 0.0 ? 'no_payment_required' : ($order->paid ? 'paid' : 'unpaid');
        }

        $selected = $page->firstWhere('id', $filters['order'] ?? null) ?? $page->first();
        $customer = $selected?->customer;
        $lines = $selected ? DB::table('store_order_lines')->where('store_order_id', $selected->id)->orderBy('id')->get() : collect();
        foreach (['product' => 'store_products', 'service' => 'store_services'] as $type => $table) {
            $items = $lines->where('item_type', $type);
            if ($items->isNotEmpty() && Schema::hasColumn($table, 'image_url')) {
                $images = DB::table($table)->whereIn('id', $items->pluck('item_id'))->pluck('image_url', 'id');
                foreach ($items as $line) {
                    $line->image_url = $images->get($line->item_id);
                }
            }
        }
        $nextStatus = $selected && $selected->status === 'confirmed' && $selected->payment !== 'unpaid'
            ? (self::TRANSITIONS[$selected->display_status] ?? null) : null;

        return ['orders' => $page, 'summary' => $summary, 'selected' => $selected, 'customer' => $customer,
            'lines' => $lines, 'nextStatus' => $nextStatus];
    }

    private function paidPayment(): Builder
    {
        return DB::table('store_payments')->selectRaw('1')->whereColumn('store_payments.store_order_id', 'store_orders.id')
            ->where('store_payments.status', 'paid')->whereNull('store_payments.refund_status');
    }

    private function schemaReady(): bool
    {
        return Schema::hasTable('store_orders') && Schema::hasTable('store_order_lines')
            && Schema::hasTable('store_fulfillments') && Schema::hasColumn('store_payments', 'refund_status');
    }
}
