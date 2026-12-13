<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'category_label', 'icon', 'tagline', 'summary', 'body',
        'features', 'audience', 'image_path', 'cta_label', 'cta_type',
        'enquiry_uniform', 'appointment_service', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'audience' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): string
    {
        return image_url($this->image_path, 'assets/images/atelier-workshop.jpg');
    }

    public function ctaUrl(): string
    {
        if ($this->cta_type === 'appointment' && $this->appointment_service) {
            return route('appointments.create', ['service' => $this->appointment_service]);
        }

        return route('quotes.create', array_filter([
            'category' => $this->enquiry_uniform ? config('kings.uniform_to_category')[$this->enquiry_uniform] ?? null : null,
            'uniform' => $this->enquiry_uniform,
            'service' => $this->slug,
        ]));
    }

    public function shortName(): string
    {
        return Str::of($this->name)->replace([' Uniforms', ' Uniform', ' Staff'], '')->trim()->value();
    }
}
