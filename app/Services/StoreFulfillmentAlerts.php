<?php

namespace App\Services;

use App\Events\StoreFulfillmentAlert;
use App\Models\User;
use App\Notifications\StoreFulfillmentNotification;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Throwable;

final class StoreFulfillmentAlerts
{
    public function __construct(private readonly WhatsAppService $whatsApp) {}

    public function run(): void
    {
        if (! Schema::hasColumn('store_fulfillments', 'first_alert_queued_at')
            || ! Schema::hasColumn('store_fulfillment_alerts', 'kind')
            || ! Schema::hasTable('store_fulfillment_settings')) {
            return;
        }

        $this->queueNewOrders();
        $this->queueEscalations();
        $this->deliverQueuedAlerts();
    }

    public static function escalationMinutes(): int
    {
        return Schema::hasTable('store_fulfillment_settings')
            ? (int) (DB::table('store_fulfillment_settings')->where('id', 1)->value('escalation_minutes') ?? 1)
            : 1;
    }

    private function queueNewOrders(): void
    {
        $employees = $this->recipients('employee');
        if ($employees->isEmpty()) {
            return;
        }

        $ids = DB::table('store_fulfillments')->whereNull('first_alert_queued_at')
            ->orderBy('id')->limit(25)->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $employees): void {
                $task = DB::table('store_fulfillments')->where('id', $id)
                    ->whereNull('first_alert_queued_at')->lockForUpdate()->first();
                if ($task === null) {
                    return;
                }

                foreach ($employees as $employee) {
                    $employee->notifyNow(new StoreFulfillmentNotification($task->store_order_id));
                }
                $this->queueAlerts($task->id, $employees, 'new');

                DB::table('store_fulfillments')->where('id', $id)->update(['first_alert_queued_at' => now('UTC')]);
            }, attempts: 3);
        }
    }

    private function queueEscalations(): void
    {
        $admins = $this->recipients('admin');
        if ($admins->isEmpty()) {
            return;
        }

        $due = DB::table('store_fulfillments')->where('status', 'new')
            ->where('created_at', '<=', now('UTC')->subMinutes(self::escalationMinutes()))
            ->whereNotExists(function (Builder $alerts): void {
                $alerts->selectRaw('1')->from('store_fulfillment_alerts')
                    ->whereColumn('fulfillment_id', 'store_fulfillments.id')->where('kind', 'escalation');
            });

        foreach ((clone $due)->orderBy('id')->limit(25)->pluck('id') as $id) {
            DB::transaction(function () use ($id, $due, $admins): void {
                $task = DB::table('store_fulfillments')->where('id', $id)->lockForUpdate()->first();
                if ($task && (clone $due)->where('id', $id)->exists()) {
                    $this->queueAlerts($id, $admins, 'escalation');
                }
            }, attempts: 3);
        }
    }

    private function recipients(string $name): Collection
    {
        $role = Role::query()->where(['name' => $name, 'guard_name' => 'web'])->first();

        return $role ? User::role($role)->where('is_active', true)->get() : collect();
    }

    private function queueAlerts(int $taskId, Collection $recipients, string $kind): void
    {
        foreach ($recipients as $recipient) {
            $channels = filled($recipient->phone) ? ['pusher', 'whatsapp'] : ['pusher'];
            foreach ($channels as $channel) {
                DB::table('store_fulfillment_alerts')->insert([
                    'fulfillment_id' => $taskId,
                    'recipient_id' => $recipient->id,
                    'kind' => $kind,
                    'channel' => $channel,
                    'status' => 'queued',
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);
            }
        }
    }

    private function deliverQueuedAlerts(): void
    {
        $alerts = DB::table('store_fulfillment_alerts as alerts')
            ->join('store_fulfillments as fulfillment', 'fulfillment.id', '=', 'alerts.fulfillment_id')
            ->join('store_orders as orders', 'orders.id', '=', 'fulfillment.store_order_id')
            ->where('alerts.status', 'queued')->orderBy('alerts.id')->limit(50)
            ->get(['alerts.id', 'alerts.fulfillment_id', 'alerts.recipient_id', 'alerts.channel', 'alerts.kind', 'orders.id as order_id']);

        foreach ($alerts as $alert) {
            $claimed = DB::table('store_fulfillment_alerts')->where('id', $alert->id)->where('status', 'queued')
                ->update(['status' => 'sending', 'updated_at' => now('UTC')]);
            if ($claimed !== 1) {
                continue;
            }

            if ($alert->kind === 'escalation' && ! DB::table('store_fulfillments')->where('id', $alert->fulfillment_id)
                ->where('status', 'new')->exists()) {
                DB::table('store_fulfillment_alerts')->where('id', $alert->id)
                    ->update(['status' => 'skipped', 'updated_at' => now('UTC')]);

                continue;
            }

            try {
                $sent = $this->deliver($alert);
            } catch (Throwable) {
                $sent = false;
            }

            DB::table('store_fulfillment_alerts')->where('id', $alert->id)
                ->update(['status' => $sent ? 'sent' : 'review', 'updated_at' => now('UTC')]);
            if (! $sent) {
                Log::warning('Store fulfillment alert requires review.', ['alert_id' => $alert->id]);
            }
        }
    }

    private function deliver(object $alert): bool
    {
        $recipient = User::find($alert->recipient_id);
        $escalation = $alert->kind === 'escalation';
        if (! $recipient || ! $recipient->isActive() || ! $recipient->hasRole($escalation ? 'admin' : 'employee')) {
            return false;
        }

        if ($alert->channel === 'pusher') {
            event(new StoreFulfillmentAlert($recipient->id, $alert->order_id, $alert->kind));

            return true;
        }

        $phone = preg_replace('/\D/', '', (string) $recipient->phone);
        if ($phone === '') {
            return false;
        }
        $countryCode = preg_replace('/\D/', '', (string) $recipient->country_code);
        if (str_starts_with($phone, '0') && $countryCode !== '') {
            $phone = $countryCode.ltrim($phone, '0');
        }

        return $this->whatsApp->sendTextMessage($phone, __($escalation ? 'dashboard.store_fulfillment_escalation_text' : 'dashboard.store_fulfillment_order', [
            'title' => '#'.$alert->order_id,
        ], $recipient->lang === 'en' ? 'en' : 'ar'));
    }
}
