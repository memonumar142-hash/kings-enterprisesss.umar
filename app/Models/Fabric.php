<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fabric extends Model
{
    protected $fillable = [
        'name', 'category', 'colour', 'supplier', 'quantity', 'unit',
        'purchase_price', 'min_stock', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(FabricMovement::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->quantity <= (float) $this->min_stock;
    }

    public function stockLabel(): string
    {
        return $this->isLowStock() ? 'Low stock' : 'In stock';
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'min_stock');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('category', 'like', $like)
                ->orWhere('colour', 'like', $like)
                ->orWhere('supplier', 'like', $like);
        });
    }
}
