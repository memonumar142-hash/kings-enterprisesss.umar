<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'rejected' => 'Rejected',
        'completed' => 'Completed',
    ];

    public const TYPES = [
        'shop' => 'Visit the shop',
        'outside' => 'Request a measurement outside the shop',
    ];

    protected $fillable = [
        'reference', 'user_id', 'institution_id', 'service_id', 'service_slug', 'service_name',
        'name', 'phone', 'email', 'organisation', 'people_count', 'appointment_date',
        'time_slot_id', 'time_label', 'slot_key', 'appointment_type', 'notes', 'status',
        'admin_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'people_count' => 'integer',
        ];
    }

    /**
     * Store the appointment day as Y-m-d and read it as Carbon.
     */
    protected function appointmentDate(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Carbon::parse($value)->startOfDay() : null,
            set: fn ($value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('reference', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('organisation', 'like', $like);
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status && array_key_exists($status, self::STATUSES)
            ? $query->where('status', $status)
            : $query;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? Str::headline($this->status);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->appointment_type] ?? Str::headline($this->appointment_type);
    }

    public function holdsSlot(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public static function slotKey(string $date, int $slotId): string
    {
        return $date.'#'.$slotId;
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'KE-APT-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
