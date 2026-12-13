<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::active()->get();

        return view('pages.services.index', compact('services'));
    }

    public function show(string $service): View
    {
        $service = Service::where('slug', $service)->where('is_active', true)->firstOrFail();

        $related = Service::active()
            ->whereKeyNot($service->getKey())
            ->limit(3)
            ->get();

        return view('pages.services.show', compact('service', 'related'));
    }
}
