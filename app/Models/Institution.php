<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Institution extends Model
{
    protected $fillable = [
        'name', 'category', 'contact_person', 'phone', 'email', 'address', 'city', 'pincode',
        'uniform_categories', 'class_categories', 'student_quantities', 'staff_requirements',
        'custom_requirements', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'uniform_categories' => 'array',
            'class_categories' => 'array',
            'student_quantities' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function categoryLabel(): string
    {
        return config('kings.institution_categories')[$this->category] ?? Str::headline($this->category);
    }

    public function isSchool(): bool
    {
        return $this->category === 'school';
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('contact_person', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('city', 'like', $like);
        });
    }

    public function totalStudentQuantity(): int
    {
        return collect($this->student_quantities ?? [])->sum(fn ($row) => (int) ($row['quantity'] ?? 0));
    }
}
