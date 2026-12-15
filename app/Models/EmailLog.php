<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $fillable = [
        'dedupe_key', 'user_id', 'shop_order_id', 'template', 'recipient', 'subject',
        'provider', 'provider_message_id', 'status', 'error', 'payload',
        'sent_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class, 'shop_order_id');
    }

    public function statusLabel(): string
    {
        return config('mail.delivery_statuses.'.$this->status) ?? ucfirst($this->status);
    }

    /** Only a provider webhook may set delivered. */
    public function wasDelivered(): bool
    {
        return $this->status === 'delivered' && $this->delivered_at !== null;
    }
}
