<?php

namespace Tests\Feature;

use App\Jobs\RestoreStoreRentalStock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class StoreRequestsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'requests_fixture',
            'database.connections.requests_fixture' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        Gate::define('store.show', fn (User $user) => true);
        Gate::define('store.manage', fn (User $user) => $user->id === 1);
        $this->actingAs($this->admin(1));

        DB::statement('CREATE TABLE pages (id INTEGER PRIMARY KEY, url TEXT)');
        DB::statement('CREATE TABLE permissions (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE chats (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE chat_users (chat_id INTEGER, user_id INTEGER)');
        DB::statement('CREATE TABLE messages (user_id INTEGER, chat_id INTEGER, is_read BOOLEAN)');
        DB::statement('CREATE TABLE store_orders (id INTEGER PRIMARY KEY, icamp_order_id INTEGER,
            icamp_customer_id INTEGER, status TEXT, total_amount DECIMAL, currency TEXT, created_at DATETIME)');
        DB::statement('CREATE TABLE store_payments (store_order_id INTEGER, status TEXT, refund_status TEXT)');
        DB::statement('CREATE TABLE store_order_lines (id INTEGER PRIMARY KEY, store_order_id INTEGER,
            item_type TEXT, item_id INTEGER, item_name_snapshot TEXT, quantity INTEGER)');
        DB::statement('CREATE TABLE store_fulfillments (id INTEGER PRIMARY KEY, store_order_id INTEGER UNIQUE,
            status TEXT, created_at DATETIME, updated_at DATETIME)');
        DB::statement('CREATE TABLE orders (id INTEGER PRIMARY KEY, date DATE, time_from TIME, time_to TIME)');
        DB::statement('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, phone TEXT, email TEXT)');
        DB::statement('CREATE TABLE services (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE order_service (order_id INTEGER, service_id INTEGER, price DECIMAL)');
        (require database_path('migrations/2026_12_16_160001_create_store_fulfillment_alerts_table.php'))->up();
        DB::statement("ALTER TABLE store_fulfillment_alerts ADD COLUMN kind TEXT NOT NULL DEFAULT 'new'");
        DB::statement('DROP INDEX store_fulfillment_alert_unique');
        DB::statement('CREATE UNIQUE INDEX store_fulfillment_alert_kind_unique
            ON store_fulfillment_alerts (fulfillment_id, kind, recipient_id, channel)');

        DB::table('orders')->insert(['id' => 41, 'date' => '2026-12-18']);
        DB::table('customers')->insert(['id' => 15, 'name' => 'Test Guest', 'phone' => '0501234567', 'email' => 'guest@example.test']);
        DB::table('customers')->insert(['id' => 16, 'name' => 'Second Guest', 'phone' => '0501234568', 'email' => 'second@example.test']);
        DB::table('services')->insert(['id' => 5, 'name' => 'Gold Camp']);
        DB::table('order_service')->insert(['order_id' => 41, 'service_id' => 5]);
        DB::table('store_orders')->insert([
            ['id' => 1, 'icamp_order_id' => 41, 'icamp_customer_id' => 15, 'status' => 'confirmed',
                'total_amount' => 12, 'currency' => 'AED', 'created_at' => '2026-12-16 20:03:00'],
            ['id' => 2, 'icamp_order_id' => 41, 'icamp_customer_id' => 16, 'status' => 'pending_payment',
                'total_amount' => 18, 'currency' => 'AED', 'created_at' => '2026-12-17 19:59:00'],
        ]);
        DB::table('store_payments')->insert(['store_order_id' => 1, 'status' => 'paid', 'refund_status' => null]);
        DB::table('store_fulfillments')->insert(['store_order_id' => 1, 'status' => 'new', 'created_at' => '2026-12-16 20:05:00']);
        DB::table('store_order_lines')->insert(['store_order_id' => 1, 'item_type' => 'product', 'item_id' => 9,
            'item_name_snapshot' => 'Firewood', 'quantity' => 2]);
    }

    public function test_dashboard_renders_order_details_and_filters_by_dubai_date_camp_and_payment_stage(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-17 09:00:00', 'UTC'));

        $this->get(route('funcamp-catalog.index'))->assertOk()
            ->assertSee('class="nav store-tabs"', false)
            ->assertSee('css/store-tabs.css?v=1')
            ->assertSee('href="'.route('funcamp-catalog.requests').'"', false)
            ->assertSee('class="nav-link " href="'.route('store-access.settings').'"', false)
            ->assertDontSee('href="'.route('store-fulfillment.settings').'"', false);

        $url = route('funcamp-catalog.requests', ['date' => '2026-12-17', 'q' => 'gold', 'late' => 1]);
        $this->get($url)->assertOk()->assertSee('css/store-tabs.css?v=1')
            ->assertSee('متابعة الطلبات')->assertSee('بدء التجهيز');
        $this->get($url, ['X-Store-Requests-Refresh' => '1'])->assertOk()
            ->assertSee('Gold Camp')->assertSee('Test Guest')->assertSee('Firewood')
            ->assertSee('id="store-request-details-title">'.__('store_requests.reservation_details'), false)
            ->assertSeeInOrder(['data-store-order-row="1"', 'data-store-unread="1"', 'class="store-requests-new-dot"'], false)
            ->assertSee('aria-controls="store-order-dialog-1"', false)
            ->assertSee(__('store_requests.reservation_id'))
            ->assertSee('<dd><bdi>#41</bdi></dd>', false)
            ->assertSee(__('store_requests.reservation_date'))
            ->assertSee('<dd><bdi>2026-12-18</bdi></dd>', false)
            ->assertDontSee('<dd><bdi>#1</bdi></dd>', false)
            ->assertSee('guest@example.test')
            ->assertSee('<dd><bdi>15</bdi></dd>', false)
            ->assertSee('data-selected-order="1"', false)
            ->assertDontSee('>#2<', false);

        $url = route('funcamp-catalog.requests', ['status' => 'awaiting_payment', 'q' => '#2']);
        $this->get($url, ['X-Store-Requests-Refresh' => '1'])->assertOk()
            ->assertSee('data-selected-order="2"', false)
            ->assertSee('aria-controls="store-order-dialog-2"', false)
            ->assertSee('second@example.test')->assertDontSee('guest@example.test')
            ->assertDontSee('data-store-unread="2"', false)
            ->assertDontSee('Firewood');
    }

    public function test_status_updates_require_manage_permission_and_a_current_paid_order_state(): void
    {
        $url = route('funcamp-catalog.requests.advance', 1);
        $this->actingAs($this->admin(2))->postJson($url, ['from' => 'new'])->assertForbidden();
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 1, 'status' => 'new']);

        $this->actingAs($this->admin(1));
        $this->post($url, ['from' => 'new'])->assertRedirect(route('funcamp-catalog.requests', ['order' => 1]));
        $this->post($url, ['from' => 'new'])->assertSessionHas('warning');
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 1, 'status' => 'in_progress']);
        $this->get(route('funcamp-catalog.requests'), ['X-Store-Requests-Refresh' => '1'])
            ->assertOk()->assertDontSee('class="store-requests-new-dot"', false);
        $this->get(route('funcamp-catalog.requests', ['order' => 1]), ['X-Store-Requests-Refresh' => '1'])
            ->assertOk()->assertSee(__('store_requests.action_delivered'))->assertDontSee('بدء التوصيل');

        DB::table('store_payments')->where('store_order_id', 1)->update(['refund_status' => 'refunded']);
        $this->post($url, ['from' => 'in_progress'])->assertSessionHas('warning');
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 1, 'status' => 'in_progress']);

        DB::table('store_payments')->where('store_order_id', 1)->update(['refund_status' => null]);
        $this->post($url, ['from' => 'in_progress'])->assertSessionHas('success');
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 1, 'status' => 'delivered']);
        $this->get(route('funcamp-catalog.requests', ['status' => 'delivered']), ['X-Store-Requests-Refresh' => '1'])
            ->assertOk()->assertSee('تم التنفيذ')->assertDontSee('تم التسليم');
    }

    public function test_legacy_in_transit_orders_can_still_be_delivered(): void
    {
        DB::table('store_fulfillments')->where('store_order_id', 1)->update(['status' => 'in_transit']);
        $this->get(route('funcamp-catalog.requests', ['status' => 'in_transit']), ['X-Store-Requests-Refresh' => '1'])
            ->assertOk()
            ->assertDontSee('class="store-requests-card store-requests-stat" data-status="in_transit"', false)
            ->assertSee('class="store-requests-status" data-status="in_transit"', false);

        $url = route('funcamp-catalog.requests.advance', 1);
        $this->post($url, ['from' => 'in_transit'])->assertSessionHas('success');
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 1, 'status' => 'delivered']);
    }

    public function test_customer_receives_each_configured_template_once_when_order_advances_before_the_scheduler(): void
    {
        config([
            'services.hypersender.instance_id' => 'test-instance',
            'services.hypersender.api_url' => 'https://whatsapp.example.test',
            'services.hypersender.token' => 'test-token',
        ]);
        DB::table('customers')->where('id', 15)->update(['phone' => '+971 50 123 4567']);
        DB::statement('ALTER TABLE store_orders ADD COLUMN camp_name_snapshot TEXT');
        DB::table('store_orders')->where('id', 1)->update(['camp_name_snapshot' => 'Gold Camp 01']);
        DB::statement('CREATE TABLE whatsapp_message_templates (id INTEGER PRIMARY KEY, type TEXT, message_ar TEXT,
            message_en TEXT, is_active BOOLEAN)');
        DB::statement('CREATE TABLE whatsapp_placeholders (placeholder TEXT, variable_key TEXT)');
        DB::table('whatsapp_placeholders')->insert(['placeholder' => '[Amount]', 'variable_key' => 'price']);
        foreach ([
            'store_order_received' => 'Received',
            'store_order_preparing' => 'Preparing',
            'store_order_completed' => 'Completed',
        ] as $key => $text) {
            DB::table('whatsapp_message_templates')->insert([
                'type' => $key,
                'message_ar' => 'أهلاً [اسم العميل]، الطلب #[رقم الطلب] | [نوع المخيم] | [تاريخ الحجز] | [المبلغ] درهم | [مدفوع / غير مدفوع]',
                'message_en' => $text.' #[Order ID] for [Customer Name] (reservation [Reservation ID])'
                    .' | [Camp Type &amp; Number] | [Booking Date] | AED [Amount] | [Paid / Unpaid]',
                'is_active' => true,
            ]);
        }
        Http::fake(['*' => Http::response([], 200)]);

        $url = route('funcamp-catalog.requests.advance', 1);
        $this->post($url, ['from' => 'new'])->assertSessionHas('success');
        $this->post($url, ['from' => 'new'])->assertSessionHas('warning');
        $this->post($url, ['from' => 'in_progress'])->assertSessionHas('success');
        Http::assertNothingSent();

        $this->artisan('store:send-customer-whatsapp')->assertSuccessful();
        $this->artisan('store:send-customer-whatsapp')->assertSuccessful();

        $requests = Http::recorded()->map(fn (array $record) => $record[0]);
        $this->assertSame(array_fill(0, 3, '971501234567@c.us'), $requests->map(fn ($request) => $request['chatId'])->all());
        $this->assertSame(['Received', 'Preparing', 'Completed'], $requests->map(fn ($request) =>
            explode(' ', last(explode("\n\n", $request['text'])))[0])->all());
        foreach ($requests as $request) {
            $this->assertStringContainsString('#1 for Test Guest (reservation 41) | Gold Camp 01 | 18/12/2026 | AED 12.00 | Paid', $request['text']);
            $this->assertStringContainsString('أهلاً Test Guest، الطلب #1 | Gold Camp 01 | 18/12/2026 | 12.00 درهم | مدفوع', $request['text']);
        }
        $this->assertSame(3, DB::table('store_fulfillment_alerts')->where('channel', 'customer_wa')->where('status', 'sent')->count());
    }

    public function test_store_access_settings_require_manage_permission_and_save_hours_as_minutes(): void
    {
        $this->migrateRentalStock();
        $url = route('store-access.settings');
        $this->get(route('store-fulfillment.settings'))->assertRedirect($url);

        DB::table('store_access_settings')->insert(['id' => 1, 'before_minutes' => 95, 'after_minutes' => 30]);
        $this->get($url)->assertOk()->assertSee('name="before_hours"', false)->assertSee('name="after_hours"', false)
            ->assertSee('css/store-tabs.css?v=1')
            ->assertSee('class="nav-link active" href="'.$url.'"', false)
            ->assertSee('value="1.58"', false)->assertSee('value="0.5"', false);
        $this->actingAs($this->admin(2))->getJson($url)->assertForbidden();
        $this->putJson($url, ['before_hours' => 1.5, 'after_hours' => 0.5])->assertForbidden();

        $this->actingAs($this->admin(1))->putJson($url, ['before_hours' => -1, 'after_hours' => 1.234])
            ->assertUnprocessable()->assertJsonValidationErrors(['before_hours', 'after_hours']);
        $this->put($url, ['before_hours' => 1.58, 'after_hours' => 0.5])->assertRedirect($url);
        $this->assertDatabaseHas('store_access_settings', ['id' => 1, 'before_minutes' => 95, 'after_minutes' => 30]);
        $this->put($url, ['before_hours' => 1.5, 'after_hours' => 0.25, 'rental_return_time' => '23:00'])
            ->assertRedirect($url)->assertSessionHas('success');
        $this->get($url)->assertOk()->assertSee(__('store_access_settings.saved'))
            ->assertSeeInOrder(['name="rental_return_time"', 'value="23:00"'], false)
            ->assertDontSee('class="alert alert-success"', false);
        $this->assertDatabaseHas('store_access_settings', ['id' => 1, 'before_minutes' => 90, 'after_minutes' => 15]);
        $this->put($url, ['before_hours' => 0, 'after_hours' => 0])->assertRedirect($url);
        $this->assertDatabaseHas('store_access_settings', ['id' => 1, 'before_minutes' => 0, 'after_minutes' => 0, 'rental_return_time' => '23:00']);
        $this->put($url, ['before_hours' => 0, 'after_hours' => 0, 'rental_return_time' => ''])->assertRedirect($url);
        $this->assertDatabaseHas('store_access_settings', ['id' => 1, 'rental_return_time' => null]);
        $this->assertDatabaseCount('store_access_settings', 1);
    }

    public function test_rental_stock_is_returned_at_the_daily_time_once_per_line_after_the_booking_ends(): void
    {
        $this->migrateRentalStock();
        DB::table('store_access_settings')->insert(['id' => 1, 'rental_return_time' => '23:00:00']);
        DB::table('orders')->where('id', 41)->update(['time_from' => '16:00:00', 'time_to' => '21:00:00']);
        DB::table('orders')->insert(['id' => 42, 'date' => '2026-12-18', 'time_from' => '22:00:00', 'time_to' => '02:00:00']);
        DB::table('store_orders')->insert(['id' => 3, 'icamp_order_id' => 42, 'status' => 'confirmed']);
        DB::table('store_fulfillments')->where('store_order_id', 1)->update(['status' => 'delivered', 'updated_at' => '2026-12-18 18:00:00']);
        DB::table('store_fulfillments')->insert([
            ['store_order_id' => 2, 'status' => 'new', 'updated_at' => '2026-12-18 18:00:00'],
            ['store_order_id' => 3, 'status' => 'delivered', 'updated_at' => '2026-12-18 18:30:00'],
        ]);
        DB::table('store_order_lines')->where('id', 1)->update(['is_rentable_snapshot' => true]);
        DB::table('store_order_lines')->insert([
            ['id' => 2, 'store_order_id' => 1, 'item_type' => 'product', 'item_id' => 9, 'quantity' => 5, 'is_rentable_snapshot' => false],
            ['id' => 3, 'store_order_id' => 2, 'item_type' => 'product', 'item_id' => 9, 'quantity' => 4, 'is_rentable_snapshot' => true],
            ['id' => 4, 'store_order_id' => 3, 'item_type' => 'product', 'item_id' => 9, 'quantity' => 3, 'is_rentable_snapshot' => true],
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-18 22:59:00', 'Asia/Dubai'));
        $this->artisan('store:restore-rental-stock')->assertSuccessful();
        $this->assertDatabaseCount('store_rental_return_runs', 0);

        $this->travelTo(CarbonImmutable::parse('2026-12-18 23:04:00', 'Asia/Dubai'));
        $job = app(RestoreStoreRentalStock::class);
        try {
            $job->handle();
            $this->fail('A missing stock row must stop the return.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('store order line 1', $exception->getMessage());
        }
        $this->assertDatabaseCount('store_rental_return_runs', 0);
        $this->assertDatabaseCount('store_rental_returns', 0);

        DB::table('store_product_stock')->insert(['store_product_id' => 9, 'available_quantity' => 4]);
        $this->artisan('store:restore-rental-stock')->assertSuccessful();
        $this->artisan('store:restore-rental-stock')->assertSuccessful();
        $this->assertDatabaseHas('store_rental_return_runs', ['run_date' => '2026-12-18', 'restored_lines' => 1, 'restored_units' => 2]);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => 9, 'available_quantity' => 6]);

        $this->travelTo(CarbonImmutable::parse('2026-12-19 23:00:00', 'Asia/Dubai'));
        $this->artisan('store:restore-rental-stock')->assertSuccessful();
        $this->assertDatabaseHas('store_rental_returns', ['store_order_line_id' => 4, 'run_date' => '2026-12-19']);
        $this->assertDatabaseCount('store_rental_returns', 2);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => 9, 'available_quantity' => 9]);
    }

    private function migrateRentalStock(): void
    {
        DB::statement('CREATE TABLE store_products (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE store_product_stock (store_product_id INTEGER PRIMARY KEY, available_quantity INTEGER, updated_at DATETIME)');
        (require database_path('migrations/2026_12_18_000005_create_store_access_settings_table.php'))->up();
        (require database_path('migrations/2026_12_19_000001_add_store_rental_stock_returns.php'))->up();
    }

    private function admin(int $id): User
    {
        return (new User)->forceFill(['id' => $id, 'user_type' => 1, 'is_active' => 1])
            ->setRelation('unreadNotifications', collect());
    }
}
