<?php

namespace App\Services;

use Illuminate\Http\Request;

final class PaymenntWebhookSignature
{
    public function messageId(Request $request): ?string
    {
        $id = $request->header('message-id');
        $timestamp = $request->header('message-timestamp');
        $signatures = $request->header('message-signature');
        $secret = (string) config('services.paymennt.webhook_secret');
        $decodedSecret = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);

        if (! is_string($id) || ! preg_match('/\A[A-Za-z0-9_:-]{1,255}\z/', $id)
            || ! is_string($timestamp) || ! preg_match('/\A[0-9]{1,12}\z/', $timestamp)
            || abs(now()->timestamp - (int) $timestamp) > 300
            || ! is_string($signatures) || $decodedSecret === false || $decodedSecret === '') {
            return null;
        }

        $digest = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$request->getContent(), $decodedSecret, true));
        foreach (preg_split('/\s+/', trim($signatures)) as $signature) {
            if (hash_equals('v1,'.$digest, $signature)) {
                return $id;
            }
        }

        return null;
    }
}
