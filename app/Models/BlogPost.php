<?php

namespace App\Models;

use App\Models\BlogPostPromotion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class BlogPost extends Model
{
    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'cover_image_path',
        'cover_alt_text',
        'meta_title',
        'meta_description',
        'focus_keywords',
        'reading_time_minutes',
        'views_count',
        'is_featured',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'reading_time_minutes' => 'integer',
            'views_count' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(BlogPostPromotion::class, 'blog_post_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $sub): void {
                $sub->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public static function estimateReadingTime(string $content): int
    {
        $plainText = trim(strip_tags($content));
        if ($plainText === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY);
        $wordCount = is_array($words) ? count($words) : 0;

        return max(1, (int) ceil($wordCount / 200));
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        $path = trim((string) $this->cover_image_path);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public function getEffectiveMetaTitleAttribute(): string
    {
        $metaTitle = trim((string) $this->meta_title);

        return $metaTitle !== '' ? $metaTitle : $this->title;
    }

    public function getEffectiveMetaDescriptionAttribute(): string
    {
        $metaDescription = trim((string) $this->meta_description);
        if ($metaDescription !== '') {
            return $metaDescription;
        }

        $excerpt = trim((string) $this->excerpt);
        if ($excerpt !== '') {
            return $excerpt;
        }

        $cleanBody = preg_replace('/\s+/u', ' ', trim(strip_tags((string) $this->content))) ?? '';

        return mb_strimwidth($cleanBody, 0, 160, '...');
    }
}