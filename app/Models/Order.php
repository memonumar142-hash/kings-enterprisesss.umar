<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'institution_id', 'customer_name', 'phone', 'email',
        'organisation_name', 'service_category', 'quantity', 'fabric_preferences',
        'special_instructions', 'measurement_status', 'status', 'expected_completion_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_completion_date' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function fabricMovements(): HasMany
    {
        return $this->hasMany(FabricMovement::class);
    }

    /**
     * @return array<string, array{label: string, description: string, tone: string}>
     */
    public static function statuses(): array
    {
        return config('kings.order_statuses');
    }

    public static function statusKeys(): array
    {
        return array_keys(static::statuses());
    }

    public function statusLabel(): string
    {
        return static::statuses()[$this->status]['label'] ?? Str::headline($this->status);
    }

    public function statusTone(): string
    {
        return static::statuses()[$this->status]['tone'] ?? 'new';
    }

    public function statusPosition(): int
    {
        $index = array_search($this->status, static::statusKeys(), true);

        return $index === false ? 0 : $index + 1;
    }

    public function progressPercent(): int
    {
        $total = count(static::statuses());

        return $total > 0 ? (int) round($this->statusPosition() / $total * 100) : 0;
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, ['delivered'], true);
    }

    public function categoryLabel(): string
    {
        return config('kings.order_categories')[$this->service_category] ?? Str::headline($this->service_category);
    }

    public function measurementLabel(): string
    {
        return config('kings.measurement_statuses')[$this->measurement_status] ?? Str::headline($this->measurement_status);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('reference', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('organisation_name', 'like', $like);
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'KE-ORD-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
