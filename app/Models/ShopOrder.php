<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ShopOrder extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'customer_name', 'email', 'phone', 'address_line',
        'house_number', 'street_area',
        'city', 'state', 'pincode', 'instructions', 'subtotal', 'delivery_fee',
        'total', 'payment_method', 'payment_status', 'status', 'tracking_number',
        'courier_name', 'admin_notes', 'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShopOrderItem::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(ShopOrderStatusHistory::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ShopPayment::class);
    }

    public function latestPayment(): ?ShopPayment
    {
        return $this->payments()->latest('id')->first();
    }

    public function paidPayment(): ?ShopPayment
    {
        return $this->payments()->where('status', 'paid')->latest('id')->first();
    }

    /** An online order that still needs money: pending or failed, not cancelled. */
    public function canRetryPayment(): bool
    {
        return in_array($this->payment_method, ['phonepe', 'gpay'], true)
            && $this->payment_status !== 'paid'
            && $this->status !== 'cancelled';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, array{label: string}> */
    public static function statuses(): array
    {
        return config('shop.statuses', []);
    }

    public static function statusKeys(): array
    {
        return array_keys(static::statuses());
    }

    public function statusLabel(): string
    {
        return static::statuses()[$this->status]['label'] ?? Str::headline($this->status);
    }

    /** A stable invoice number derived from the unique order reference. */
    public function invoiceNumber(): string
    {
        $suffix = Str::after($this->reference, 'KE-SHP-');

        return 'KE-INV-SHP-'.($suffix !== $this->reference ? $suffix : $this->reference);
    }

    public function paymentMethodLabel(): string
    {
        return config('shop.payment_methods.'.$this->payment_method)
            ?? config('shop.online_methods.'.$this->payment_method.'.label')
            ?? Str::headline($this->payment_method);
    }

    public function paymentStatusLabel(): string
    {
        return config('shop.payment_statuses.'.$this->payment_status) ?? Str::headline($this->payment_status);
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /** The five forward steps. Cancelled orders leave the timeline. */
    public static function progressSteps(): array
    {
        return array_values(array_diff(static::statusKeys(), ['cancelled']));
    }

    public function progressPercent(): int
    {
        $steps = static::progressSteps();
        $index = array_search($this->status, $steps, true);

        if ($index === false) {
            return $this->isCancelled() ? 100 : 0;
        }

        return (int) round((($index + 1) / count($steps)) * 100);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('reference', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    /**
     * True when a browser may see this order: admin, the signed-in owner,
     * a signed-in customer with a verified matching email, or the guest who
     * placed it in this session.
     */
    public function isVisibleTo(?User $user, array $sessionReferences = []): bool
    {
        if ($user) {
            if ($user->isAdmin() || $this->user_id === $user->id) {
                return true;
            }

            if ($this->email !== '' && $user->hasVerifiedEmail() && strcasecmp($this->email, $user->email) === 0) {
                return true;
            }
        }

        return in_array($this->reference, $sessionReferences, true);
    }

    /** Status history in the order it happened, for the customer timeline. */
    public function timelineEntries()
    {
        $entries = $this->history()->reorder()->orderBy('id')->get();

        if ($entries->isEmpty() && $this->placed_at) {
            return collect([(object) [
                'status' => 'placed',
                'note' => 'Order placed by the customer.',
                'created_at' => $this->placed_at,
            ]]);
        }

        return $entries;
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'KE-SHP-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
