<?php

namespace Tests\Feature;

use App\Events\StoreFulfillmentsChanged;
use App\Http\Controllers\Dashboard\ReservationStoreOrdersController;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\ReservationStoreOrders;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReservationStoreOrdersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'reservation_store_orders_fixture',
            'database.connections.reservation_store_orders_fixture' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
    }

    public function test_reservation_requests_route_requires_its_own_permission(): void
    {
        $route = app('router')->getRoutes()->getByName('orders.my-requests');

        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('admin', $route->gatherMiddleware());
        $this->assertContains('can:customer.myrequests.show', $route->gatherMiddleware());

        $start = app('router')->getRoutes()->getByName('orders.my-requests.start');
        $this->assertSame(['POST'], $start->methods());
        $this->assertContains('can:customer.myrequests.show', $start->gatherMiddleware());

        $indicator = app('router')->getRoutes()->getByName('orders.my-requests.indicator');
        $this->assertContains('auth', $indicator->gatherMiddleware());
        $this->assertContains('can:customer.myrequests.show', $indicator->gatherMiddleware());
    }

    public function test_each_camp_qr_encodes_its_own_store_url(): void
    {
        config(['services.funcamp_store.web_origin' => 'https://store.funcamp.ae/']);
        $order = (new Order)->forceFill(['id' => 383]);
        $goldCamp = (new Service)->forceFill(['id' => 4, 'name' => 'Gold Camp']);
        $silverCamp = (new Service)->forceFill(['id' => 9, 'name' => 'Silver Camp']);
        $order->setRelation('services', collect([$goldCamp, $goldCamp, $silverCamp]));
        request()->setRouteResolver(fn () => app('router')->getRoutes()->getByName('orders.edit'));
        Gate::shouldReceive('check')->andReturn(false);
        Gate::shouldReceive('any')->with(['view', 'update'], $order)->andReturn(true, true, false);

        $html = view('dashboard.orders.nav', ['order' => $order])->render();

        foreach ([4 => 'Gold Camp', 9 => 'Silver Camp'] as $id => $campName) {
            $url = 'https://store.funcamp.ae/service/'.$id;
            $qr = QrCode::create($url)->setSize(128)->setMargin(16);
            $image = (new SvgWriter())->write($qr)->getDataUri();

            $this->assertStringContainsString('href="'.$url.'"', $html);
            $this->assertSame(1, substr_count($html, 'href="'.$url.'"'));
            $this->assertStringContainsString('src="'.$image.'"', $html);
            $this->assertStringContainsString($campName, $html);
        }

        $order->setRelation('services', collect());
        $this->assertStringNotContainsString('https://store.funcamp.ae/service/', view('dashboard.orders.nav', ['order' => $order])->render());

        $order->setRelation('services', collect([$goldCamp]));
        $this->assertStringNotContainsString('https://store.funcamp.ae/service/', view('dashboard.orders.nav', ['order' => $order])->render());
    }

    public function test_it_lists_only_paid_and_confirmed_free_orders_for_the_reservation(): void
    {
        Schema::create('store_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('icamp_order_id');
            $table->string('status');
            $table->decimal('total_amount', 19, 4);
            $table->string('currency')->default('AED');
            $table->timestamps();
        });
        Schema::create('store_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('store_order_id');
            $table->string('status');
            $table->string('refund_status')->nullable();
        });
        Schema::create('store_order_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_order_id');
            $table->string('item_type');
            $table->string('item_name_snapshot');
            $table->integer('quantity');
        });

        DB::table('store_orders')->insert([
            ['id' => 1, 'icamp_order_id' => 41, 'status' => 'confirmed', 'total_amount' => 25],
            ['id' => 2, 'icamp_order_id' => 41, 'status' => 'confirmed', 'total_amount' => 0],
            ['id' => 3, 'icamp_order_id' => 41, 'status' => 'pending_payment', 'total_amount' => 20],
            ['id' => 4, 'icamp_order_id' => 42, 'status' => 'confirmed', 'total_amount' => 0],
            ['id' => 5, 'icamp_order_id' => 41, 'status' => 'expired', 'total_amount' => 25],
            ['id' => 6, 'icamp_order_id' => 41, 'status' => 'confirmed', 'total_amount' => 20],
            ['id' => 7, 'icamp_order_id' => 41, 'status' => 'confirmed', 'total_amount' => 25],
        ]);
        DB::table('store_payments')->insert([
            ['store_order_id' => 1, 'status' => 'paid', 'refund_status' => null],
            ['store_order_id' => 3, 'status' => 'pending', 'refund_status' => null],
            ['store_order_id' => 5, 'status' => 'paid', 'refund_status' => 'queued'],
            ['store_order_id' => 7, 'status' => 'paid', 'refund_status' => 'queued'],
        ]);
        DB::table('store_order_lines')->insert([
            ['store_order_id' => 1, 'item_type' => 'product', 'item_name_snapshot' => 'Water', 'quantity' => 2],
            ['store_order_id' => 2, 'item_type' => 'service', 'item_name_snapshot' => 'Cleaning', 'quantity' => 1],
            ['store_order_id' => 4, 'item_type' => 'service', 'item_name_snapshot' => 'Other booking', 'quantity' => 1],
        ]);

        $orders = app(ReservationStoreOrders::class)->forReservation(41);

        $this->assertSame([2, 1], $orders->getCollection()->pluck('id')->all());
        $this->assertSame(['Cleaning'], $orders->items()[0]->lines->pluck('item_name_snapshot')->all());
        $this->assertSame([2], $orders->items()[1]->lines->pluck('quantity')->all());

        Schema::create('store_fulfillments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_order_id')->unique();
            $table->string('status');
            $table->timestamps();
        });
        foreach ([1, 2, 4, 7] as $storeOrderId) {
            DB::table('store_fulfillments')->insert(['store_order_id' => $storeOrderId, 'status' => 'new']);
        }

        $requests = app(ReservationStoreOrders::class);
        $this->assertSame(['latest_id' => 2, 'unread_count' => 2], $requests->newFulfillmentIndicator(41));
        $this->assertSame(['latest_id' => 2, 'unread_count' => 1], $requests->newFulfillmentIndicator(41, 1));
        $this->assertSame(['latest_id' => 0, 'unread_count' => 0], $requests->newFulfillmentIndicator(41, 2));
        $this->assertSame(['latest_id' => 3, 'unread_count' => 1], $requests->newFulfillmentIndicator(42));
        $this->assertFalse($requests->startFulfillment(41, 4));
        $this->assertFalse($requests->startFulfillment(41, 7));

        require_once database_path('migrations/2022_07_01_210154_create_permission_tables.php');
        (new \CreatePermissionTables)->up();
        $employee = (new User)->forceFill(['id' => 42, 'user_type' => 1, 'is_active' => 1]);
        $employee->setRelation('roles', $employee->newCollection());
        $employee->setRelation('permissions', $employee->newCollection([
            Permission::create(['name' => 'customer.myrequests.show', 'guard_name' => 'web', 'nickname_ar' => 'طلباتي', 'nickname_en' => 'My Requests']),
            Permission::create(['name' => 'bookings.view', 'guard_name' => 'web', 'nickname_ar' => 'عرض الحجز', 'nickname_en' => 'View reservation']),
        ]));
        $this->actingAs($employee);
        $request = Request::create('/orders/41/my-requests');
        $request->setUserResolver(fn () => $employee);
        $reservation = (new Order)->forceFill(['id' => 41]);
        $controller = app(ReservationStoreOrdersController::class);

        $view = $controller($request, $reservation, $requests)->getData();
        $this->assertTrue($view['canStartFulfillment']);
        $this->assertSame('new', $view['requests']->items()[0]->fulfillment_status);
        $this->assertSame(route('orders.my-requests', $reservation),
            $controller->start($request, $reservation, 2, $requests)->getTargetUrl());
        $this->assertTrue($requests->startFulfillment(41, 2));
        $this->assertSame('in_progress', $requests->forReservation(41)->items()[0]->fulfillment_status);
        $this->assertSame(['latest_id' => 1, 'unread_count' => 1], $requests->newFulfillmentIndicator(41));
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 4, 'status' => 'new']);
        $this->assertDatabaseHas('store_fulfillments', ['store_order_id' => 7, 'status' => 'new']);
    }

    public function test_scheduler_command_broadcasts_one_public_signal_for_new_fulfillments(): void
    {
        Schema::create('store_fulfillments', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->dateTime('first_alert_queued_at')->nullable();
        });
        DB::table('store_fulfillments')->insert([
            ['id' => 1, 'status' => 'new'],
            ['id' => 2, 'status' => 'new'],
            ['id' => 3, 'status' => 'in_progress'],
        ]);
        Event::fake([StoreFulfillmentsChanged::class]);

        $this->artisan('store:broadcast-fulfillments')->assertSuccessful();
        $this->artisan('store:broadcast-fulfillments')->assertSuccessful();

        Event::assertDispatchedTimes(StoreFulfillmentsChanged::class, 1);
        Event::assertDispatched(StoreFulfillmentsChanged::class, fn ($event) =>
            $event->broadcastOn()->name === 'store-fulfillments'
            && $event->broadcastWith() === []
            && $event->broadcastConnections() === ['pusher']);
        $this->assertSame(2, DB::table('store_fulfillments')->whereNotNull('first_alert_queued_at')->count());
        $this->assertDatabaseHas('store_fulfillments', ['id' => 3, 'first_alert_queued_at' => null]);
    }
}
