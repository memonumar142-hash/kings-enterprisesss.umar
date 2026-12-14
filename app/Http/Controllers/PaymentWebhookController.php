<?php

namespace App\Http\Controllers;

use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gateway-to-gateway webhooks. No login and no CSRF token: each request must
 * carry a valid signature. The payment status is still fetched from the
 * gateway API before any order changes.
 */
class PaymentWebhookController extends Controller
{
    public function phonePe(Request $request, PaymentService $payments): JsonResponse
    {
        if (! $payments->phonePe()->webhookValid($request->header('Authorization'))) {
            Log::warning('PhonePe webhook signature rejected.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = $request->json()->all();

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        try {
            $payments->handlePhonePeWebhook($payload);
        } catch (Throwable $error) {
            Log::error('PhonePe webhook could not be processed.', ['message' => $error->getMessage()]);

            // A non-2xx reply asks PhonePe to send the webhook again.
            return response()->json(['message' => 'Status check failed.'], 503);
        }

        return response()->json(['received' => true]);
    }

    public function razorpay(Request $request, PaymentService $payments): JsonResponse
    {
        $raw = $request->getContent();

        if (! $payments->razorpay()->webhookValid($raw, $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook signature rejected.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        try {
            $payments->handleRazorpayWebhook($payload);
        } catch (Throwable $error) {
            Log::error('Razorpay webhook could not be processed.', ['message' => $error->getMessage()]);

            return response()->json(['message' => 'Status check failed.'], 503);
        }

        return response()->json(['received' => true]);
    }
}
