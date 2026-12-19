<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class StoreAccessSettingsController extends Controller
{
    private const MAX_MINUTES = 65535;
    private const MINUTES_PER_HOUR = 60;

    public function edit(): View
    {
        $available = Schema::hasTable('store_access_settings');
        $settings = $available ? DB::table('store_access_settings')->find(1) : null;
        $canSetRecipients = Schema::hasTable('store_fulfillment_notification_recipients');

        return view('dashboard.funcamp-store.access-settings', [
            'available' => $available,
            'canSetRentalReturnTime' => $available && Schema::hasColumn('store_access_settings', 'rental_return_time'),
            'rentalReturnTime' => substr($settings->rental_return_time ?? '', 0, 5),
            'hours' => [
                'before_hours' => round(($settings->before_minutes ?? 0) / self::MINUTES_PER_HOUR, 2),
                'after_hours' => round(($settings->after_minutes ?? 0) / self::MINUTES_PER_HOUR, 2),
            ],
            'maxHours' => self::MAX_MINUTES / self::MINUTES_PER_HOUR,
            'canSetRecipients' => $canSetRecipients,
            'recipients' => $canSetRecipients ? $this->eligibleRecipients()->orderBy('name')->get(['id', 'name', 'phone']) : collect(),
            'selectedRecipientIds' => $canSetRecipients
                ? DB::table('store_fulfillment_notification_recipients')->pluck('recipient_id')->all() : [],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('store_access_settings'), 503);
        $hasRentalReturnTime = Schema::hasColumn('store_access_settings', 'rental_return_time');
        $rules = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.(self::MAX_MINUTES / self::MINUTES_PER_HOUR)];
        $settings = $request->validate([
            'before_hours' => $rules,
            'after_hours' => $rules,
            'rental_return_time' => $hasRentalReturnTime
                ? ['sometimes', 'nullable', 'date_format:H:i'] : ['prohibited'],
        ], [], [
            'before_hours' => __('store_access_settings.before_hours'),
            'after_hours' => __('store_access_settings.after_hours'),
        ]);

        $attributes = [
            'before_minutes' => (int) round($settings['before_hours'] * self::MINUTES_PER_HOUR),
            'after_minutes' => (int) round($settings['after_hours'] * self::MINUTES_PER_HOUR),
        ];
        if ($hasRentalReturnTime && array_key_exists('rental_return_time', $settings)) {
            $attributes['rental_return_time'] = $settings['rental_return_time'];
        }

        DB::table('store_access_settings')->upsert([['id' => 1] + $attributes], ['id'], array_keys($attributes));

        return redirect()->route('store-access.settings')->with('success', __('store_access_settings.saved'));
    }

    public function updateRecipients(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('store_fulfillment_notification_recipients'), 503);

        $validated = $request->validate([
            'whatsapp_recipient_ids' => ['nullable', 'array'],
            'whatsapp_recipient_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
        ]);
        $recipientIds = array_map('intval', $validated['whatsapp_recipient_ids'] ?? []);

        if ($this->eligibleRecipients()->whereIn('id', $recipientIds)->count() !== count($recipientIds)) {
            throw ValidationException::withMessages([
                'whatsapp_recipient_ids' => __('store_catalog.invalid_notification_recipient'),
            ]);
        }

        DB::transaction(function () use ($recipientIds): void {
            $recipients = DB::table('store_fulfillment_notification_recipients');
            $recipients->delete();
            if ($recipientIds !== []) {
                $now = now();
                $recipients->insert(array_map(fn (int $id): array => [
                    'recipient_id' => $id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $recipientIds));
            }
        });

        return redirect()->route('store-access.settings')->with('success', __('store_catalog.settings_saved'));
    }

    private function eligibleRecipients()
    {
        return User::query()->where('is_active', true)->whereNotNull('phone')->where('phone', '<>', '');
    }
}
