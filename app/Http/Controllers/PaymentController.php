<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use App\Models\ShopPayment;
use App\Services\Payments\PaymentGatewayException;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function pay(Request $request, ShopPayment $payment, PaymentService $payments): RedirectResponse|View
    {
        $this->authorizePayment($request, $payment);
        $order = $payment->order;

        if ($payment->isPaid()) {
            return redirect()->route('payments.receipt', $payment);
        }

        if ($payment->isCod()) {
            return redirect()->route('shop-orders.confirmation', $order);
        }

        if ($order->isCancelled()) {
            return redirect()->route('payments.result', $payment)
                ->with('payment_error', 'This order was cancelled. No payment is needed.');
        }

        if (! $payments->methodEnabled($payment->provider)) {
            return redirect()->route('payments.result', $payment)
                ->with('payment_error', 'This payment method is not available right now.');
        }

        try {
            // PhonePe: if an attempt already exists, check it. Never start a
            // second checkout from a page refresh.
            if ($payment->provider === 'phonepe' && $payment->provider_order_id) {
                $payments->syncPhonePe($payment);

                return redirect()->route('payments.result', $payment->refresh());
            }

            if ($payment->provider === 'gpay' && $payment->provider_order_id) {
                return view('pages.payments.razorpay', [
                    'order' => $order,
                    'payment' => $payment,
                    'checkout' => $payments->resume($payment),
                ]);
            }

            $start = $payments->start($payment);

            if (isset($start['redirect'])) {
                return redirect()->away($start['redirect']);
            }

            return view('pages.payments.razorpay', [
                'order' => $order,
                'payment' => $payment->refresh(),
                'checkout' => $start['razorpay'],
            ]);
        } catch (PaymentGatewayException $error) {
            Log::warning('Payment could not start.', ['payment' => $payment->id, 'message' => $error->getMessage()]);
            $payments->fail($payment, $error->getMessage());

            return redirect()->route('payments.result', $payment->refresh())
                ->with('payment_error', $error->getMessage());
        }
    }

    public function retry(Request $request, ShopOrder $shopOrder, PaymentService $payments): RedirectResponse
    {
        $this->authorizeOrder($request, $shopOrder);

        if (! $shopOrder->canRetryPayment()) {
            return redirect()->route('shop-orders.show', $shopOrder)
                ->with('shop_status', 'This order does not need another online payment.');
        }

        // Close an old pending attempt before a fresh one starts.
        $shopOrder->payments()
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'failure_reason' => 'Replaced by a new payment attempt.',
                'verified_at' => now(),
            ]);

        $payment = $shopOrder->payments()->create([
            'provider' => $shopOrder->payment_method,
            'amount' => $shopOrder->total,
            'status' => 'pending',
        ]);

        $shopOrder->update(['payment_status' => 'pending']);

        return redirect()->route('payments.pay', $payment);
    }

    /** PhonePe sends the customer back here. The query string is not trusted. */
    public function phonePeReturn(Request $request, ShopPayment $payment, PaymentService $payments): RedirectResponse
    {
        $this->authorizePayment($request, $payment);

        if ($payment->provider !== 'phonepe') {
            abort(404);
        }

        try {
            $payments->syncPhonePe($payment);
        } catch (PaymentGatewayException $error) {
            Log::warning('PhonePe return status check failed.', ['payment' => $payment->id]);
            session()->flash('payment_error', 'We could not confirm the payment yet. Check the order again in a moment.');
        }

        return redirect()->route('payments.result', $payment->refresh());
    }

    /** Razorpay Checkout posts the signed payment result here. */
    public function razorpayCallback(Request $request, ShopPayment $payment, PaymentService $payments): RedirectResponse
    {
        $this->authorizePayment($request, $payment);

        if ($payment->provider !== 'gpay') {
            abort(404);
        }

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        try {
            $payments->confirmRazorpayCallback($payment, $data);
        } catch (PaymentGatewayException $error) {
            Log::warning('Razorpay callback rejected.', [
                'payment' => $payment->id,
                'message' => $error->getMessage(),
            ]);
            session()->flash('payment_error', 'The payment could not be verified. If money left your account, contact us with the order number.');
        }

        return redirect()->route('payments.result', $payment->refresh());
    }

    public function result(Request $request, ShopPayment $payment): View
    {
        $this->authorizePayment($request, $payment);

        return view('pages.payments.result', [
            'payment' => $payment,
            'order' => $payment->order()->with('items')->firstOrFail(),
        ]);
    }

    public function receipt(Request $request, ShopPayment $payment): View
    {
        $this->authorizePayment($request, $payment);
        abort_unless($payment->isPaid(), 404);

        return view('pages.payments.receipt', [
            'payment' => $payment,
            'order' => $payment->order()->with('items')->firstOrFail(),
        ]);
    }

    protected function authorizePayment(Request $request, ShopPayment $payment): void
    {
        $order = $payment->order;

        abort_unless($order instanceof ShopOrder, 404);

        $this->authorizeOrder($request, $order);
    }

    protected function authorizeOrder(Request $request, ShopOrder $order): void
    {
        abort_unless(
            $order->isVisibleTo($request->user(), session('shop_order_refs', [])),
            404
        );
    }
}
