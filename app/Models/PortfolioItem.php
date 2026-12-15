<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PortfolioItem extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'client_type',
        'description',
        'project_year',
        'sort_order',
        'is_featured',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'project_year' => 'integer',
            'sort_order' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function media(): HasMany
    {
        return $this->hasMany(PortfolioMedia::class, 'portfolio_item_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function primaryMedia(): HasOne
    {
        return $this->hasOne(PortfolioMedia::class, 'portfolio_item_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getCoverUrlAttribute(): ?string
    {
        $media = $this->relationLoaded('primaryMedia')
            ? $this->primaryMedia
            : ($this->relationLoaded('media') ? $this->media->first() : $this->primaryMedia()->first());

        return $media?->url;
    }
}