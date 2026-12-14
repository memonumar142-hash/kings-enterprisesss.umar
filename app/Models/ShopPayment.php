<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopPayment extends Model
{
    protected $fillable = [
        'shop_order_id', 'provider', 'provider_order_id', 'transaction_id',
        'amount', 'status', 'verified_at', 'failure_reason', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class, 'shop_order_id');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isCod(): bool
    {
        return $this->provider === 'cod';
    }

    public function methodLabel(): string
    {
        return config('shop.payment_methods.'.$this->provider) ?? ucfirst($this->provider);
    }

    public function receiptNumber(): string
    {
        return 'KE-RCPT-'.$this->id;
    }
}
