<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopOrderItem extends Model
{
    protected $fillable = [
        'shop_order_id', 'company_product_id', 'company', 'name', 'size',
        'unit_price', 'quantity', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class, 'shop_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CompanyProduct::class, 'company_product_id');
    }

    /** The cover photo, or the first gallery photo, when one exists. */
    public function photoPath(): ?string
    {
        $product = $this->product;

        if (! $product) {
            return null;
        }

        return $product->image_path ?: $product->images->first()?->image_path;
    }

    public function companyName(): string
    {
        return config('fuel_companies.companies.'.$this->company.'.name')
            ?? strtoupper($this->company);
    }
}
