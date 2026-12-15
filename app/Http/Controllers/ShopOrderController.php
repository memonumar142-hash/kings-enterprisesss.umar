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

        return view('pages.orders.confirmation', [
            'order' => $shopOrder->load(['items', 'payments', 'history']),
            'timeline' => $shopOrder->timelineEntries(),
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        // Matching by email is allowed only after the customer has verified that
        // email. Otherwise anyone could register an address and read its orders.
        $orders = ShopOrder::query()
            ->withCount('items')
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id);

                if ($user->hasVerifiedEmail()) {
                    $query->orWhere('email', $user->email);
                }
            })
            ->latest('id')
            ->paginate(10);

        return view('pages.orders.index', [
            'orders' => $orders,
            'verified' => $user->hasVerifiedEmail(),
        ]);
    }

    public function show(Request $request, ShopOrder $shopOrder): View
    {
        $this->authorizeView($request, $shopOrder);

        return view('pages.orders.show', [
            'order' => $shopOrder->load(['items', 'history', 'payments']),
            'timeline' => $shopOrder->timelineEntries(),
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
