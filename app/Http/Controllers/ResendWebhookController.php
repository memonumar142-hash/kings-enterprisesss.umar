<?php

namespace App\Http\Controllers;

use App\Services\Email\EmailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Signed Resend delivery webhooks. Resend signs with Svix headers. A message
 * is marked delivered only here, after the signature is checked.
 */
class ResendWebhookController extends Controller
{
    public function handle(Request $request, EmailService $emails): JsonResponse
    {
        $raw = $request->getContent();

        if (! $this->validSignature(
            (string) $request->header('svix-id'),
            (string) $request->header('svix-timestamp'),
            (string) $request->header('svix-signature'),
            $raw
        )) {
            Log::warning('Resend webhook signature rejected.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $type = (string) ($payload['type'] ?? '');
        $emailId = (string) ($payload['data']['email_id'] ?? '');

        try {
            $emails->applyDeliveryEvent($emailId, $type, $payload);
        } catch (Throwable $error) {
            Log::error('Resend webhook could not be saved.', ['message' => $error->getMessage()]);

            return response()->json(['message' => 'Could not save the event.'], 503);
        }

        return response()->json(['received' => true]);
    }

    protected function validSignature(string $id, string $timestamp, string $signatureHeader, string $raw): bool
    {
        $secret = (string) config('mail.resend.webhook_secret');

        if ($secret === '' || $id === '' || $timestamp === '' || $signatureHeader === '') {
            return false;
        }

        // Reject old or far-future timestamps (replay window: 5 minutes).
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $encoded = str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret;
        $key = base64_decode($encoded, true);

        if ($key === false) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$raw, $key, true));

        foreach (explode(' ', $signatureHeader) as $part) {
            $bits = explode(',', $part, 2);

            if (count($bits) === 2 && $bits[0] === 'v1' && hash_equals($expected, $bits[1])) {
                return true;
            }
        }

        return false;
    }
}
