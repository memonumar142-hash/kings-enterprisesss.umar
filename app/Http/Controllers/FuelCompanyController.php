<?php

namespace App\Http\Controllers;

use App\Models\CompanyProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FuelCompanyController extends Controller
{
    public function index(): View
    {
        $entries = $this->displayEntries();

        return view('pages.fuel.index', compact('entries'));
    }

    /**
     * One winter page that collects the winter range of every company.
     * The products stay grouped by company, so ranges never mix.
     */
    public function winter(): View
    {
        $companies = $this->companiesWithCounts();

        $products = CompanyProduct::query()
            ->winter()
            ->active()
            ->ordered()
            ->get()
            ->groupBy('company');

        return view('pages.fuel.winter', compact('companies', 'products'));
    }

    public function show(Request $request, string $company): View|RedirectResponse
    {
        $details = $this->resolveCompany($company);

        abort_if($details === null, 404);

        // The old "iocl" address opens the IndianOil collection.
        if ($details['slug'] !== $company) {
            return redirect()->route('fuel.show', $details['slug'], 301);
        }

        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');

        $products = CompanyProduct::query()
            ->forCompany($details['slug'])
            ->active()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when(array_key_exists($category, config('fuel_companies.product_categories')), function ($query) use ($category) {
                $query->where('category', $category);
            })
            ->ordered()
            ->get();

        $categoryCounts = CompanyProduct::query()
            ->forCompany($details['slug'])
            ->active()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        // Regular products fill the main catalogue. Winter products have their
        // own section on the same page.
        $regularProducts = $products->where('collection', 'regular')->values();
        $winterProducts = $products->where('collection', 'winter')->values();

        return view('pages.fuel.show', [
            'company' => $details,
            'companies' => $this->companiesWithCounts(),
            'products' => $regularProducts,
            'regularProducts' => $regularProducts,
            'winterProducts' => $winterProducts,
            'categoryCounts' => $categoryCounts,
            'search' => $search,
            'category' => $category,
        ]);
    }

    public function product(string $company, CompanyProduct $product): View
    {
        $details = $this->resolveCompany($company);

        abort_if($details === null, 404);

        if ($details['slug'] !== $company) {
            return redirect()->route('fuel.product', [$details['slug'], $product]);
        }

        abort_unless($product->company === $details['slug'] && $product->is_active, 404);

        $related = CompanyProduct::query()
            ->forCompany($details['slug'])
            ->active()
            ->whereKeyNot($product->getKey())
            ->ordered()
            ->limit(3)
            ->get();

        return view('pages.fuel.product', [
            'company' => $details,
            'product' => $product,
            'related' => $related,
        ]);
    }

    /**
     * All company records with the number of live products in each collection.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function companiesWithCounts(): array
    {
        return CompanyProduct::companiesWithCounts();
    }

    /**
     * Cards for the overview page: HPCL, BPCL, IndianOil and MNGL.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function displayEntries(): array
    {
        $companies = collect($this->companiesWithCounts())->keyBy('slug');

        return collect(config('fuel_companies.display_order'))
            ->map(function (array $entry) use ($companies) {
                $company = $companies->get($entry['company']);

                if (! $company) {
                    return null;
                }

                return $entry + $company + [
                    'label' => $company['name'],
                    'url' => route('fuel.show', $company['slug']),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Find a company record by its own slug or by the old "iocl" alias.
     *
     * @return array<string, mixed>|null
     */
    protected function resolveCompany(string $slug): ?array
    {
        foreach (config('fuel_companies.companies') as $key => $company) {
            if ($key === $slug || in_array($slug, $company['aliases'] ?? [], true)) {
                return ['slug' => $key] + $company;
            }
        }

        return null;
    }
}
