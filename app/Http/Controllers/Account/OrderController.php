<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShopOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $orders = Order::where('user_id', $user->id)->latest()->paginate(10, ['*'], 'page');

        // Tailoring orders plus online shop orders. Matching by email needs a
        // verified address, the same rule as the shop order pages.
        $shopOrders = ShopOrder::query()
            ->withCount('items')
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id);

                if ($user->hasVerifiedEmail()) {
                    $query->orWhere('email', $user->email);
                }
            })
            ->latest('id')
            ->limit(10)
            ->get();

        return view('account.orders.index', compact('orders', 'shopOrders'));
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 404);

        $order->load(['items', 'measurements', 'quotations', 'invoices']);

        return view('account.orders.show', compact('order'));
    }
}
