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

final class StoreFulfillmentSettingsController extends Controller
{
    public function edit(): View
    {
        abort_unless(Schema::hasTable('store_fulfillment_notification_recipients'), 503);

        return view('dashboard.funcamp-store.fulfillment-settings', [
            'recipients' => $this->eligibleRecipients()->orderBy('name')->get(['id', 'name', 'phone']),
            'selectedRecipientIds' => DB::table('store_fulfillment_notification_recipients')
                ->pluck('recipient_id')->map(fn ($id): int => (int) $id)->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('store_fulfillment_notification_recipients'), 503);

        $validated = $request->validate([
            'whatsapp_recipient_ids' => ['nullable', 'array'],
            'whatsapp_recipient_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
        ]);
        $recipientIds = array_map('intval', $validated['whatsapp_recipient_ids'] ?? []);

        $eligibleIds = $this->eligibleRecipients()->whereIn('id', $recipientIds)->pluck('id')
            ->map(fn ($id): int => (int) $id)->all();
        if (count($eligibleIds) !== count($recipientIds)) {
            throw ValidationException::withMessages([
                'whatsapp_recipient_ids' => __('store_catalog.invalid_notification_recipient'),
            ]);
        }

        DB::transaction(function () use ($recipientIds): void {
            DB::table('store_fulfillment_notification_recipients')->delete();
            if ($recipientIds !== []) {
                $now = now();
                DB::table('store_fulfillment_notification_recipients')->insert(array_map(
                    fn (int $id): array => [
                        'recipient_id' => $id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $recipientIds
                ));
            }
        });

        return redirect()->route('store-fulfillment.settings')
            ->with('success', __('store_catalog.settings_saved'));
    }

    private function eligibleRecipients()
    {
        return User::query()->role(['admin', 'employee'])
            ->where('is_active', true)
            ->whereNotNull('phone')
            ->where('phone', '<>', '');
    }
}
