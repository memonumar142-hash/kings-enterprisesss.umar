<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $provider = (string) $request->query('provider', '');

        $payments = ShopPayment::query()
            ->with('order')
            ->when(array_key_exists($status, config('shop.payment_statuses')), fn ($query) => $query->where('status', $status))
            ->when(array_key_exists($provider, config('shop.payment_methods')), fn ($query) => $query->where('provider', $provider))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('transaction_id', 'like', $like)
                        ->orWhere('provider_order_id', 'like', $like)
                        ->orWhereHas('order', fn ($order) => $order
                            ->where('reference', 'like', $like)
                            ->orWhere('customer_name', 'like', $like)
                            ->orWhere('phone', 'like', $like));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'paid' => round((float) ShopPayment::where('status', 'paid')->sum('amount'), 2),
            'pending' => round((float) ShopPayment::where('status', 'pending')->sum('amount'), 2),
            'failed' => ShopPayment::where('status', 'failed')->count(),
            'count' => ShopPayment::count(),
        ];

        return view('admin.shop-payments.index', compact('payments', 'totals', 'term', 'status', 'provider'));
    }
}
