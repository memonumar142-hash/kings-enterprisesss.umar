<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyProduct extends Model
{
    protected $fillable = [
        'company', 'name', 'category', 'collection', 'short_description',
        'description', 'specifications', 'sizes', 'colours', 'fabric', 'price',
        'image_path', 'sort_order', 'is_active', 'is_available', 'is_featured',
        'stock_quantity', 'low_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'sizes' => 'array',
            'colours' => 'array',
            'specifications' => 'array',
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(CompanyProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('collection', 'regular');
    }

    public function scopeWinter(Builder $query): Builder
    {
        return $query->where('collection', 'winter');
    }

    public function collectionLabel(): string
    {
        $collections = config('fuel_companies.product_collections', []);

        return $collections[$this->collection] ?? 'Regular Products';
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /** Products with a tracked quantity at or below their warning level. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereNotNull('stock_quantity')
            ->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->whereNotNull('stock_quantity')->where('stock_quantity', 0);
    }

    public function scopeForCompany(Builder $query, string $company): Builder
    {
        return $query->where('company', $company);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function imageUrl(): string
    {
        return image_url($this->image_path, 'assets/images/atelier-workshop.jpg');
    }

    /**
     * Every photo for the product: the cover first, then the gallery.
     *
     * @return array<int, string>
     */
    public function photoUrls(): array
    {
        $urls = $this->images->map(fn (CompanyProductImage $image) => $image->url())->all();

        if ($this->image_path) {
            array_unshift($urls, $this->imageUrl());
        }

        return array_values(array_unique($urls));
    }

    public function hasPhotos(): bool
    {
        return $this->image_path !== null || $this->images->isNotEmpty();
    }

    /** A product can be bought online only when the owner has set a price. */
    public function hasPrice(): bool
    {
        return $this->price !== null && (float) $this->price > 0;
    }

    /** A null quantity means the item is made to order and stock is not tracked. */
    public function tracksStock(): bool
    {
        return $this->stock_quantity !== null;
    }

    public function inStock(): bool
    {
        return ! $this->tracksStock() || $this->stock_quantity > 0;
    }

    public function isOutOfStock(): bool
    {
        return $this->tracksStock() && $this->stock_quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->tracksStock()
            && $this->stock_quantity > 0
            && $this->stock_quantity <= (int) ($this->low_stock_threshold ?? 5);
    }

    public function stockLabel(): string
    {
        if (! $this->tracksStock()) {
            return 'Made to order';
        }

        return $this->stock_quantity.' in stock';
    }

    /** The website can sell the item only when it is published, available and in stock. */
    public function canBeOrdered(): bool
    {
        return $this->is_active && $this->is_available && $this->hasPrice() && $this->inStock();
    }

    public function formattedPrice(): string
    {
        return '₹'.number_format((float) $this->price, 2);
    }

    public function categoryLabel(): string
    {
        $categories = config('fuel_companies.product_categories');

        return $categories[$this->category] ?? 'Uniform';
    }

    /**
     * Every company record with the number of live items in its collection.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function companiesWithCounts(): array
    {
        $counts = static::query()
            ->active()
            ->selectRaw('company, count(*) as total')
            ->groupBy('company')
            ->pluck('total', 'company');

        // A featured product's first photo becomes the cover image for that
        // company's collection card. Without a featured product, the first
        // active product photo is used instead.
        $featured = static::query()
            ->active()
            ->where('is_featured', true)
            ->ordered()
            ->get()
            ->groupBy('company')
            ->map(fn ($products) => $products->first());

        $firstProducts = static::query()
            ->active()
            ->ordered()
            ->get()
            ->groupBy('company')
            ->map(fn ($products) => $products->first());

        return collect(config('fuel_companies.companies'))
            ->map(function (array $company, string $slug) use ($counts, $featured, $firstProducts) {
                $company['slug'] = $slug;
                $company['label'] = $company['name'];
                $company['product_count'] = (int) ($counts[$slug] ?? 0);
                $company['url'] = route('fuel.show', $slug);

                $coverProduct = $featured->get($slug) ?? $firstProducts->get($slug);
                $company['cover_image'] = $coverProduct?->photoUrls()[0] ?? null;

                return $company;
            })
            ->values()
            ->all();
    }

    /**
     * The company record this product belongs to.
     *
     * @return array<string, mixed>|null
     */
    public function companyDetails(): ?array
    {
        return config('fuel_companies.companies.'.$this->company);
    }
}
