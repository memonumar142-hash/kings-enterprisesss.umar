<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackOrderController extends Controller
{
    public function index(): View
    {
        return view('pages.track.index');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'reference.required' => 'Enter the order number from your confirmation.',
            'phone.required' => 'Enter the mobile number used for the order.',
        ]);

        $order = ShopOrder::query()
            ->where('reference', strtoupper(trim($data['reference'])))
            ->first();

        // Both parts must match. An order number alone is not enough.
        if (! $order || $this->localPhone($order->phone) !== $this->localPhone($data['phone'])) {
            return back()
                ->withInput()
                ->withErrors(['reference' => 'We could not find an order with that number and mobile number.']);
        }

        $tracked = session('tracked_orders', []);
        $tracked[] = $order->reference;
        session(['tracked_orders' => array_values(array_unique($tracked))]);

        return redirect()->route('track.show', $order);
    }

    public function show(Request $request, ShopOrder $shopOrder): View
    {
        $tracked = session('tracked_orders', []);
        $isOwner = $request->user()
            && ($request->user()->is_admin
                || $shopOrder->user_id === $request->user()->id
                || $shopOrder->email === $request->user()->email);

        abort_unless($isOwner || in_array($shopOrder->reference, $tracked, true), 404);

        return view('pages.track.show', [
            'order' => $shopOrder->load('items'),
        ]);
    }

    protected function localPhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }

        return $digits;
    }
}
