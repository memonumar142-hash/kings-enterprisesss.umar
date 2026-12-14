<?php

namespace App\Services\Payments;

use App\Models\ShopOrder;
use App\Models\ShopPayment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PhonePe Payment Gateway v2, standard checkout.
 *
 * The server gets an OAuth token, creates a checkout session and later asks
 * PhonePe for the real order status. A browser message is never trusted.
 */
class PhonePeGateway
{
    public function __construct(private array $config) {}

    public function configured(): bool
    {
        return filled($this->config['client_id'] ?? null)
            && filled($this->config['client_secret'] ?? null);
    }

    public function baseUrl(): string
    {
        return ($this->config['sandbox'] ?? true)
            ? $this->config['sandbox_base']
            : $this->config['production_base'];
    }

    public function createOrder(ShopPayment $payment, ShopOrder $order): array
    {
        try {
            $response = $this->client()->post($this->baseUrl().'/checkout/v2/pay', [
                'merchantOrderId' => $payment->provider_order_id,
                'amount' => (int) round(((float) $order->total) * 100),
                'expireAfter' => 1200,
                'paymentFlow' => [
                    'type' => 'PG_CHECKOUT',
                    'message' => 'Kings Enterprises order '.$order->reference,
                    'merchantUrls' => [
                        'redirectUrl' => route('payments.phonepe.return', $payment),
                    ],
                ],
                'metaInfo' => [
                    'udf1' => $order->reference,
                    'udf2' => (string) $payment->id,
                ],
            ]);
        } catch (ConnectionException $error) {
            Log::warning('PhonePe could not be reached.', ['payment' => $payment->id]);
            throw new PaymentGatewayException('The PhonePe page is not reachable right now. Try again in a moment.');
        }

        if ($response->failed()) {
            Log::warning('PhonePe checkout creation failed.', [
                'payment' => $payment->id,
                'status' => $response->status(),
                'error' => $response->json('message') ?? $response->json('code'),
            ]);
            throw new PaymentGatewayException('PhonePe could not start this payment. Try again or choose another method.');
        }

        $data = $response->json() ?? [];

        if (empty($data['redirectUrl'])) {
            throw new PaymentGatewayException('PhonePe did not return a checkout page. Try again.');
        }

        return $data;
    }

    /** Real server-side status, used after the return redirect and webhooks. */
    public function status(string $merchantOrderId): array
    {
        try {
            $response = $this->client()->get(
                $this->baseUrl().'/checkout/v2/order/'.rawurlencode($merchantOrderId).'/status',
                ['details' => true, 'errorContext' => true]
            );
        } catch (ConnectionException $error) {
            Log::warning('PhonePe status check could not connect.', ['merchant_order_id' => $merchantOrderId]);
            throw new PaymentGatewayException('PhonePe status is temporarily unavailable.');
        }

        if ($response->failed()) {
            Log::warning('PhonePe status check failed.', [
                'merchant_order_id' => $merchantOrderId,
                'status' => $response->status(),
            ]);
            throw new PaymentGatewayException('PhonePe status is temporarily unavailable.');
        }

        return $response->json() ?? [];
    }

    /**
     * PhonePe sends SHA256(username:password) in the Authorization header.
     * The username and password are set on the PhonePe dashboard.
     */
    public function webhookValid(?string $authorization): bool
    {
        $username = (string) ($this->config['webhook_username'] ?? '');
        $password = (string) ($this->config['webhook_password'] ?? '');

        if ($username === '' || $password === '' || ! is_string($authorization)) {
            return false;
        }

        return hash_equals(hash('sha256', $username.':'.$password), strtolower(trim($authorization)));
    }

    protected function client(): PendingRequest
    {
        return Http::withToken($this->token(), 'O-Bearer')->acceptJson()->timeout(20);
    }

    protected function token(): string
    {
        if (! $this->configured()) {
            throw new PaymentGatewayException('PhonePe is not configured.');
        }

        $key = 'phonepe:token:'.sha1((string) $this->config['client_id']);

        return Cache::remember($key, 840, function () {
            $url = ($this->config['sandbox'] ?? true)
                ? $this->config['sandbox_token_url']
                : $this->config['production_token_url'];

            $response = Http::asForm()->timeout(20)->post($url, [
                'client_id' => $this->config['client_id'],
                'client_version' => $this->config['client_version'] ?? 1,
                'client_secret' => $this->config['client_secret'],
                'grant_type' => 'client_credentials',
            ]);

            if ($response->failed() || ! $response->json('access_token')) {
                Log::error('PhonePe token request failed.', ['status' => $response->status()]);
                throw new PaymentGatewayException('PhonePe is not available right now. Try again later.');
            }

            return (string) $response->json('access_token');
        });
    }
}
