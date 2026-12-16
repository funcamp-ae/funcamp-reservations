<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Services\PaymenntService;
use App\Services\PaymenntWebhookSignature;
use Brick\Math\BigDecimal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class WebhookController extends Controller
{
    public function handle(Request $request, PaymenntWebhookSignature $signature, PaymenntService $paymennt): Response
    {
        $messageId = $signature->messageId($request);
        abort_if($messageId === null, 401);

        $body = json_decode($request->getContent(), true);
        abort_unless(is_array($body), 400);
        $data = $body['data'] ?? $body['payload'] ?? $body;
        $event = $body['event'] ?? $body['type'] ?? 'checkout.updated';
        abort_unless(is_array($data) && is_string($event) && strlen($event) <= 128, 400);

        $reference = $data['id'] ?? null;
        $orderReference = $data['orderId'] ?? null;
        abort_unless(is_string($reference) && $reference !== '' && strlen($reference) <= 255, 400);
        abort_unless($orderReference === null || (is_string($orderReference) && strlen($orderReference) <= 255), 400);

        if ($this->isStoreCheckout($reference, $orderReference)) {
            abort_unless(Schema::hasTable('store_payment_webhook_inbox'), 503);

            DB::table('store_payment_webhook_inbox')->insertOrIgnore([
                'provider_scope' => config('services.paymennt.test_mode') ? 'paymennt:test' : 'paymennt:live',
                'message_id' => $messageId,
                'event_type' => $event,
                'checkout_reference' => $reference,
                'order_reference' => $orderReference,
                'received_at' => now('UTC'),
                'available_at' => now('UTC'),
            ]);

            return response()->noContent();
        }

        $link = PaymentLink::query()->where('checkout_id', $reference)->first();
        if ($link === null) {
            return response()->noContent();
        }

        $result = $paymennt->getCheckoutStatus($reference);
        abort_unless(($result['success'] ?? false) && is_array($result['data'] ?? null), 503);
        $snapshot = $result['data'];
        abort_unless(($snapshot['id'] ?? null) === $reference, 503);

        DB::transaction(function () use ($link, $snapshot): void {
            $current = PaymentLink::query()->whereKey($link->id)->lockForUpdate()->first();
            if ($current === null) {
                return;
            }

            $status = match ($snapshot['status'] ?? null) {
                'PAID' => 'paid',
                'FAILED', 'CANCELLED' => 'cancelled',
                'EXPIRED' => 'expired',
                default => null,
            };

            if ($status === 'paid') {
                $this->applyPaidLink($current, $snapshot);
            } elseif ($status !== null && $current->status === 'pending') {
                $current->update(['status' => $status, 'last_status_check' => now()]);
            }
        }, attempts: 3);

        return response()->noContent();
    }

    private function isStoreCheckout(string $reference, ?string $orderReference): bool
    {
        return str_starts_with($orderReference ?? '', 'funcamp-store-')
            || (Schema::hasTable('store_payments') && DB::table('store_payments')
                ->where('provider', 'paymennt')
                ->where('provider_checkout_reference', $reference)
                ->exists());
    }

    private function applyPaidLink(PaymentLink $link, array $snapshot): void
    {
        $amount = $snapshot['amount'] ?? $snapshot['grandtotal'] ?? null;
        if (is_float($amount)) {
            $amount = json_encode($amount, JSON_THROW_ON_ERROR);
        }
        abort_unless(($snapshot['currency'] ?? null) === 'AED'
            && (is_int($amount) || is_string($amount))
            && preg_match('/\A[0-9]+(?:\.[0-9]+)?\z/', (string) $amount)
            && BigDecimal::of($amount)->isEqualTo($link->amount), 503);
        abort_if($link->order_id_paymennt && ($snapshot['orderId'] ?? null) !== $link->order_id_paymennt, 503);

        $link->update([
            'status' => 'paid',
            'paid_at' => $link->paid_at ?? (isset($snapshot['paidOn']) ? Carbon::parse($snapshot['paidOn']) : now()),
            'last_status_check' => now(),
        ]);

        if ($link->payment_id || ! $link->order_id || ! $link->account_id) {
            return;
        }

        $netAmount = $link->net_amount_after_fees;
        $payment = Payment::create([
            'order_id' => $link->order_id,
            'account_id' => $link->account_id,
            'price' => $netAmount,
            'payment_method' => 'payment_link',
            'statement' => $link->statement ?? ' ',
            'verified' => false,
            'handled_by' => $link->handled_by,
            'image_path' => null,
        ]);
        Transaction::create([
            'account_id' => $link->account_id,
            'amount' => $netAmount,
            'type' => 'deposit',
            'source' => 'reservation_payments',
            'date' => now(),
            'payment_id' => $payment->id,
            'verified' => 0,
            'order_id' => $link->order_id,
            'handled_by' => $link->handled_by,
            'customer_id' => $link->customer_id,
        ]);
        $link->update(['payment_id' => $payment->id]);
    }
}
