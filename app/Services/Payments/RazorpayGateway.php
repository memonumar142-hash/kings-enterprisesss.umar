<?php

namespace App\Services\Payments;

use App\Models\ShopOrder;
use App\Models\ShopPayment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay Orders API. Google Pay has no merchant API of its own, so Google
 * Pay UPI payments run through Razorpay's official UPI checkout.
 */
class RazorpayGateway
{
    public function __construct(private array $config) {}

    public function configured(): bool
    {
        return filled($this->config['key_id'] ?? null)
            && filled($this->config['key_secret'] ?? null);
    }

    public function createOrder(ShopPayment $payment, ShopOrder $order): array
    {
        $receipt = substr('KE-'.$order->reference.'-'.$payment->id, 0, 40);
        $amount = (int) round(((float) $order->total) * 100);

        try {
            $response = Http::withBasicAuth((string) $this->config['key_id'], (string) $this->config['key_secret'])
                ->acceptJson()
                ->timeout(20)
                ->post($this->config['base_url'].'/orders', [
                    'amount' => $amount,
                    'currency' => 'INR',
                    'receipt' => $receipt,
                    'notes' => [
                        'order' => $order->reference,
                        'payment_id' => (string) $payment->id,
                    ],
                ]);
        } catch (ConnectionException $error) {
            Log::warning('Razorpay could not be reached.', ['payment' => $payment->id]);
            throw new PaymentGatewayException('The payment page is not reachable right now. Try again in a moment.');
        }

        if ($response->failed() || empty($response->json('id'))) {
            Log::warning('Razorpay order creation failed.', [
                'payment' => $payment->id,
                'status' => $response->status(),
                'error' => $response->json('error.description'),
            ]);
            throw new PaymentGatewayException('The payment could not be started. Try again or choose another method.');
        }

        return [
            'id' => (string) $response->json('id'),
            'key' => (string) $this->config['key_id'],
            'amount' => $amount,
            'checkout_url' => $this->config['checkout_url'],
        ];
    }

    public function fetchPayment(string $paymentId): array
    {
        try {
            $response = Http::withBasicAuth((string) $this->config['key_id'], (string) $this->config['key_secret'])
                ->acceptJson()
                ->timeout(20)
                ->get($this->config['base_url'].'/payments/'.rawurlencode($paymentId));
        } catch (ConnectionException $error) {
            Log::warning('Razorpay payment status could not connect.', ['payment_id' => $paymentId]);
            throw new PaymentGatewayException('Payment status is temporarily unavailable.');
        }

        if ($response->failed()) {
            Log::warning('Razorpay payment status failed.', ['payment_id' => $paymentId, 'status' => $response->status()]);
            throw new PaymentGatewayException('Payment status is temporarily unavailable.');
        }

        return $response->json() ?? [];
    }

    /** HMAC SHA256(order_id|payment_id, key_secret) from Razorpay Checkout. */
    public function callbackValid(string $orderId, string $paymentId, string $signature): bool
    {
        if ($orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) $this->config['key_secret']);

        return hash_equals($expected, $signature);
    }

    /** HMAC SHA256 of the raw webhook body with the webhook secret. */
    public function webhookValid(string $rawBody, ?string $signature): bool
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');

        if ($secret === '' || ! is_string($signature) || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }
}
