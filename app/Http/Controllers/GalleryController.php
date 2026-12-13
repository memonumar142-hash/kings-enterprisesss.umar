<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = config('kings.gallery_categories');
        $activeCategory = $request->query('category');

        if (! in_array($activeCategory, $categories, true)) {
            $activeCategory = null;
        }

        $items = GalleryItem::published()
            ->when($activeCategory, fn ($query) => $query->where('category', $activeCategory))
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        $counts = GalleryItem::published()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('pages.gallery', compact('items', 'categories', 'activeCategory', 'counts'));
    }
}
