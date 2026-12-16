<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $serviceLines = config('kings.service_lines');
        $additionalServices = Service::active()
            ->whereIn('slug', ['corporate-uniforms', 'custom-suits'])
            ->get();

        return view('pages.services.index', compact('serviceLines', 'additionalServices'));
    }

    public function show(string $service): View
    {
        $serviceLine = collect(config('kings.service_lines'))->firstWhere('slug', $service);

        if ($serviceLine) {
            $related = collect(config('kings.service_lines'))
                ->where('slug', '!=', $service)
                ->values();

            return view('pages.services.tailoring', compact('serviceLine', 'related'));
        }

        $service = Service::where('slug', $service)->where('is_active', true)->firstOrFail();

        $related = Service::active()
            ->whereKeyNot($service->getKey())
            ->limit(3)
            ->get();

        return view('pages.services.show', compact('service', 'related'));
    }
}
