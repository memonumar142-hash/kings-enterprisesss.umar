<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FabricMovement extends Model
{
    protected $fillable = ['fabric_id', 'order_id', 'type', 'quantity', 'note', 'recorded_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2'];
    }

    public function fabric(): BelongsTo
    {
        return $this->belongsTo(Fabric::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function typeLabel(): string
    {
        return config('kings.fabric_movement_types')[$this->type] ?? ucfirst($this->type);
    }
}
