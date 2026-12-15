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

    /** Guest lookup: order number plus the mobile number used on the order. */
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
        if (! $order || ! hash_equals($this->localPhone($order->phone), $this->localPhone($data['phone']))) {
            return back()
                ->withInput()
                ->withErrors(['reference' => 'We could not find an order with that number and mobile number.']);
        }

        $tracked = session('tracked_orders', []);
        $tracked[] = $order->reference;
        session(['tracked_orders' => array_values(array_unique($tracked))]);

        return redirect()->route('track.show', $order);
    }

    /**
     * Access is allowed for an admin, the signed-in owner, a signed-in
     * customer with a verified matching email, the guest who looked the order
     * up in this session, or a valid signed tracking link sent to the order
     * email address.
     */
    public function show(Request $request, ShopOrder $shopOrder): View
    {
        $tracked = session('tracked_orders', []);

        $signedEmailLink = $request->hasValidSignature()
            && hash_equals(
                sha1(strtolower(trim($shopOrder->email))),
                (string) $request->query('email_hash', '')
            );

        abort_unless(
            $signedEmailLink
                || $shopOrder->isVisibleTo($request->user(), $tracked)
                || in_array($shopOrder->reference, $tracked, true),
            404
        );

        return view('pages.track.show', [
            'order' => $shopOrder->load(['items', 'history', 'payments']),
            'timeline' => $shopOrder->timelineEntries(),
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
