<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    protected $fillable = [
        'user_id', 'label', 'customer_name', 'phone', 'house_number', 'street_area',
        'city', 'state', 'pincode', 'instructions', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function oneLine(): string
    {
        return $this->house_number.', '.$this->street_area.', '.$this->city.', '.$this->state.' '.$this->pincode;
    }
}
