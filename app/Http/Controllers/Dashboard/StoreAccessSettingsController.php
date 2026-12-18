<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class StoreAccessSettingsController extends Controller
{
    private const MAX_MINUTES = 65535;
    private const MINUTES_PER_HOUR = 60;

    public function edit(): View
    {
        $available = Schema::hasTable('store_access_settings');
        $settings = $available ? DB::table('store_access_settings')->find(1) : null;

        return view('dashboard.funcamp-store.access-settings', [
            'available' => $available,
            'hours' => [
                'before_hours' => round(($settings->before_minutes ?? 0) / self::MINUTES_PER_HOUR, 2),
                'after_hours' => round(($settings->after_minutes ?? 0) / self::MINUTES_PER_HOUR, 2),
            ],
            'maxHours' => self::MAX_MINUTES / self::MINUTES_PER_HOUR,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('store_access_settings'), 503);
        $rules = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.(self::MAX_MINUTES / self::MINUTES_PER_HOUR)];
        $settings = $request->validate([
            'before_hours' => $rules,
            'after_hours' => $rules,
        ], [], [
            'before_hours' => __('store_access_settings.before_hours'),
            'after_hours' => __('store_access_settings.after_hours'),
        ]);

        DB::table('store_access_settings')->upsert([[
            'id' => 1,
            'before_minutes' => (int) round($settings['before_hours'] * self::MINUTES_PER_HOUR),
            'after_minutes' => (int) round($settings['after_hours'] * self::MINUTES_PER_HOUR),
        ]], ['id'], ['before_minutes', 'after_minutes']);

        return redirect()->route('store-access.settings')->with('success', __('store_access_settings.saved'));
    }
}
