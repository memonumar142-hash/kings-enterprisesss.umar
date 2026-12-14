<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ShopOrder;
use App\Services\OrderNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShopOrderController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $paymentStatus = (string) $request->query('payment_status', '');
        $method = (string) $request->query('payment_method', '');
        $company = (string) $request->query('company', '');

        $orders = ShopOrder::query()
            ->withCount('items')
            ->search($term)
            ->when(array_key_exists($status, config('shop.statuses')), fn ($query) => $query->where('status', $status))
            ->when(array_key_exists($paymentStatus, config('shop.payment_statuses')), fn ($query) => $query->where('payment_status', $paymentStatus))
            ->when($method !== '' && array_key_exists($method, config('shop.payment_methods')), fn ($query) => $query->where('payment_method', $method))
            ->when(array_key_exists($company, config('fuel_companies.companies')), function ($query) use ($company) {
                $query->whereHas('items', fn ($items) => $items->where('company', $company));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = ShopOrder::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.shop-orders.index', [
            'orders' => $orders,
            'term' => $term,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'method' => $method,
            'company' => $company,
            'counts' => $counts,
        ]);
    }

    public function show(ShopOrder $shopOrder): View
    {
        return view('admin.shop-orders.show', [
            'order' => $shopOrder->load(['items', 'history.admin', 'payments']),
        ]);
    }

    public function updateStatus(Request $request, ShopOrder $shopOrder, OrderNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(ShopOrder::statusKeys())],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($shopOrder->status === $data['status']) {
            return back()->with('status', 'No change: the order is already marked '.$shopOrder->statusLabel().'. No email was sent.');
        }

        DB::transaction(function () use ($shopOrder, $data) {
            $shopOrder->update(['status' => $data['status']]);

            $shopOrder->history()->create([
                'status' => $data['status'],
                'note' => $data['note'] ?? null,
                'admin_id' => auth()->id(),
            ]);
        });

        AuditLog::record('shop_order.status', $shopOrder, 'Order '.$shopOrder->reference.' moved to '.$shopOrder->statusLabel().'.');

        $sent = $notifier->send($shopOrder, $data['status']);

        $message = 'Order status changed to '.$shopOrder->statusLabel().'.';

        if ($sent) {
            $message .= ' The customer email was handed to the mail service.';
        } elseif (in_array($data['status'], OrderNotifier::EMAIL_STATUSES, true)) {
            $message .= ' The customer email could not be sent. Check the mail settings.';
        }

        return back()->with('status', $message);
    }

    public function updatePayment(Request $request, ShopOrder $shopOrder): RedirectResponse
    {
        $data = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(config('shop.payment_statuses')))],
        ]);

        if ($shopOrder->payment_status === $data['payment_status']) {
            return back()->with('status', 'No change: the payment status is already '.$shopOrder->paymentStatusLabel().'.');
        }

        $shopOrder->update(['payment_status' => $data['payment_status']]);

        $payment = $shopOrder->payments()->latest('id')->first();

        if ($payment) {
            $payment->update(['status' => $data['payment_status']]);
        } else {
            $shopOrder->payments()->create([
                'provider' => $shopOrder->payment_method,
                'amount' => $shopOrder->total,
                'status' => $data['payment_status'],
            ]);
        }

        $shopOrder->history()->create([
            'status' => $shopOrder->status,
            'note' => 'Payment marked as '.$shopOrder->paymentStatusLabel().' by the administrator.',
            'admin_id' => auth()->id(),
        ]);

        AuditLog::record('shop_order.payment', $shopOrder, 'Payment for order '.$shopOrder->reference.' marked '.$shopOrder->paymentStatusLabel().'.');

        return back()->with('status', 'Payment status updated to '.$shopOrder->paymentStatusLabel().'.');
    }

    public function updateShipping(Request $request, ShopOrder $shopOrder): RedirectResponse
    {
        $data = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:80'],
            'courier_name' => ['nullable', 'string', 'max:80'],
        ]);

        $shopOrder->update([
            'tracking_number' => $data['tracking_number'] ?? null,
            'courier_name' => $data['courier_name'] ?? null,
        ]);

        return back()->with('status', 'Shipping details saved.');
    }

    public function updateNotes(Request $request, ShopOrder $shopOrder): RedirectResponse
    {
        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $shopOrder->update(['admin_notes' => $data['admin_notes'] ?? null]);

        return back()->with('status', 'Internal note saved.');
    }
}
