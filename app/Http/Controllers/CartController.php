<?php

namespace App\Http\Controllers;

use App\Models\CompanyProduct;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Cart $cart): View
    {
        return view('pages.cart.index', [
            'lines' => $cart->lines(),
            'subtotal' => $cart->subtotal(),
            'deliveryFee' => (float) config('shop.delivery_fee', 0),
        ]);
    }

    public function add(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'size' => ['nullable', 'string', 'max:10'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $product = CompanyProduct::query()->active()->find($data['product_id']);

        if (! $product) {
            return back()->with('cart_error', 'That product is no longer available.');
        }

        if (! $product->hasPrice()) {
            return back()->with('cart_error', 'This product is enquiry-only. Send a quotation request instead.');
        }

        if (! $product->is_available) {
            return back()->with('cart_error', 'This product is not available for online orders. Send an enquiry instead.');
        }

        if (! $product->inStock()) {
            return back()->with('cart_error', 'This product is out of stock. Send an enquiry and our team will help.');
        }

        $size = $data['size'] ?? null;

        if (! empty($product->sizes) && ! in_array($size, $product->sizes, true)) {
            return back()->with('cart_error', 'Choose one of the available sizes.');
        }

        $quantity = (int) ($data['quantity'] ?? 1);
        $max = $cart->maxQuantity($product);

        if ($quantity > $max) {
            return back()->with('cart_error', 'Only '.$max.' '.($max === 1 ? 'piece is' : 'pieces are').' available for '.$product->name.'.');
        }

        $cart->add($product, $size, $quantity);

        return redirect()
            ->route('cart.index')
            ->with('cart_status', $product->name.' was added to your cart.');
    }

    public function update(Request $request, string $key, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'quantity.min' => 'Choose at least one piece. Use Remove to delete the item.',
        ]);

        $cart->update($key, (int) $data['quantity']);

        return redirect()->route('cart.index')->with('cart_status', 'Cart updated.');
    }

    public function remove(string $key, Cart $cart): RedirectResponse
    {
        $cart->remove($key);

        return redirect()->route('cart.index')->with('cart_status', 'Item removed from the cart.');
    }

    public function clear(Cart $cart): RedirectResponse
    {
        $cart->clear();

        return redirect()->route('cart.index')->with('cart_status', 'Cart cleared.');
    }
}
