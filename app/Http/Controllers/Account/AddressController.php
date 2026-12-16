<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return view('account.addresses.index', ['addresses' => $addresses]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);

        DB::transaction(function () use ($user, $data) {
            $makeDefault = (bool) ($data['is_default'] ?? false) || $user->addresses()->count() === 0;

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create([
                'label' => ($data['label'] ?? '') !== '' ? $data['label'] : 'Home',
                'customer_name' => $data['customer_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'house_number' => $data['house_number'],
                'street_area' => $data['street_area'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'instructions' => $data['instructions'] ?? null,
                'is_default' => (bool) $makeDefault,
            ]);
        });

        return back()->with('status', 'Delivery address saved.');
    }

    public function update(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorizeOwner($request, $address);
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $address, $data) {
            $makeDefault = (bool) ($data['is_default'] ?? false);

            if ($makeDefault) {
                $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update([
                'label' => ($data['label'] ?? '') !== '' ? $data['label'] : $address->label,
                'customer_name' => $data['customer_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'house_number' => $data['house_number'],
                'street_area' => $data['street_area'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'instructions' => $data['instructions'] ?? null,
                'is_default' => $makeDefault ? true : $address->is_default,
            ]);
        });

        return back()->with('status', 'Delivery address updated.');
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorizeOwner($request, $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = $request->user()->addresses()->latest('id')->first();

                if ($next) {
                    $next->update(['is_default' => true]);
                }
            }
        });

        return back()->with('status', 'Delivery address removed.');
    }

    public function setDefault(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorizeOwner($request, $address);

        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('status', 'Default delivery address updated.');
    }

    protected function authorizeOwner(Request $request, CustomerAddress $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 404);
    }

    /** @return array<string, mixed> */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'house_number' => ['required', 'string', 'min:1', 'max:100'],
            'street_area' => ['required', 'string', 'min:3', 'max:150'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'state' => ['required', 'string', 'min:2', 'max:100'],
            'pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'pincode.regex' => 'Enter a valid six-digit PIN code, for example 411048.',
        ]);
    }
}
