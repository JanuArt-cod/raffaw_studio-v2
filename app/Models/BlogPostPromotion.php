<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogPostPromotion extends Model
{
    public const TYPE_DIGITAL_PRODUCT = 'digital_product';

    public const TYPE_SERVICE = 'service';

    public const PLACEMENT_IN_ARTICLE = 'in_article';

    public const PLACEMENT_BOTTOM_CARD = 'bottom_card';

    protected $fillable = [
        'blog_post_id',
        'promotable_type',
        'digital_product_id',
        'service_id',
        'placement',
        'headline_override',
        'cta_label_override',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function blogPost(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }

    public function digitalProduct(): BelongsTo
    {
        return $this->belongsTo(DigitalProduct::class, 'digital_product_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * Mengubah slot iklan menjadi struktur kartu promo seragam untuk halaman publik.
     * Mengembalikan null jika produk/layanan terkait belum diterbitkan atau tidak aktif.
     *
     * @return array<string, mixed>|null
     */
    public function toPublicAdCard(): ?array
    {
        if ($this->promotable_type === self::TYPE_DIGITAL_PRODUCT && $this->digitalProduct) {
            $product = $this->digitalProduct;
            if (! $product->is_published) {
                return null;
            }

            $externalUrl = trim((string) ($product->primaryLink?->url ?? ''));
            $fallbackUrl = '/produk-digital';
            $targetUrl = $externalUrl !== '' ? $externalUrl : $fallbackUrl;
            $isExternal = str_starts_with($targetUrl, 'http://') || str_starts_with($targetUrl, 'https://');

            return [
                'id' => $this->id,
                'placement' => $this->placement,
                'type' => self::TYPE_DIGITAL_PRODUCT,
                'badge' => 'PRODUK DIGITAL • ' . strtoupper((string) $product->category),
                'headline' => trim((string) $this->headline_override) !== ''
                    ? trim((string) $this->headline_override)
                    : $product->name,
                'item_name' => $product->name,
                'format_or_category' => $product->format_label ?: $product->category,
                'description' => (string) ($product->description ?? ''),
                'price_label' => $product->formatted_price,
                'image_url' => $product->thumbnail_url,
                'cta_label' => trim((string) $this->cta_label_override) !== ''
                    ? trim((string) $this->cta_label_override)
                    : ($product->primaryLink?->label ?: 'Dapatkan Produk Digital'),
                'cta_url' => $targetUrl,
                'is_external' => $isExternal,
            ];
        }

        if ($this->promotable_type === self::TYPE_SERVICE && $this->service) {
            $service = $this->service;
            if (! $service->is_active) {
                return null;
            }

            return [
                'id' => $this->id,
                'placement' => $this->placement,
                'type' => self::TYPE_SERVICE,
                'badge' => 'LAYANAN STUDIO • ' . strtoupper((string) ($service->category?->name ?? 'KONSULTASI')),
                'headline' => trim((string) $this->headline_override) !== ''
                    ? trim((string) $this->headline_override)
                    : $service->name,
                'item_name' => $service->name,
                'format_or_category' => (string) ($service->category?->name ?? 'Layanan Studio'),
                'description' => (string) ($service->summary ?? $service->description ?? ''),
                'price_label' => ($service->is_price_visible ?? true) ? $service->formatted_price : 'Konsultasi',
                'image_url' => null,
                'cta_label' => trim((string) $this->cta_label_override) !== ''
                    ? trim((string) $this->cta_label_override)
                    : 'Ajukan Layanan Ini',
                'cta_url' => '/ajukan?service=' . urlencode((string) $service->slug),
                'is_external' => false,
            ];
        }

        return null;
    }
}