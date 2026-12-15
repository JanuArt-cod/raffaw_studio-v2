<?php

namespace App\Models;

use App\Models\DigitalProductFeature;
use App\Models\DigitalProductLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class DigitalProduct extends Model
{
    protected $fillable = [
        'code',
        'name',
        'slug',
        'category',
        'format_label',
        'description',
        'thumbnail_path',
        'price_amount',
        'price_label',
        'currency',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'price_amount' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(DigitalProductFeature::class, 'digital_product_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(DigitalProductLink::class, 'digital_product_id')
            ->orderByDesc('is_primary')
            ->orderBy('id');
    }

    public function primaryLink(): HasOne
    {
        return $this->hasOne(DigitalProductLink::class, 'digital_product_id')
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getFormattedPriceAttribute(): string
    {
        if ($this->price_label !== null && trim($this->price_label) !== '') {
            return trim($this->price_label);
        }

        if ($this->price_amount !== null) {
            if ((int) $this->price_amount === 0) {
                return 'Gratis';
            }

            return 'Rp ' . number_format((int) $this->price_amount, 0, ',', '.');
        }

        return 'Lihat Tautan';
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $path = trim((string) $this->thumbnail_path);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/' . ltrim($path, '/');
    }
}