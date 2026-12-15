<?php

namespace App\Services\Payments;

use App\Models\ShopOrder;
use App\Models\ShopPayment;
use App\Services\Email\EmailService;
use App\Services\OrderNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * One place for gateway setup, status verification and idempotent updates.
 * Gateway responses are checked on the server. A browser page never decides
 * that a payment succeeded.
 */
class PaymentService
{
    public function phonePe(): PhonePeGateway
    {
        return new PhonePeGateway(config('payments.phonepe', []));
    }

    public function razorpay(): RazorpayGateway
    {
        return new RazorpayGateway(config('payments.razorpay', []));
    }

    /** @return array<string, array{label:string, gateway:?string, description:string, enabled:bool}> */
    public function methods(): array
    {
        $methods = config('payments.methods', []);

        foreach ($methods as $key => &$method) {
            $method['enabled'] = match ($method['gateway'] ?? null) {
                null => true,
                'phonepe' => $this->phonePe()->configured(),
                'razorpay' => $this->razorpay()->configured(),
                default => false,
            };
        }

        return $methods;
    }

    public function methodEnabled(string $method): bool
    {
        return (bool) ($this->methods()[$method]['enabled'] ?? false);
    }

    /** @return list<string> */
    public function enabledKeys(): array
    {
        return array_keys(array_filter($this->methods(), fn (array $method) => $method['enabled']));
    }

    public function sandbox(): bool
    {
        return (bool) config('payments.sandbox', true);
    }

    /**
     * Start a payment. Returns a hosted redirect or Razorpay checkout data.
     *
     * @return array{redirect?:string, razorpay?:array<string, mixed>}
     */
    public function start(ShopPayment $payment): array
    {
        $order = $payment->order;

        if (! $order || $order->isCancelled()) {
            throw new PaymentGatewayException('This order cannot be paid.');
        }

        if ($payment->isPaid()) {
            throw new PaymentGatewayException('This payment is already complete.');
        }

        if ($payment->provider === 'phonepe') {
            if (! $this->phonePe()->configured()) {
                throw new PaymentGatewayException('PhonePe is not configured yet.');
            }

            if (! $payment->provider_order_id) {
                $payment->update(['provider_order_id' => $this->merchantOrderId($payment)]);
            }

            $data = $this->phonePe()->createOrder($payment->refresh(), $order);

            $payment->update([
                'payload' => array_merge($payment->payload ?? [], [
                    'initiated_at' => now()->toIso8601String(),
                    'gateway_order_id' => $data['orderId'] ?? null,
                ]),
            ]);

            return ['redirect' => (string) $data['redirectUrl']];
        }

        if ($payment->provider === 'gpay') {
            if (! $this->razorpay()->configured()) {
                throw new PaymentGatewayException('The UPI gateway is not configured yet.');
            }

            $data = $this->razorpay()->createOrder($payment, $order);

            $payment->update([
                'provider_order_id' => $data['id'],
                'payload' => array_merge($payment->payload ?? [], [
                    'initiated_at' => now()->toIso8601String(),
                ]),
            ]);

            return ['razorpay' => $this->checkoutData($payment->refresh())];
        }

        throw new PaymentGatewayException('This payment method has no online gateway.');
    }

    /** Checkout data for an attempt that already has a Razorpay order. */
    public function checkoutData(ShopPayment $payment): array
    {
        return [
            'id' => (string) $payment->provider_order_id,
            'key' => (string) config('payments.razorpay.key_id'),
            'amount' => (int) round(((float) $payment->amount) * 100),
            'checkout_url' => (string) config('payments.razorpay.checkout_url'),
            'payment' => $payment,
        ];
    }

    /** Reload Razorpay checkout for a pending attempt. */
    public function resume(ShopPayment $payment): array
    {
        if (! $payment->provider_order_id) {
            throw new PaymentGatewayException('There is no payment attempt to resume.');
        }

        return $this->checkoutData($payment);
    }

    /** Ask PhonePe for the real status, then apply it safely. */
    public function syncPhonePe(ShopPayment $payment): bool
    {
        if (! $payment->provider_order_id) {
            throw new PaymentGatewayException('This payment has no PhonePe order.');
        }

        $data = $this->phonePe()->status($payment->provider_order_id);
        $details = collect(is_array($data['paymentDetails'] ?? null) ? $data['paymentDetails'] : []);
        $completed = $details->first(fn ($detail) => strtoupper((string) ($detail['state'] ?? '')) === 'COMPLETED');
        $last = $details->last();

        $transactionId = $completed['transactionId'] ?? $last['transactionId'] ?? null;
        $state = strtoupper((string) ($data['state'] ?? 'PENDING'));
        $reason = $data['errorContext']['description']
            ?? $data['errorCode']
            ?? ($last['errorCode'] ?? null);

        $expected = (int) round(((float) $payment->amount) * 100);
        $amount = isset($data['amount']) ? (int) $data['amount'] : null;

        if ($amount !== null && $amount !== $expected) {
            return $this->apply($payment, 'failed', $transactionId, 'The paid amount did not match the order.', $data);
        }

        if ($state === 'COMPLETED' && $amount === null) {
            return $this->apply($payment, 'failed', $transactionId, 'The gateway did not return a verifiable amount.', $data);
        }

        $status = match ($state) {
            'COMPLETED' => 'paid',
            'FAILED', 'EXPIRED' => 'failed',
            default => 'pending',
        };

        return $this->apply($payment, $status, $transactionId, $reason, $data);
    }

    /** Ask Razorpay for the real payment, then apply it safely. */
    public function syncRazorpay(ShopPayment $payment, string $providerPaymentId): bool
    {
        if ($providerPaymentId === '') {
            throw new PaymentGatewayException('The gateway did not return a payment ID.');
        }

        $data = $this->razorpay()->fetchPayment($providerPaymentId);
        $orderId = (string) ($data['order_id'] ?? '');

        if ($payment->provider_order_id !== $orderId) {
            Log::warning('Razorpay payment does not belong to this order.', [
                'payment' => $payment->id,
                'returned_order' => $orderId,
            ]);
            throw new PaymentGatewayException('The payment did not match this order.');
        }

        $expected = (int) round(((float) $payment->amount) * 100);
        $amount = isset($data['amount']) ? (int) $data['amount'] : null;

        if ($amount !== $expected) {
            return $this->apply($payment, 'failed', $providerPaymentId, 'The paid amount did not match the order.', $data);
        }

        $status = match ((string) ($data['status'] ?? '')) {
            'captured' => 'paid',
            'failed' => 'failed',
            default => 'pending',
        };

        return $this->apply(
            $payment,
            $status,
            $providerPaymentId,
            $data['error_description'] ?? null,
            $data
        );
    }

    /** Verify the Razorpay Checkout signature, then fetch the payment. */
    public function confirmRazorpayCallback(ShopPayment $payment, array $data): ShopPayment
    {
        $orderId = (string) ($data['razorpay_order_id'] ?? '');
        $paymentId = (string) ($data['razorpay_payment_id'] ?? '');
        $signature = (string) ($data['razorpay_signature'] ?? '');

        if (! $this->razorpay()->callbackValid($orderId, $paymentId, $signature)) {
            throw new PaymentGatewayException('The payment signature is not valid.');
        }

        if ($payment->provider_order_id !== $orderId) {
            throw new PaymentGatewayException('The payment did not match this order.');
        }

        $this->syncRazorpay($payment, $paymentId);

        return $payment->refresh();
    }

    public function handlePhonePeWebhook(array $payload): void
    {
        $merchantOrderId = (string) ($payload['payload']['merchantOrderId'] ?? '');
        $payment = ShopPayment::query()
            ->where('provider', 'phonepe')
            ->where('provider_order_id', $merchantOrderId)
            ->first();

        if (! $payment) {
            Log::warning('PhonePe webhook for an unknown order.', ['merchant_order_id' => $merchantOrderId]);

            return;
        }

        // The webhook only wakes us up. The status API is the source of truth.
        $this->syncPhonePe($payment);
    }

    public function handleRazorpayWebhook(array $payload): void
    {
        $entity = $payload['payload']['payment']['entity'] ?? [];
        $orderId = (string) ($entity['order_id'] ?? '');
        $paymentId = (string) ($entity['id'] ?? '');
        $payment = ShopPayment::query()
            ->where('provider', 'gpay')
            ->where('provider_order_id', $orderId)
            ->first();

        if (! $payment || $paymentId === '') {
            Log::warning('Razorpay webhook for an unknown order.', ['order_id' => $orderId]);

            return;
        }

        $this->syncRazorpay($payment, $paymentId);
    }

    /** Mark a pending attempt failed, for example when the gateway cannot start. */
    public function fail(ShopPayment $payment, string $reason): void
    {
        if ($payment->isPaid()) {
            return;
        }

        $this->apply($payment, 'failed', null, $reason, $payment->payload ?? []);
    }

    /**
     * Idempotent status change. Paid is final. Returns true only for the
     * first successful paid update, so duplicate callbacks send no extra mail.
     */
    public function apply(
        ShopPayment $payment,
        string $status,
        ?string $transactionId,
        ?string $reason,
        array $payload
    ): bool {
        $newlyPaid = false;

        DB::transaction(function () use ($payment, $status, $transactionId, $reason, $payload, &$newlyPaid) {
            $locked = ShopPayment::query()->lockForUpdate()->find($payment->id);

            if (! $locked) {
                return;
            }

            // A verified payment is final. A late failure never downgrades it.
            if ($locked->isPaid() || ! in_array($status, ['paid', 'failed', 'pending'], true)) {
                return;
            }

            if ($status === 'pending') {
                $locked->update(['payload' => $payload]);

                return;
            }

            $order = $locked->order()->lockForUpdate()->first();

            if (! $order) {
                return;
            }

            if ($status === 'failed') {
                $locked->update([
                    'status' => 'failed',
                    'transaction_id' => $transactionId ?: $locked->transaction_id,
                    'verified_at' => now(),
                    'failure_reason' => Str::limit((string) $reason, 250),
                    'payload' => $payload,
                ]);

                $order->update(['payment_status' => 'failed']);

                $order->history()->create([
                    'status' => $order->status,
                    'note' => 'Online payment failed.'.($reason ? ' '.Str::limit((string) $reason, 180) : ''),
                ]);

                return;
            }

            $locked->update([
                'status' => 'paid',
                'transaction_id' => $transactionId ?: $locked->transaction_id,
                'verified_at' => now(),
                'failure_reason' => null,
                'payload' => $payload,
            ]);

            $order->update(['payment_status' => 'paid']);

            $order->history()->create([
                'status' => $order->status,
                'note' => 'Online payment verified by the gateway. Transaction '.($transactionId ?: 'not provided').'.',
            ]);

            $newlyPaid = true;
        });

        $payment->refresh();

        if ($newlyPaid) {
            $this->notifyPaid($payment);
        }

        return $newlyPaid;
    }

    protected function notifyPaid(ShopPayment $payment): void
    {
        $order = $payment->order()->with('items')->first();

        if (! $order) {
            return;
        }

        app(OrderNotifier::class)->send($order, 'confirmed');

        app(EmailService::class)->send(
            'payment-confirmation',
            $order->email,
            'Kings Enterprises: payment received for order '.$order->reference,
            ['order' => $order, 'payment' => $payment],
            'payment:'.$payment->id.':paid',
            [
                'shop_order_id' => $order->id,
                'user_id' => $order->user_id,
            ]
        );
    }

    protected function merchantOrderId(ShopPayment $payment): string
    {
        return 'KE'.$payment->id.'P'.now()->format('ymdHis').Str::upper(Str::random(6));
    }
}
