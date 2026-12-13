<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FavouriteController extends Controller
{
    public function index(): View
    {
        $services = auth()->user()->favouriteServices()->orderBy('services.sort_order')->get();

        return view('account.favourites', compact('services'));
    }

    public function toggle(Service $service): RedirectResponse
    {
        $user = auth()->user();
        $attached = $user->favouriteServices()->whereKey($service->id)->exists();

        if ($attached) {
            $user->favouriteServices()->detach($service->id);

            return back()->with('status', $service->name.' removed from your favourites.');
        }

        $user->favouriteServices()->attach($service->id);

        return back()->with('status', $service->name.' saved to your favourites.');
    }
}
