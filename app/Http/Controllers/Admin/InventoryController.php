<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanyProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $companies = config('fuel_companies.companies');
        $company = (string) $request->query('company', '');
        $collection = (string) $request->query('collection', '');
        $stock = (string) $request->query('stock', '');
        $term = trim((string) $request->query('q', ''));

        abort_unless($company === '' || array_key_exists($company, $companies), 404);
        abort_unless($collection === '' || array_key_exists($collection, config('fuel_companies.product_collections', [])), 404);
        abort_unless($stock === '' || in_array($stock, ['low', 'out', 'untracked', 'available'], true), 404);

        $products = CompanyProduct::query()
            ->with('images')
            ->when($company !== '', fn ($query) => $query->forCompany($company))
            ->when($collection !== '', fn ($query) => $query->where('collection', $collection))
            ->when($stock === 'low', fn ($query) => $query->lowStock())
            ->when($stock === 'out', fn ($query) => $query->outOfStock())
            ->when($stock === 'untracked', fn ($query) => $query->whereNull('stock_quantity'))
            ->when($stock === 'available', fn ($query) => $query->available())
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('fabric', 'like', $like));
            })
            ->orderByRaw('CASE WHEN stock_quantity IS NOT NULL AND stock_quantity <= low_stock_threshold THEN 0 ELSE 1 END')
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        $counts = CompanyProduct::query()
            ->selectRaw('company, count(*) as total')
            ->groupBy('company')
            ->pluck('total', 'company');

        $totals = [
            'products' => CompanyProduct::count(),
            'low' => CompanyProduct::lowStock()->count(),
            'out' => CompanyProduct::outOfStock()->count(),
            'unavailable' => CompanyProduct::where('is_available', false)->count(),
            'published' => CompanyProduct::where('is_active', true)->count(),
        ];

        return view('admin.inventory.index', compact(
            'products', 'companies', 'company', 'collection', 'stock', 'term', 'counts', 'totals'
        ));
    }

    public function updateStock(Request $request, CompanyProduct $companyProduct): RedirectResponse
    {
        $data = $request->validate([
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $companyProduct->update([
            'stock_quantity' => $request->filled('stock_quantity') ? (int) $data['stock_quantity'] : null,
            'low_stock_threshold' => $request->filled('low_stock_threshold') ? (int) $data['low_stock_threshold'] : 5,
            'is_available' => $request->boolean('is_available'),
        ]);

        AuditLog::record(
            'company_product.stock_updated',
            $companyProduct,
            'Stock for "'.$companyProduct->name.'" set to '.$companyProduct->stockLabel().'.'
        );

        return back()->with('status', 'Stock updated for '.$companyProduct->name.'.');
    }
}
