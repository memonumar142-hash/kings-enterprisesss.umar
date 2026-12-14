<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopOrderStatusHistory extends Model
{
    protected $table = 'shop_order_status_history';

    protected $fillable = ['shop_order_id', 'status', 'note', 'admin_id'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class, 'shop_order_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function statusLabel(): string
    {
        return config('shop.statuses.'.$this->status.'.label') ?? ucfirst($this->status);
    }
}
