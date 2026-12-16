<?php

namespace Tests\Feature;

use App\Events\StoreFulfillmentAlert;
use App\Models\User;
use App\Notifications\StoreFulfillmentNotification;
use App\Services\StoreFulfillmentAlerts;
use App\Services\WhatsAppService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreFulfillmentAlertsTest extends TestCase
{
    public function test_each_active_employee_receives_one_web_and_pusher_alert_per_new_order(): void
    {
        config([
            'database.default' => 'fulfillment_alert_fixture',
            'database.connections.fulfillment_alert_fixture' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            ],
        ]);
        $this->createFixtureTables();
        Notification::fake();
        Event::fake([StoreFulfillmentAlert::class]);

        $role = Role::create(['name' => 'employee', 'guard_name' => 'web']);
        DB::table('users')->insert([
            ['id' => 1, 'is_active' => true, 'phone' => '+971500000001'],
            ['id' => 2, 'is_active' => true, 'phone' => null],
            ['id' => 3, 'is_active' => false, 'phone' => null],
            ['id' => 4, 'is_active' => true, 'phone' => null],
        ]);
        foreach (User::whereIn('id', [1, 2, 3])->get() as $employee) {
            $employee->assignRole($role);
        }
        DB::table('store_orders')->insert(['id' => 92, 'icamp_order_id' => 41]);
        DB::table('store_fulfillments')->insert(['id' => 5, 'status' => 'new', 'store_order_id' => 92]);

        $this->mock(WhatsAppService::class)
            ->shouldReceive('sendTextMessage')->once()
            ->with('971500000001', 'طلب متجر فن كامب #92 جاهز للتنفيذ.')
            ->andReturn(true);

        $alerts = app(StoreFulfillmentAlerts::class);
        $alerts->run();
        $alerts->run();

        Notification::assertSentToTimes(User::find(1), StoreFulfillmentNotification::class, 1);
        Notification::assertSentToTimes(User::find(2), StoreFulfillmentNotification::class, 1);
        Notification::assertNotSentTo(User::find(3), StoreFulfillmentNotification::class);
        Notification::assertNotSentTo(User::find(4), StoreFulfillmentNotification::class);
        Event::assertDispatchedTimes(StoreFulfillmentAlert::class, 2);
        $this->assertDatabaseCount('store_fulfillment_alerts', 3);
        $this->assertSame(3, DB::table('store_fulfillment_alerts')->where('status', 'sent')->count());
    }

    public function test_employees_can_start_orders_and_only_admins_receive_one_escalation_after_the_delay(): void
    {
        config([
            'database.default' => 'fulfillment_escalation_fixture',
            'database.connections.fulfillment_escalation_fixture' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            ],
        ]);
        $this->createFixtureTables();
        Event::fake([StoreFulfillmentAlert::class]);
        Notification::fake();
        DB::table('users')->insert([
            ['id' => 1, 'is_active' => true, 'phone' => null],
            ['id' => 2, 'is_active' => true, 'phone' => '+971500000002'],
            ['id' => 3, 'is_active' => true, 'phone' => null],
            ['id' => 4, 'is_active' => true, 'phone' => null],
        ]);
        foreach ([1 => 'employee', 2 => 'admin', 3 => 'super-admin', 4 => 'guest'] as $userId => $name) {
            User::find($userId)->assignRole(Role::create(['name' => $name, 'guard_name' => 'web']));
        }
        foreach ([5 => 92, 6 => 93] as $taskId => $orderId) {
            DB::table('store_orders')->insert(['id' => $orderId, 'icamp_order_id' => 41]);
            DB::table('store_fulfillments')->insert([
                'id' => $taskId, 'status' => 'new', 'store_order_id' => $orderId,
                'created_at' => now('UTC'), 'first_alert_queued_at' => now('UTC'),
            ]);
        }

        $this->actingAs(User::find(4))->postJson(route('store-fulfillment.start', 5))->assertForbidden();
        $this->actingAs(User::find(1))->postJson(route('store-fulfillment.settings'), ['escalation_minutes' => 3])->assertForbidden();
        $this->post(route('store-fulfillment.start', 6))->assertRedirect(route('store-fulfillment.index'));
        $this->post(route('store-fulfillment.start', 6))->assertRedirect(route('store-fulfillment.index'));
        $this->assertDatabaseHas('store_fulfillments', ['id' => 6, 'status' => 'in_progress']);

        $this->assertSame(1, StoreFulfillmentAlerts::escalationMinutes());
        $this->actingAs(User::find(2))->post(route('store-fulfillment.settings'), ['escalation_minutes' => 3])
            ->assertRedirect(route('store-fulfillment.index'));
        $this->assertSame(3, StoreFulfillmentAlerts::escalationMinutes());
        $this->mock(WhatsAppService::class)->shouldReceive('sendTextMessage')->once()
            ->with('971500000002', 'طلب متجر فن كامب #92 ما زال جديدًا ويحتاج متابعة.')
            ->andReturn(true);

        $alerts = app(StoreFulfillmentAlerts::class);
        $this->travel(2)->minutes();
        $alerts->run();
        Event::assertNotDispatched(StoreFulfillmentAlert::class);
        $this->travel(1)->minute();
        $alerts->run();
        $alerts->run();

        Event::assertDispatchedTimes(StoreFulfillmentAlert::class, 1);
        $this->assertSame([2], DB::table('store_fulfillment_alerts')->where('kind', 'escalation')->distinct()->pluck('recipient_id')->all());
        $this->assertDatabaseMissing('store_fulfillment_alerts', ['fulfillment_id' => 6]);
    }

    private function createFixtureTables(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_active');
            $table->string('phone')->nullable();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('model_id');
            $table->string('model_type');
        });
        Schema::create('store_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('icamp_order_id');
        });
        Schema::create('store_fulfillments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_order_id');
            $table->string('status');
            $table->dateTime('first_alert_queued_at')->nullable();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_16_160001_create_store_fulfillment_alerts_table.php');
        $migration->up();
        $escalation = require database_path('migrations/2026_12_16_160002_add_store_fulfillment_escalation.php');
        $escalation->up();
    }
}
