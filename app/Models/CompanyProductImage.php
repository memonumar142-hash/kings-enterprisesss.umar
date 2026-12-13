<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyProductImage extends Model
{
    protected $fillable = ['company_product_id', 'image_path', 'sort_order'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(CompanyProduct::class, 'company_product_id');
    }

    public function url(): string
    {
        return image_url($this->image_path, 'assets/images/atelier-workshop.jpg');
    }
}
