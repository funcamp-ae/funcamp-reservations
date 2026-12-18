<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        DB::statement('CREATE TABLE orders (id INTEGER PRIMARY KEY, date DATE)');
        DB::statement('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, phone TEXT, email TEXT)');
        DB::statement('CREATE TABLE services (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE order_service (order_id INTEGER, service_id INTEGER, price DECIMAL)');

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
            ->assertSee('href="'.route('funcamp-catalog.requests').'"', false);

        $url = route('funcamp-catalog.requests', ['date' => '2026-12-17', 'q' => 'gold', 'late' => 1]);
        $this->get($url)->assertOk()->assertSee('متابعة الطلبات')->assertSee('بدء التجهيز');
        $this->get($url, ['X-Store-Requests-Refresh' => '1'])->assertOk()
            ->assertSee('Gold Camp')->assertSee('Test Guest')->assertSee('Firewood')
            ->assertSee('class="store-requests-new-dot"', false)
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

    private function admin(int $id): User
    {
        return (new User)->forceFill(['id' => $id, 'user_type' => 1, 'is_active' => 1])
            ->setRelation('unreadNotifications', collect());
    }
}
