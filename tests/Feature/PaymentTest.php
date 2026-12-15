<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\EmailLog;
use App\Models\ShopOrder;
use App\Models\ShopPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Cache::flush();
        config(['mail.resend.api_key' => null]);

        config([
            'payments.sandbox' => true,
            'payments.phonepe.sandbox' => true,
            'payments.phonepe.client_id' => 'phonepe-test-client',
            'payments.phonepe.client_secret' => 'phonepe-test-secret',
            'payments.phonepe.client_version' => 1,
            'payments.phonepe.webhook_username' => 'hook-user',
            'payments.phonepe.webhook_password' => 'hook-pass',
            'payments.razorpay.key_id' => 'rzp_test_key',
            'payments.razorpay.key_secret' => 'rzp_test_secret',
            'payments.razorpay.webhook_secret' => 'rzp_hook_secret',
        ]);
    }

    protected function product(array $overrides = []): CompanyProduct
    {
        return CompanyProduct::create(array_merge([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => ['M', 'L'],
            'price' => 499.00,
            'is_active' => true,
        ], $overrides));
    }

    protected function checkout(string $method = 'cod'): ShopOrder
    {
        $product = $this->product();

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => 1,
        ]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Test Buyer',
            'email' => 'buyer@example.com',
            'phone' => '9975165154',
            'house_number' => 'Flat 4B, Sai Residency',
            'street_area' => '12 Test Road, Kondhwa',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'payment_method' => $method,
        ])->assertRedirect();

        return ShopOrder::query()->latest('id')->firstOrFail();
    }

    protected function payment(ShopOrder $order): ShopPayment
    {
        return $order->payments()->latest('id')->firstOrFail();
    }

    protected function fakePhonePeToken(): array
    {
        return ['*oauth/token' => Http::response([
            'access_token' => 'phonepe-test-token',
            'expires_at' => time() + 900,
        ])];
    }

    protected function completedPhonePeStatus(int $amount = 49900): array
    {
        return [
            'orderId' => 'OMO_TEST_1',
            'state' => 'COMPLETED',
            'amount' => $amount,
            'paymentDetails' => [[
                'transactionId' => 'OM_PHONEPE_TX_1',
                'state' => 'COMPLETED',
                'amount' => $amount,
            ]],
        ];
    }

    protected function failedPhonePeStatus(int $amount = 49900): array
    {
        return [
            'orderId' => 'OMO_TEST_1',
            'state' => 'FAILED',
            'amount' => $amount,
            'errorCode' => 'INVALID_MPIN',
            'errorContext' => ['description' => 'Wrong MPIN was entered'],
            'paymentDetails' => [[
                'transactionId' => 'OM_PHONEPE_TX_FAILED',
                'state' => 'FAILED',
                'errorCode' => 'INVALID_MPIN',
            ]],
        ];
    }

    public function test_all_three_methods_are_offered_and_unconfigured_online_methods_stay_disabled(): void
    {
        $product = $this->product();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'size' => 'M', 'quantity' => 1]);

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Cash on Delivery')
            ->assertSee('PhonePe')
            ->assertSee('Google Pay');

        // With keys configured both online methods are enabled.
        $methods = app(\App\Services\Payments\PaymentService::class)->methods();
        $this->assertTrue($methods['cod']['enabled']);
        $this->assertTrue($methods['phonepe']['enabled']);
        $this->assertTrue($methods['gpay']['enabled']);
    }

    public function test_phonepe_stays_unavailable_without_keys_and_cannot_be_posted(): void
    {
        config(['payments.phonepe.client_id' => null, 'payments.phonepe.client_secret' => null]);

        $product = $this->product();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'size' => 'M', 'quantity' => 1]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Test Buyer',
            'email' => 'buyer@example.com',
            'phone' => '9975165154',
            'house_number' => 'Flat 4B',
            'street_area' => 'Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'payment_method' => 'phonepe',
        ])->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('shop_orders', 0);
    }

    public function test_cash_on_delivery_creates_a_pending_payment_record(): void
    {
        $order = $this->checkout('cod');
        $payment = $this->payment($order);

        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('cod', $payment->provider);
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->transaction_id);
        $this->assertNull($payment->verified_at);
    }

    public function test_phonepe_creates_a_server_side_checkout_and_redirects_to_its_page(): void
    {
        Http::fake($this->fakePhonePeToken() + [
            '*checkout/v2/pay' => Http::response([
                'orderId' => 'OMO_TEST_1',
                'state' => 'PENDING',
                'redirectUrl' => 'https://merchant.phonepe.test/checkout/session-1',
            ]),
        ]);

        $order = $this->checkout('phonepe');
        $payment = $this->payment($order);

        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->transaction_id);

        $this->get(route('payments.pay', $payment))
            ->assertRedirect('https://merchant.phonepe.test/checkout/session-1');

        $payment->refresh();

        $this->assertNotEmpty($payment->provider_order_id);
        $this->assertSame('pending', $payment->status);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/checkout/v2/pay')
            && $request->hasHeader('Authorization', 'O-Bearer phonepe-test-token')
            && $request['amount'] === 49900
            && $request['merchantOrderId'] === $payment->provider_order_id);
    }

    public function test_phonepe_return_uses_the_status_api_not_the_browser_message(): void
    {
        $order = $this->checkout('phonepe');
        $payment = $this->payment($order);
        $payment->update(['provider_order_id' => 'KE-PHONEPE-1']);

        Http::fake($this->fakePhonePeToken() + [
            '*checkout/v2/order/*/status*' => Http::response($this->completedPhonePeStatus()),
        ]);

        $this->get(route('payments.phonepe.return', $payment).'?status=FAILED')
            ->assertRedirect(route('payments.result', $payment));

        $payment->refresh();
        $order->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertSame('OM_PHONEPE_TX_1', $payment->transaction_id);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paidPayment());

        $this->assertDatabaseHas('email_logs', [
            'shop_order_id' => $order->id,
            'template' => 'order-confirmation',
            'dedupe_key' => 'order:'.$order->id.':confirmed',
        ]);
        $this->assertDatabaseHas('email_logs', [
            'shop_order_id' => $order->id,
            'template' => 'payment-confirmation',
            'dedupe_key' => 'payment:'.$payment->id.':paid',
        ]);

        $this->get(route('payments.receipt', $payment))
            ->assertOk()
            ->assertSee('OM_PHONEPE_TX_1')
            ->assertSee('Payment receipt');
    }

    public function test_phonepe_failed_status_is_saved_and_never_shows_success(): void
    {
        $order = $this->checkout('phonepe');
        $payment = $this->payment($order);
        $payment->update(['provider_order_id' => 'KE-PHONEPE-2']);

        Http::fake($this->fakePhonePeToken() + [
            '*checkout/v2/order/*/status*' => Http::response($this->failedPhonePeStatus()),
        ]);

        $this->get(route('payments.phonepe.return', $payment))
            ->assertRedirect(route('payments.result', $payment));

        $payment->refresh();

        $this->assertSame('failed', $payment->status);
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paidPayment());
        $this->assertDatabaseHas('shop_order_status_history', [
            'shop_order_id' => $order->id,
            'note' => 'Online payment failed. Wrong MPIN was entered',
        ]);
    }

    public function test_phonepe_amount_mismatch_is_marked_failed(): void
    {
        $order = $this->checkout('phonepe');
        $payment = $this->payment($order);
        $payment->update(['provider_order_id' => 'KE-PHONEPE-3']);

        Http::fake($this->fakePhonePeToken() + [
            '*checkout/v2/order/*/status*' => Http::response($this->completedPhonePeStatus(100)),
        ]);

        $this->get(route('payments.phonepe.return', $payment));

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('The paid amount did not match the order.', $payment->fresh()->failure_reason);
    }

    public function test_phonepe_webhook_checks_the_signature_and_ignores_duplicates(): void
    {
        $order = $this->checkout('phonepe');
        $payment = $this->payment($order);
        $payment->update(['provider_order_id' => 'KE-PHONEPE-4']);

        Http::fake($this->fakePhonePeToken() + [
            '*checkout/v2/order/*/status*' => Http::response($this->completedPhonePeStatus()),
        ]);

        $payload = [
            'event' => 'checkout.order.completed',
            'payload' => ['merchantOrderId' => 'KE-PHONEPE-4', 'state' => 'COMPLETED', 'amount' => 49900],
        ];

        $this->postJson(route('webhooks.phonepe'), $payload)
            ->assertStatus(401);

        $this->assertSame('pending', $payment->fresh()->status);

        $headers = ['Authorization' => hash('sha256', 'hook-user:hook-pass')];

        $this->postJson(route('webhooks.phonepe'), $payload, $headers)->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);

        // A duplicate webhook must not create a second record or email.
        $this->postJson(route('webhooks.phonepe'), $payload, $headers)->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, $order->history()->where('note', 'like', 'Online payment verified%')->count());
        $this->assertSame(1, EmailLog::where('dedupe_key', 'payment:'.$payment->id.':paid')->count());
    }

    public function test_razorpay_creates_a_gateway_order_and_renders_official_checkout(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_TEST123']),
        ]);

        $order = $this->checkout('gpay');
        $payment = $this->payment($order);

        $this->get(route('payments.pay', $payment))
            ->assertOk()
            ->assertSee('checkout.razorpay.com/v1/checkout.js')
            ->assertSee('order_TEST123')
            ->assertSee('rzp_test_key');

        $this->assertSame('order_TEST123', $payment->fresh()->provider_order_id);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders'
            && $request['amount'] === 49900
            && $request['currency'] === 'INR');
    }

    public function test_razorpay_callback_needs_a_valid_signature_and_a_verified_captured_payment(): void
    {
        $order = $this->checkout('gpay');
        $payment = $this->payment($order);
        $payment->update(['provider_order_id' => 'order_TEST123']);

        $orderId = 'order_TEST123';
        $paymentId = 'pay_TEST123';
        $signature = hash_hmac('sha256', $orderId.'|'.$paymentId, 'rzp_test_secret');

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_TEST123' => Http::response([
                'id' => $paymentId,
                'order_id' => $orderId,
                'status' => 'captured',
                'amount' => 49900,
            ]),
        ]);

        // A forged signature changes nothing.
        $this->post(route('payments.razorpay.callback', $payment), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => 'forged',
        ])->assertRedirect();

        $this->assertSame('pending', $payment->fresh()->status);

        $this->post(route('payments.razorpay.callback', $payment), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ])->assertRedirect(route('payments.result', $payment));

        $payment->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertSame($paymentId, $payment->transaction_id);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(1, EmailLog::where('dedupe_key', 'payment:'.$payment->id.':paid')->count());

        // Duplicate callback is safe.
        $this->post(route('payments.razorpay.callback', $payment), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ]);

        $this->assertSame(1, $order->history()->where('note', 'like', 'Online payment verified%')->count());
        $this->assertSame(1, EmailLog::where('dedupe_key', 'payment:'.$payment->id.':paid')->count());
    }

    public function test_razorpay_webhook_needs_a_valid_signature(): void
    {
        $order = $this->checkout('gpay');
        $payment = $this->payment($order);
        $payment->update(['provider_order_id' => 'order_TEST456']);

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_TEST456' => Http::response([
                'id' => 'pay_TEST456',
                'order_id' => 'order_TEST456',
                'status' => 'captured',
                'amount' => 49900,
            ]),
        ]);

        $raw = json_encode([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_TEST456',
                'order_id' => 'order_TEST456',
                'status' => 'captured',
                'amount' => 49900,
            ]]],
        ]);

        $signature = hash_hmac('sha256', $raw, 'rzp_hook_secret');

        $this->call('POST', route('webhooks.razorpay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'wrong',
        ], $raw)->assertStatus(401);

        $this->assertSame('pending', $payment->fresh()->status);

        $this->call('POST', route('webhooks.razorpay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_receipt_and_payment_pages_are_private(): void
    {
        $order = $this->checkout('gpay');
        $payment = $this->payment($order);
        $payment->update([
            'provider_order_id' => 'order_PRIVATE',
            'status' => 'paid',
            'transaction_id' => 'pay_PRIVATE',
            'verified_at' => now(),
        ]);

        // The guest who placed the order can see it.
        $this->get(route('payments.receipt', $payment))->assertOk();

        $this->flushSession();

        $this->get(route('payments.receipt', $payment))->assertNotFound();
        $this->get(route('payments.result', $payment))->assertNotFound();
    }

    public function test_paid_receipt_is_not_available_for_a_pending_payment(): void
    {
        $order = $this->checkout('phonepe');
        $payment = $this->payment($order);

        $this->get(route('payments.receipt', $payment))->assertNotFound();
    }

    public function test_retry_creates_a_fresh_payment_attempt_without_reusing_the_old_one(): void
    {
        $order = $this->checkout('phonepe');
        $first = $this->payment($order);

        $this->post(route('payments.retry', $order))->assertRedirect();

        $this->assertSame('failed', $first->fresh()->status);
        $this->assertSame(2, $order->payments()->count());
        $this->assertSame('pending', $order->fresh()->payment_status);
    }
}
