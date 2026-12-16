<?php

namespace App\Http\Controllers;

use App\Models\CompanyProduct;
use App\Models\Feedback;
use App\Models\GalleryItem;
use App\Models\Service;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $services = Service::active()->get();
        $serviceLines = config('kings.service_lines');
        $gallery = GalleryItem::published()->orderBy('sort_order')->latest('id')->limit(6)->get();

        $feedback = Feedback::approved()
            ->where('is_verified', true)
            ->latest('published_at')
            ->limit(3)
            ->get();

        $fuelCompanies = CompanyProduct::companiesWithCounts();

        return view('pages.home', compact('services', 'serviceLines', 'gallery', 'feedback', 'fuelCompanies'));
    }
}
