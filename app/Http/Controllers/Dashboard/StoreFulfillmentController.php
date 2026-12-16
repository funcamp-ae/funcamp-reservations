<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\StoreFulfillmentAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class StoreFulfillmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isActive(), 403);
        $tasks = $lines = null;
        if (Schema::hasTable('store_fulfillments')) {
            $tasks = DB::table('store_fulfillments as fulfillment')
                ->join('store_orders as orders', 'orders.id', '=', 'fulfillment.store_order_id')
                ->orderByRaw("CASE WHEN fulfillment.status = 'new' THEN 0 ELSE 1 END")
                ->orderByDesc('fulfillment.id')->paginate(25, [
                    'fulfillment.id', 'fulfillment.status', 'orders.id as order_id', 'orders.icamp_order_id',
                ]);
            $lines = DB::table('store_order_lines')->whereIn('store_order_id', $tasks->pluck('order_id'))
                ->orderBy('id')->get(['store_order_id', 'item_name_snapshot', 'item_type', 'quantity'])
                ->groupBy('store_order_id');
        }

        return view('dashboard.funcamp-store.fulfillment', [
            'tasks' => $tasks,
            'lines' => $lines,
            'settingsReady' => Schema::hasTable('store_fulfillment_settings'),
            'escalationMinutes' => StoreFulfillmentAlerts::escalationMinutes(),
        ]);
    }

    public function start(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->isActive(), 403);
        abort_unless(Schema::hasTable('store_fulfillments'), 503);
        $task = DB::table('store_fulfillments')->where('id', $id);

        $updated = (clone $task)->where('status', 'new')
            ->update(['status' => 'in_progress', 'updated_at' => now('UTC')]);
        abort_if($updated === 0 && ! $task->exists(), 404);

        return redirect()->route('store-fulfillment.index');
    }

    public function settings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isActive(), 403);
        abort_unless(Schema::hasTable('store_fulfillment_settings'), 503);
        $values = $request->validate(['escalation_minutes' => ['required', 'integer', 'min:1', 'max:525600000']]);
        DB::table('store_fulfillment_settings')->upsert(
            [['id' => 1, 'escalation_minutes' => $values['escalation_minutes']]],
            ['id'],
            ['escalation_minutes'],
        );

        return redirect()->route('store-fulfillment.index')->with('success', __('store_catalog.saved_settings'));
    }
}
