<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UnifiedPaymenntWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'payment_webhook_fixture',
            'database.connections.payment_webhook_fixture' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            ],
            'services.paymennt.webhook_secret' => 'whsec_'.base64_encode('fixture-signing-secret'),
            'services.paymennt.test_mode' => true,
        ]);

        Http::preventStrayRequests();
        Schema::create('store_payment_webhook_inbox', function (Blueprint $table): void {
            $table->id();
            $table->string('provider_scope');
            $table->string('message_id');
            $table->string('event_type');
            $table->string('checkout_reference');
            $table->string('order_reference')->nullable();
            $table->dateTime('received_at');
            $table->dateTime('available_at');
            $table->unique(['provider_scope', 'message_id']);
        });
    }

    public function test_it_accepts_a_signed_store_event_once_without_a_provider_request(): void
    {
        $this->webhook('fixture-event', 'fixture-signing-secret')->assertNoContent();
        $this->webhook('fixture-event', 'fixture-signing-secret')->assertNoContent();

        $this->assertDatabaseCount('store_payment_webhook_inbox', 1);
        $this->assertDatabaseHas('store_payment_webhook_inbox', [
            'provider_scope' => 'paymennt:test',
            'message_id' => 'fixture-event',
            'event_type' => 'checkout.paid',
            'checkout_reference' => 'fixture-checkout',
            'order_reference' => 'funcamp-store-42',
        ]);
        Http::assertNothingSent();
    }

    public function test_invalid_or_stale_events_do_not_enter_the_inbox(): void
    {
        $this->webhook('fixture-invalid', 'wrong-secret')->assertUnauthorized();
        $this->webhook('fixture-stale', 'fixture-signing-secret', age: 301)->assertUnauthorized();

        $this->assertDatabaseCount('store_payment_webhook_inbox', 0);
    }

    public function test_it_rechecks_a_reservation_payment_and_only_creates_one_deposit(): void
    {
        Schema::create('payment_links', function (Blueprint $table): void {
            $table->id();
            $table->string('checkout_id');
            $table->string('order_id_paymennt');
            $table->decimal('amount', 10, 2);
            $table->string('status');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('last_status_check')->nullable();
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('account_id');
            $table->decimal('price', 10, 2);
            $table->string('payment_method');
            $table->string('statement');
            $table->boolean('verified');
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('payment_id');
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('type');
            $table->string('source');
            $table->dateTime('date');
            $table->boolean('verified');
            $table->timestamps();
        });
        DB::table('payment_links')->insert([
            'checkout_id' => 'fixture-checkout', 'order_id_paymennt' => 'funcamp_42', 'amount' => 100,
            'status' => 'pending', 'order_id' => 42, 'account_id' => 8, 'customer_id' => 7,
        ]);
        $snapshot = ['id' => 'fixture-checkout', 'orderId' => 'funcamp_42', 'status' => 'PAID', 'currency' => 'AED'];
        Http::fake([
            'https://api.test.paymennt.com/mer/v2.0/checkout/fixture-checkout' => Http::sequence()
                ->push(['success' => true, 'result' => $snapshot + ['amount' => 5]])
                ->push(['success' => true, 'result' => $snapshot + ['amount' => 100]])
                ->push(['success' => true, 'result' => $snapshot + ['amount' => 100]]),
        ]);

        $this->webhook('booking-payment', 'fixture-signing-secret', orderReference: 'funcamp_42')
            ->assertStatus(503);
        $this->assertDatabaseHas('payment_links', ['status' => 'pending']);
        $this->webhook('booking-payment', 'fixture-signing-secret', orderReference: 'funcamp_42')
            ->assertNoContent();
        $this->webhook('booking-payment', 'fixture-signing-secret', orderReference: 'funcamp_42')
            ->assertNoContent();

        $this->assertDatabaseHas('payment_links', ['status' => 'paid']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('store_payment_webhook_inbox', 0);
    }

    private function webhook(string $messageId, string $secret, int $age = 0, string $orderReference = 'funcamp-store-42'): TestResponse
    {
        $body = json_encode([
            'event' => 'checkout.paid',
            'data' => ['id' => 'fixture-checkout', 'orderId' => $orderReference],
        ], JSON_THROW_ON_ERROR);
        $timestamp = now()->timestamp - $age;
        $signature = base64_encode(hash_hmac('sha256', "{$messageId}.{$timestamp}.{$body}", $secret, true));

        return $this->call('POST', '/webhooks/paymennt', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_MESSAGE_ID' => $messageId,
            'HTTP_MESSAGE_TIMESTAMP' => (string) $timestamp,
            'HTTP_MESSAGE_SIGNATURE' => 'v1,'.$signature,
        ], content: $body);
    }
}
