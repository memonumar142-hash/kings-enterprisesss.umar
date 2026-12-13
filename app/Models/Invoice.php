<?php

namespace App\Models;

use App\Services\QuotationCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Invoice extends Model
{
    protected $fillable = [
        'number', 'public_token', 'user_id', 'order_id', 'quotation_id',
        'customer_name', 'phone', 'email', 'organisation', 'address',
        'invoice_date', 'due_date', 'payment_status', 'subtotal', 'discount',
        'tax_rate', 'tax_amount', 'additional_charges', 'total', 'amount_paid', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function paymentLabel(): string
    {
        return config('kings.payment_statuses')[$this->payment_status] ?? Str::headline($this->payment_status);
    }

    public function balance(): float
    {
        return max(0, round((float) $this->total - (float) $this->amount_paid, 2));
    }

    public function publicUrl(): string
    {
        return route('invoices.public', $this->public_token);
    }

    public function recalculate(): void
    {
        $totals = app(QuotationCalculator::class)->calculate(
            $this->items->map(fn (InvoiceItem $item) => [
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all(),
            (float) $this->discount,
            (float) $this->tax_rate,
            (float) $this->additional_charges,
        );

        $this->forceFill($totals)->save();
    }

    public function refreshPaymentStatus(): void
    {
        $paid = (float) $this->amount_paid;
        $total = (float) $this->total;

        $status = 'unpaid';

        if ($paid > 0 && $paid < $total) {
            $status = 'partial';
        } elseif ($total > 0 && $paid >= $total) {
            $status = 'paid';
        }

        $this->forceFill(['payment_status' => $status])->save();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('organisation', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    public static function generateNumber(): string
    {
        $year = now()->format('Y');

        do {
            $number = 'KE-INV-'.$year.'-'.str_pad((string) (static::whereYear('created_at', $year)->count() + 1), 4, '0', STR_PAD_LEFT);
        } while (static::where('number', $number)->exists());

        return $number;
    }

    public static function generateToken(): string
    {
        return Str::random(48);
    }
}
