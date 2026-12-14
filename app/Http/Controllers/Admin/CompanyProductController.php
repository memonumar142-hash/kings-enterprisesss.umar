<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanyProduct;
use App\Models\CompanyProductImage;
use App\Services\Supabase\StorageClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyProductController extends Controller
{
    public function index(Request $request): View
    {
        $companies = config('fuel_companies.companies');
        $company = (string) $request->query('company', '');
        $category = (string) $request->query('category', '');
        $term = trim((string) $request->query('q', ''));
        $featured = $request->boolean('featured');

        abort_unless($company === '' || array_key_exists($company, $companies), 404);

        $products = CompanyProduct::query()
            ->with('images')
            ->when($company !== '', fn ($query) => $query->forCompany($company))
            ->when(array_key_exists($category, config('fuel_companies.product_categories')), fn ($query) => $query->where('category', $category))
            ->when($featured, fn ($query) => $query->featured())
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('fabric', 'like', $like));
            })
            ->ordered()
            ->paginate(18)
            ->withQueryString();

        $counts = CompanyProduct::query()
            ->selectRaw('company, count(*) as total')
            ->groupBy('company')
            ->pluck('total', 'company');

        return view('admin.company-products.index', compact(
            'products', 'companies', 'company', 'category', 'term', 'featured', 'counts'
        ));
    }

    public function create(Request $request): View
    {
        $company = (string) $request->query('company', '');
        $companies = config('fuel_companies.companies');

        abort_unless($company === '' || array_key_exists($company, $companies), 404);

        return view('admin.company-products.form', [
            'product' => new CompanyProduct([
                'company' => $company ?: array_key_first($companies),
                'is_active' => true,
                'is_available' => true,
                'low_stock_threshold' => 5,
            ]),
            'companies' => $companies,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $product = CompanyProduct::create($data);

        $this->saveUploads($request, $product);

        AuditLog::record('company_product.created', $product, 'Uniform "'.$product->name.'" added to the '.$this->companyName($product->company).' collection.');

        return redirect()
            ->route('admin.company-products.index', ['company' => $product->company])
            ->with('status', 'Uniform added to the '.$this->companyName($product->company).' collection.');
    }

    public function edit(CompanyProduct $companyProduct): View
    {
        $companyProduct->load('images');

        return view('admin.company-products.form', [
            'product' => $companyProduct,
            'companies' => config('fuel_companies.companies'),
        ]);
    }

    public function update(Request $request, CompanyProduct $companyProduct): RedirectResponse
    {
        $data = $this->validated($request);

        $companyProduct->update($data);
        $this->saveUploads($request, $companyProduct);

        AuditLog::record('company_product.updated', $companyProduct, 'Uniform "'.$companyProduct->name.'" updated.');

        return redirect()
            ->route('admin.company-products.index', ['company' => $companyProduct->company])
            ->with('status', 'Uniform updated.');
    }

    public function destroy(CompanyProduct $companyProduct): RedirectResponse
    {
        $company = $companyProduct->company;

        AuditLog::record('company_product.deleted', $companyProduct, 'Uniform "'.$companyProduct->name.'" deleted.');

        $companyProduct->load('images');
        $companyProduct->images->each(fn (CompanyProductImage $image) => $this->deleteFile($image->image_path));
        $this->deleteFile($companyProduct->image_path);
        $companyProduct->delete();

        return redirect()
            ->route('admin.company-products.index', ['company' => $company])
            ->with('status', 'Uniform removed.');
    }

    /** Remove the cover photo, or move the next gallery photo up as the cover. */
    public function destroyCover(CompanyProduct $companyProduct): RedirectResponse
    {
        if (! $companyProduct->image_path) {
            return redirect()->route('admin.company-products.edit', $companyProduct);
        }

        $companyProduct->load('images');
        $next = $companyProduct->images->first();
        $oldCover = $companyProduct->image_path;

        if ($next) {
            // Keep the picture itself and promote it to the cover.
            $companyProduct->update(['image_path' => $next->image_path]);
            $next->delete();
        } else {
            $companyProduct->update(['image_path' => null]);
        }

        // The old cover file is no longer used by this product.
        if ($oldCover && $oldCover !== $companyProduct->image_path) {
            $this->deleteFile($oldCover);
        }

        AuditLog::record('company_product.cover_deleted', $companyProduct, 'Cover photo removed from "'.$companyProduct->name.'".');

        return redirect()
            ->route('admin.company-products.edit', $companyProduct)
            ->with('status', $next ? 'The next photo is now the cover.' : 'Cover photo removed.');
    }

    public function destroyImage(CompanyProduct $companyProduct, CompanyProductImage $image): RedirectResponse
    {
        abort_unless($image->company_product_id === $companyProduct->id, 404);

        $this->deleteFile($image->image_path);
        $image->delete();

        if ($companyProduct->image_path === $image->image_path) {
            $companyProduct->update(['image_path' => null]);
        }

        AuditLog::record('company_product.image_deleted', $companyProduct, 'Photo removed from "'.$companyProduct->name.'".');

        return redirect()
            ->route('admin.company-products.edit', $companyProduct)
            ->with('status', 'Photo removed.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        $request->validate([
            'company' => ['required', Rule::in(array_keys(config('fuel_companies.companies')))],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', Rule::in(array_keys(config('fuel_companies.product_categories')))],
            'collection' => ['nullable', Rule::in(array_keys(config('fuel_companies.product_collections', [])))],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
            'specifications' => ['nullable', 'string', 'max:2000'],
            'fabric' => ['nullable', 'string', 'max:150'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_available' => ['nullable', 'boolean'],
            'colours' => ['nullable', 'string', 'max:300'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => [Rule::in(config('fuel_companies.size_options'))],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('kings.uploads.max_kilobytes')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'images.max' => 'Add up to 8 photos at a time.',
        ]);

        return [
            'company' => $request->input('company'),
            'name' => $request->input('name'),
            'category' => $request->input('category') ?: null,
            'collection' => $request->input('collection') ?: 'regular',
            'short_description' => $request->input('short_description') ?: null,
            'description' => $request->input('description') ?: null,
            'specifications' => $this->specificationList($request->input('specifications')),
            'fabric' => $request->input('fabric') ?: null,
            'price' => $request->filled('price') ? round((float) $request->input('price'), 2) : null,
            'colours' => $this->colourList($request->input('colours')),
            'sizes' => array_values(array_filter((array) $request->input('sizes', []))),
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active'),
            'is_available' => $request->has('is_available') ? $request->boolean('is_available') : true,
            'is_featured' => $request->boolean('is_featured'),
            'stock_quantity' => $request->filled('stock_quantity') ? (int) $request->input('stock_quantity') : null,
            'low_stock_threshold' => $request->filled('low_stock_threshold') ? (int) $request->input('low_stock_threshold') : 5,
        ];
    }

    /**
     * Turn "Navy, White" into ["Navy", "White"].
     *
     * @return array<int, string>
     */
    protected function colourList(?string $value): array
    {
        return collect(explode(',', (string) $value))
            ->map(fn ($colour) => trim($colour))
            ->filter()
            ->unique(fn ($colour) => Str::lower($colour))
            ->values()
            ->all();
    }

    /**
     * Turn "GSM: 180\nFit: Regular" into ["GSM" => "180", "Fit" => "Regular"].
     *
     * @return array<string, string>|null
     */
    protected function specificationList(?string $value): ?array
    {
        $lines = collect(explode("\n", (string) $value))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->mapWithKeys(function (string $line) {
                [$key, $val] = array_pad(explode(':', $line, 2), 2, '');

                return [trim($key) => trim($val)];
            })
            ->filter(fn ($val) => $val !== '')
            ->all();

        return $lines ?: null;
    }

    /**
     * Save every uploaded photo in the company folder and keep the cover photo.
     */
    protected function saveUploads(Request $request, CompanyProduct $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $nextOrder = (int) $product->images()->max('sort_order');

        foreach ($request->file('images') as $file) {
            $path = $this->storeFile($file, $product->company, $product->collection ?: 'regular');

            // The first photo becomes the cover and is not repeated in the gallery.
            if (! $product->image_path) {
                $product->update(['image_path' => $path]);

                continue;
            }

            $product->images()->create([
                'image_path' => $path,
                'sort_order' => ++$nextOrder,
            ]);
        }

        $product->load('images');
    }

    /**
     * Save the upload in Supabase Storage when it is configured.
     * Otherwise keep it in public/assets/products/{company} on this server.
     */
    protected function storeFile($file, string $company, string $collection = 'regular'): string
    {
        $storage = StorageClient::make();

        if ($storage->enabled()) {
            return $storage->put($file, $storage->pathFor($file, $company, $collection));
        }

        $directory = 'assets/products/'.Str::slug($company);
        $folder = public_path($directory);

        File::ensureDirectoryExists($folder, 0755, true);

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'uniform';
        $filename = $name.'-'.Str::lower(Str::random(6)).'.'.$file->getClientOriginalExtension();

        $file->move($folder, $filename);

        return $directory.'/'.$filename;
    }

    protected function deleteFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        // Photos kept in Supabase Storage are removed there.
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            StorageClient::make()->forget($path);

            return;
        }

        if (! str_starts_with($path, 'assets/products/')) {
            return;
        }

        $full = public_path($path);

        if (File::isFile($full)) {
            File::delete($full);
        }
    }

    protected function companyName(string $slug): string
    {
        return config('fuel_companies.companies.'.$slug.'.name') ?? Str::upper($slug);
    }
}
