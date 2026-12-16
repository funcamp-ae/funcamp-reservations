<?php

namespace Tests\Feature;

use App\Services\ReservationStoreOrders;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
    }

    public function test_reservation_qr_encodes_the_same_store_url_as_the_link(): void
    {
        config(['services.funcamp_store.web_origin' => 'https://store.funcamp.ae/']);
        $url = 'https://store.funcamp.ae/reservation/383';
        $qr = QrCode::create($url)->setSize(128)->setMargin(16);
        $image = (new SvgWriter())->write($qr)->getDataUri();

        $html = Blade::render('<x-store-reservation-qr :reservation-id="383" />');

        $this->assertStringContainsString('href="'.$url.'"', $html);
        $this->assertStringContainsString('src="'.$image.'"', $html);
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
    }
}
