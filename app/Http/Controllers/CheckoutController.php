<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use App\Models\ShopOrder;
use App\Models\ShopOrderItem;
use App\Models\ShopPayment;
use App\Services\Cart;
use App\Services\OrderNotifier;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, Cart $cart, PaymentService $payments): View|RedirectResponse
    {
        $lines = $cart->lines();

        if ($lines === []) {
            return redirect()->route('cart.index')
                ->with('cart_error', 'Your cart is empty. Add a product before checkout.');
        }

        $subtotal = $cart->subtotal();
        $deliveryFee = (float) config('shop.delivery_fee', 0);

        return view('pages.checkout.index', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'total' => round($subtotal + $deliveryFee, 2),
            'user' => $request->user(),
            'savedAddresses' => $request->user()?->addresses()
                ->orderByDesc('is_default')->orderByDesc('id')->get() ?? collect(),
            'paymentMethods' => $payments->methods(),
            'sandbox' => $payments->sandbox(),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderNotifier $notifier, PaymentService $payments): RedirectResponse
    {
        $lines = $cart->lines();

        if ($lines === []) {
            return redirect()->route('cart.index')->with('cart_error', 'Your cart is empty.');
        }

        // Accept +91, spaces and dashes, then keep the ten-digit local number.
        $request->merge([
            'phone' => $this->localPhone((string) $request->input('phone')),
            'pincode' => preg_replace('/\s+/', '', (string) $request->input('pincode')),
        ]);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'house_number' => ['required', 'string', 'min:1', 'max:100'],
            'street_area' => ['required', 'string', 'min:3', 'max:150'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'state' => ['required', 'string', 'min:2', 'max:100'],
            'pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'save_address' => ['nullable', 'boolean'],
            'address_label' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['required', Rule::in($payments->enabledKeys())],
        ], [
            'phone.regex' => 'Enter a valid Indian mobile number, for example 9975165154.',
            'pincode.regex' => 'Enter a valid six-digit PIN code, for example 411048.',
            'payment_method.in' => 'That payment method is not available. Choose Cash on Delivery.',
            'house_number.required' => 'Enter the house or building number.',
            'street_area.required' => 'Enter the street and area.',
        ]);

        $data['address_line'] = trim($data['house_number'].', '.$data['street_area']);

        $subtotal = $cart->subtotal();
        $deliveryFee = (float) config('shop.delivery_fee', 0);
        $total = round($subtotal + $deliveryFee, 2);

        $order = DB::transaction(function () use ($data, $lines, $subtotal, $deliveryFee, $total, $request) {
            $order = ShopOrder::create([
                'reference' => ShopOrder::generateReference(),
                'user_id' => $request->user()?->id,
                'customer_name' => $data['customer_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address_line' => $data['address_line'],
                'house_number' => $data['house_number'],
                'street_area' => $data['street_area'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'instructions' => $data['instructions'] ?? null,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'status' => 'placed',
                'placed_at' => now(),
            ]);

            foreach ($lines as $line) {
                ShopOrderItem::create([
                    'shop_order_id' => $order->id,
                    'company_product_id' => $line['product']->id,
                    'company' => $line['product']->company,
                    'name' => $line['product']->name,
                    'size' => $line['size'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['qty'],
                    'line_total' => $line['line_total'],
                ]);
            }

            $order->history()->create([
                'status' => 'placed',
                'note' => 'Order placed by the customer.',
            ]);

            ShopPayment::create([
                'shop_order_id' => $order->id,
                'provider' => $data['payment_method'],
                'amount' => $total,
                'status' => 'pending',
            ]);

            return $order;
        });

        $reference = $order->reference;
        $references = session('shop_order_refs', []);
        $references[] = $reference;
        session(['shop_order_refs' => array_values(array_unique($references))]);

        $cart->clear();
        $this->saveCustomerAddress($request, $data);
        $payment = $order->payments()->latest('id')->firstOrFail();

        // Online orders wait for a gateway-verified payment before the
        // customer gets the confirmation mail. COD is confirmed at once.
        if ($data['payment_method'] !== 'cod') {
            return redirect()->route('payments.pay', $payment);
        }

        $notifier->send($order, 'confirmed');

        return redirect()
            ->route('shop-orders.confirmation', $order)
            ->with('shop_status', 'Your order has been placed and sent to our team.');
    }

    /** Save the checked-out address to the signed-in customer's address book. */
    protected function saveCustomerAddress(Request $request, array $data): void
    {
        $user = $request->user();

        if (! $user || ! $request->boolean('save_address')) {
            return;
        }

        $exists = $user->addresses()
            ->where('house_number', $data['house_number'])
            ->where('street_area', $data['street_area'])
            ->where('city', $data['city'])
            ->where('pincode', $data['pincode'])
            ->exists();

        if ($exists) {
            return;
        }

        $user->addresses()->create([
            'label' => ($data['address_label'] ?? '') !== '' ? $data['address_label'] : 'Home',
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'house_number' => $data['house_number'],
            'street_area' => $data['street_area'],
            'city' => $data['city'],
            'state' => $data['state'],
            'pincode' => $data['pincode'],
            'instructions' => $data['instructions'] ?? null,
            'is_default' => $user->addresses()->count() === 0,
        ]);
    }

    /** Keep the last ten digits of an Indian number. */
    protected function localPhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }
}
