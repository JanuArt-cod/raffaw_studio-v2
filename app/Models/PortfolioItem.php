<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PortfolioItem extends Model
{
    public const LIVE_STATUS_NONE = 'none';
    public const LIVE_STATUS_LIVE = 'live';
    public const LIVE_STATUS_DEMO = 'demo';
    public const LIVE_STATUS_INTERNAL = 'internal';

    /**
     * @var list<string>
     */
    public const LIVE_STATUSES = [
        self::LIVE_STATUS_NONE,
        self::LIVE_STATUS_LIVE,
        self::LIVE_STATUS_DEMO,
        self::LIVE_STATUS_INTERNAL,
    ];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'client_type',
        'description',
        'live_url',
        'live_status',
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

    public function scopeWithLiveWebsite(Builder $query): Builder
    {
        return $query->whereNotNull('live_url')
            ->where('live_url', '!=', '')
            ->whereIn('live_status', [self::LIVE_STATUS_LIVE, self::LIVE_STATUS_DEMO]);
    }

    public function getCoverUrlAttribute(): ?string
    {
        $media = $this->relationLoaded('primaryMedia')
            ? $this->primaryMedia
            : ($this->relationLoaded('media') ? $this->media->first() : $this->primaryMedia()->first());

        return $media?->url;
    }

    public function getSafeLiveUrlAttribute(): ?string
    {
        $url = trim((string) $this->live_url);
        if ($url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }

    public function getLiveDomainAttribute(): ?string
    {
        $url = $this->safe_live_url;
        if ($url === null) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return null;
        }

        return preg_replace('/^www\./', '', $host) ?: $host;
    }

    public function getLiveStatusLabelAttribute(): ?string
    {
        $status = (string) ($this->live_status ?? self::LIVE_STATUS_NONE);

        if ($status === self::LIVE_STATUS_NONE && $this->safe_live_url !== null) {
            $status = self::LIVE_STATUS_LIVE;
        }

        return match ($status) {
            self::LIVE_STATUS_LIVE => 'Live',
            self::LIVE_STATUS_DEMO => 'Live Demo',
            self::LIVE_STATUS_INTERNAL => 'Sistem Internal',
            default => null,
        };
    }
}