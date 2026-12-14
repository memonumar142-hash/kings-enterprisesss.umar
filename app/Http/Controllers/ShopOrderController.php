<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopOrderController extends Controller
{
    public function confirmation(Request $request, ShopOrder $shopOrder): View
    {
        $this->authorizeView($request, $shopOrder);

        return view('pages.orders.confirmation', ['order' => $shopOrder->load('items')]);
    }

    public function index(Request $request): View
    {
        $orders = ShopOrder::query()
            ->withCount('items')
            ->where(function ($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                    ->orWhere('email', $request->user()->email);
            })
            ->latest('id')
            ->paginate(10);

        return view('pages.orders.index', compact('orders'));
    }

    public function show(Request $request, ShopOrder $shopOrder): View
    {
        $this->authorizeView($request, $shopOrder);

        return view('pages.orders.show', [
            'order' => $shopOrder->load(['items', 'history', 'payments']),
        ]);
    }

    /** Only the owner, the visitor who placed it, or an admin may open it. */
    protected function authorizeView(Request $request, ShopOrder $order): void
    {
        abort_unless(
            $order->isVisibleTo($request->user(), session('shop_order_refs', [])),
            404
        );
    }
}
