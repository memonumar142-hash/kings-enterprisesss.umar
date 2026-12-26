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
        $aliases = ['Tailored Suits' => 'Custom Suits & Ethnic Wear'];
        $activeCategory = $request->query('category');

        if (isset($aliases[$activeCategory])) {
            $activeCategory = $aliases[$activeCategory];
        }

        if (! in_array($activeCategory, $categories, true)) {
            $activeCategory = null;
        }

        $items = GalleryItem::published()
            ->when($activeCategory, function ($query) use ($activeCategory, $aliases) {
                $rawCategories = array_merge(
                    [$activeCategory],
                    array_keys($aliases, $activeCategory)
                );

                $query->whereIn('category', array_values(array_unique($rawCategories)));
            })
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->map(function (GalleryItem $item) use ($aliases) {
                if (isset($aliases[$item->category])) {
                    $item->category = $aliases[$item->category];
                }

                return $item;
            });

        $rawCounts = GalleryItem::published()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $counts = collect($categories)->mapWithKeys(function (string $category) use ($rawCounts, $aliases) {
            $rawCategories = array_merge([$category], array_keys($aliases, $category));

            return [$category => (int) collect($rawCategories)->sum(
                fn (string $name) => (int) ($rawCounts[$name] ?? 0)
            )];
        });

        return view('pages.gallery', compact('items', 'categories', 'activeCategory', 'counts'));
    }
}
