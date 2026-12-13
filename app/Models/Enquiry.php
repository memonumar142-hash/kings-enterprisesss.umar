<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Enquiry extends Model
{
    public const STATUSES = [
        'new' => 'New',
        'reviewing' => 'In review',
        'quoted' => 'Quotation shared',
        'closed' => 'Closed',
    ];

    protected $fillable = [
        'reference', 'user_id', 'institution_id', 'name', 'contact_person', 'phone',
        'email', 'category', 'uniform_category', 'quantity', 'fabric', 'requirements',
        'image_path', 'status', 'admin_note',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? Str::headline($this->status);
    }

    public function categoryLabel(): string
    {
        return config('kings.enquiry_categories')[$this->category] ?? Str::headline($this->category);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function ($q) use ($like) {
            $q->where('reference', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('contact_person', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'KE-ENQ-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
