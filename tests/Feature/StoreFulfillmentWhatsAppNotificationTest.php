<?php

namespace Tests\Feature;

use App\Events\StoreFulfillmentsChanged;
use App\Models\User;
use App\Services\PublishStoreFulfillments;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StoreFulfillmentWhatsAppNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'store_fulfillment_notifications_fixture',
            'database.connections.store_fulfillment_notifications_fixture' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'services.hypersender.instance_id' => 'test-instance',
            'services.hypersender.api_url' => 'https://whatsapp.example.test',
            'services.hypersender.token' => 'test-token',
        ]);

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key');
            $table->string('type');
            $table->string('value');
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });
        Schema::create('store_fulfillments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_order_id');
            $table->string('status');
            $table->dateTime('first_alert_queued_at')->nullable();
        });
        Schema::create('store_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('icamp_order_id')->nullable();
            $table->unsignedBigInteger('icamp_customer_id')->nullable();
            $table->string('camp_name_snapshot')->nullable();
            $table->decimal('total_amount', 19, 4)->default(0);
            $table->string('currency')->default('AED');
            $table->timestamps();
        });
        Schema::create('store_order_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_order_id');
            $table->string('item_name_snapshot');
            $table->string('item_name_ar_snapshot')->nullable();
            $table->string('item_name_en_snapshot')->nullable();
            $table->decimal('unit_price_snapshot', 19, 4)->nullable();
            $table->integer('quantity');
        });
        Schema::create('store_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('store_order_id');
            $table->string('status');
            $table->string('refund_status')->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
        });
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone');
        });
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('order_service', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('service_id');
            $table->decimal('price');
        });
        Schema::create('store_fulfillment_alerts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('fulfillment_id');
            $table->string('kind');
            $table->unsignedBigInteger('recipient_id');
            $table->string('channel');
            $table->string('status');
            $table->timestamps();
            $table->unique(['fulfillment_id', 'kind', 'recipient_id', 'channel']);
        });
        Schema::create('store_fulfillment_notification_recipients', function (Blueprint $table): void {
            $table->unsignedBigInteger('recipient_id')->primary();
            $table->timestamps();
        });
    }

    public function test_scheduler_notifies_only_selected_staff_once_per_new_fulfillment(): void
    {
        $adminId = DB::table('users')->insertGetId(['name' => 'Selected user', 'phone' => '971501111111', 'is_active' => true]);
        $employeeId = $this->createStaff('employee', 'Employee', '971502222222');
        DB::table('store_fulfillment_notification_recipients')->insert([
            'recipient_id' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('orders')->insert(['id' => 1, 'date' => '2026-12-18']);
        DB::table('services')->insert(['id' => 1, 'name' => 'Renamed Camp']);
        DB::table('order_service')->insert(['order_id' => 1, 'service_id' => 1, 'price' => 300]);
        DB::table('customers')->insert(['id' => 1, 'name' => 'محمد أحمد', 'phone' => '0501234567']);
        DB::table('store_orders')->insert([
            'id' => 12,
            'icamp_order_id' => 1,
            'icamp_customer_id' => 1,
            'camp_name_snapshot' => 'Gold Camp 01',
            'total_amount' => 60,
            'created_at' => '2026-12-18 16:35:00',
        ]);
        DB::table('store_payments')->insert(['store_order_id' => 12, 'status' => 'paid']);
        DB::table('store_fulfillments')->insert([
            'id' => 34,
            'store_order_id' => 12,
            'status' => 'new',
            'first_alert_queued_at' => null,
        ]);
        DB::table('store_order_lines')->insert([
            'store_order_id' => 12,
            'item_name_snapshot' => 'Firewood',
            'item_name_ar_snapshot' => 'حطب',
            'item_name_en_snapshot' => 'Firewood',
            'unit_price_snapshot' => 20,
            'quantity' => 3,
        ]);
        Http::fake(['*' => Http::response([], 200)]);
        Event::fake([StoreFulfillmentsChanged::class]);

        app(PublishStoreFulfillments::class)->run();
        app(PublishStoreFulfillments::class)->run();

        Event::assertDispatchedTimes(StoreFulfillmentsChanged::class, 1);
        Http::assertSentCount(1);
        Http::assertSent(function ($request): bool {
            $body = $request->body();

            return str_ends_with($request->url(), '/test-instance/send-file')
                && str_contains($body, 'name="chatId"')
                && str_contains($body, '971501111111@c.us')
                && str_contains($body, "🏕️ FUNCAMP / NEW STORE ORDER\n\n📍 Gold Camp 01\n🧾 Order #12\n🟢 PAID")
                && str_contains($body, 'filename="store-order-12.pdf"')
                && str_contains($body, 'Content-Type: application/pdf')
                && str_contains($body, '%PDF-');
        });
        $this->assertDatabaseHas('store_fulfillment_alerts', [
            'fulfillment_id' => 34,
            'recipient_id' => $adminId,
            'channel' => 'whatsapp',
            'status' => 'sent',
        ]);
        $this->assertDatabaseMissing('store_fulfillment_alerts', [
            'fulfillment_id' => 34,
            'recipient_id' => $employeeId,
        ]);
        $this->assertNotNull(DB::table('store_fulfillments')->where('id', 34)->value('first_alert_queued_at'));
        $this->assertDatabaseHas('store_fulfillment_alerts', [
            'fulfillment_id' => 34,
            'kind' => 'received',
            'recipient_id' => 1,
            'channel' => 'customer_wa',
            'status' => 'queued',
        ]);
    }

    public function test_legacy_free_order_uses_reservation_camp_and_records_attachment_failure(): void
    {
        $id = DB::table('users')->insertGetId(['name' => 'Selected user', 'phone' => '971501111111', 'is_active' => true]);
        DB::table('store_fulfillment_notification_recipients')->insert(['recipient_id' => $id]);
        DB::table('orders')->insert(['id' => 1, 'date' => '2026-12-18']);
        DB::table('services')->insert(['id' => 1, 'name' => 'Silver Camp']);
        DB::table('order_service')->insert(['order_id' => 1, 'service_id' => 1, 'price' => 300]);
        DB::table('store_orders')->insert(['id' => 12, 'icamp_order_id' => 1]);
        DB::table('store_order_lines')->insert(['store_order_id' => 12, 'item_name_snapshot' => 'Cleaning', 'quantity' => 1]);
        DB::table('store_fulfillments')->insert(['id' => 34, 'store_order_id' => 12, 'status' => 'new']);
        Event::fake([StoreFulfillmentsChanged::class]);
        Http::fake(['*' => Http::response([], 500)]);

        app(PublishStoreFulfillments::class)->run();
        app(PublishStoreFulfillments::class)->run();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => str_contains($request->body(), "📍 Silver Camp\n🧾 Order #12\n⚪ NO PAYMENT REQUIRED"));
        $this->assertDatabaseHas('store_fulfillment_alerts', [
            'fulfillment_id' => 34,
            'recipient_id' => $id,
            'channel' => 'whatsapp',
            'status' => 'failed',
        ]);
    }

    public function test_whatsapp_batch_failure_does_not_repeat_the_browser_broadcast(): void
    {
        $id = DB::table('users')->insertGetId(['name' => 'Selected user', 'phone' => '971501111111', 'is_active' => true]);
        DB::table('store_fulfillment_notification_recipients')->insert(['recipient_id' => $id]);
        DB::table('store_orders')->insert(['id' => 12]);
        DB::table('store_fulfillments')->insert(['id' => 34, 'store_order_id' => 12, 'status' => 'new']);
        DB::unprepared("CREATE TRIGGER fail_alert BEFORE INSERT ON store_fulfillment_alerts BEGIN SELECT RAISE(ABORT, 'notification persistence failed'); END");
        Event::fake([StoreFulfillmentsChanged::class]);
        Http::fake();

        app(PublishStoreFulfillments::class)->run();
        app(PublishStoreFulfillments::class)->run();

        Event::assertDispatchedTimes(StoreFulfillmentsChanged::class, 1);
        Http::assertNothingSent();
        $this->assertNotNull(DB::table('store_fulfillments')->where('id', 34)->value('first_alert_queued_at'));
    }

    public function test_settings_update_persists_only_active_staff_recipients(): void
    {
        $adminId = $this->createStaff('admin', 'Admin', '971501111111');
        $employeeId = $this->createStaff('employee', 'Employee', '971502222222');

        $request = Request::create(route('store-fulfillment.settings.update'), 'PUT', [
            'whatsapp_recipient_ids' => [(string) $adminId, (string) $employeeId],
        ]);
        $response = app(\App\Http\Controllers\Dashboard\StoreAccessSettingsController::class)->updateRecipients($request);

        $this->assertSame(route('store-access.settings'), $response->getTargetUrl());
        $this->assertEqualsCanonicalizing(
            [$adminId, $employeeId],
            DB::table('store_fulfillment_notification_recipients')->pluck('recipient_id')->map(fn ($id): int => (int) $id)->all()
        );
    }

    public function test_settings_page_shows_eligible_staff_and_is_permission_protected(): void
    {
        $this->createStaff('admin', 'Store Admin', '971501111111');
        $this->createStaff('employee', 'Store Employee', '971502222222');
        View::share('errors', new ViewErrorBag());

        $html = app(\App\Http\Controllers\Dashboard\StoreAccessSettingsController::class)->edit()->render();
        $route = app('router')->getRoutes()->getByName('store-fulfillment.settings.update');

        $this->assertStringContainsString(__('store_catalog.notification_settings'), $html);
        $this->assertStringContainsString('Store Admin', $html);
        $this->assertStringContainsString('971501111111', $html);
        $this->assertContains('can:store.manage', $route->gatherMiddleware());
        $this->assertContains('can:store.show', $route->gatherMiddleware());
        $this->assertContains('admin', $route->gatherMiddleware());
        $this->assertNotContains('role:employee|admin', $route->gatherMiddleware());
    }

    private function createStaff(string $roleName, string $name, string $phone): int
    {
        $userId = DB::table('users')->insertGetId([
            'name' => $name,
            'phone' => $phone,
            'is_active' => true,
        ]);
        $roleId = DB::table('roles')->insertGetId([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        DB::table('model_has_roles')->insert([
            'role_id' => $roleId,
            'model_type' => User::class,
            'model_id' => $userId,
        ]);

        return $userId;
    }
}
