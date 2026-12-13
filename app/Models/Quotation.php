<?php

namespace App\Models;

use App\Services\QuotationCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Quotation extends Model
{
    protected $fillable = [
        'reference', 'public_token', 'user_id', 'institution_id', 'order_id',
        'customer_name', 'contact_person', 'phone', 'email', 'organisation',
        'status', 'valid_until', 'subtotal', 'discount', 'tax_rate', 'tax_amount',
        'additional_charges', 'total', 'terms', 'notes', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function statusLabel(): string
    {
        return config('kings.quotation_statuses')[$this->status] ?? Str::headline($this->status);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast();
    }

    public function publicUrl(): string
    {
        return route('quotations.public', $this->public_token);
    }

    public function recalculate(): void
    {
        $totals = app(QuotationCalculator::class)->calculate(
            $this->items->map(fn (QuotationItem $item) => [
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all(),
            (float) $this->discount,
            (float) $this->tax_rate,
            (float) $this->additional_charges,
        );

        $this->forceFill($totals)->save();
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
                ->orWhere('organisation', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'KE-QTN-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public static function generateToken(): string
    {
        return Str::random(48);
    }
}
