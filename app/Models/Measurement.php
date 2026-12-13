<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    protected $fillable = [
        'user_id', 'order_id', 'customer_name', 'phone', 'garment_type', 'values',
        'measured_on', 'fitting_notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'values' => 'array',
            'measured_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return array<string, string>
     */
    public static function fieldsFor(string $garment): array
    {
        return config('kings.measurement_fields.'.$garment, []);
    }

    /**
     * @return array<string, string>
     */
    public function fields(): array
    {
        return static::fieldsFor($this->garment_type);
    }

    public function garmentLabel(): string
    {
        return config('kings.garment_types')[$this->garment_type] ?? 'Garment';
    }

    /**
     * Only the fields that belong to this garment and have a value.
     *
     * @return array<string, array{label: string, value: string}>
     */
    public function filledValues(): array
    {
        $values = $this->values ?? [];
        $result = [];

        foreach ($this->fields() as $key => $label) {
            $value = $values[$key] ?? null;

            if ($value !== null && $value !== '') {
                $result[$key] = ['label' => $label, 'value' => $value];
            }
        }

        return $result;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('customer_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('garment_type', 'like', $like);
        });
    }
}
