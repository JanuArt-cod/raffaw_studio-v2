<?php

namespace App\Models;

use App\Models\ServiceFormField;
use App\Models\ServicePricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Service extends Model
{
    public const PRICING_FIXED = 'fixed';
    public const PRICING_STARTING_FROM = 'starting_from';
    public const PRICING_CONSULTATION = 'consultation';
    public const PRICING_HIDE = 'hide_price';

    /**
     * @var list<string>
     */
    public const PRICING_MODES = [
        self::PRICING_FIXED,
        self::PRICING_STARTING_FROM,
        self::PRICING_CONSULTATION,
        self::PRICING_HIDE,
    ];

    /**
     * @var list<string>
     */
    public const TARGET_AUDIENCE_OPTIONS = [
        'Perusahaan',
        'UMKM',
        'Sekolah / Institusi',
        'Individu',
        'Organisasi',
    ];

    protected $fillable = [
        'category_id',
        'code',
        'name',
        'slug',
        'description',
        'pricing_mode',
        'target_audiences',
        'show_drive_link_field',
        'sort_order',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'target_audiences' => 'array',
            'show_drive_link_field' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function pricings(): HasMany
    {
        return $this->hasMany(ServicePricing::class, 'service_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function primaryPricing(): HasOne
    {
        return $this->hasOne(ServicePricing::class, 'service_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function formFields(): HasMany
    {
        return $this->hasMany(ServiceFormField::class, 'service_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeFormFields(): HasMany
    {
        return $this->formFields()->where('is_active', true);
    }

    public function workflows(): HasMany
    {
        return $this->hasMany(WorkflowDefinition::class, 'service_id')
            ->orderByDesc('version')
            ->orderByDesc('id');
    }

    public function activeWorkflow(): HasOne
    {
        return $this->hasOne(WorkflowDefinition::class, 'service_id')
            ->where('is_active', true)
            ->orderByDesc('version')
            ->orderByDesc('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function formattedPrice(): string
    {
        if ($this->pricing_mode === self::PRICING_HIDE) {
            return 'Harga Tersembunyi';
        }

        if ($this->pricing_mode === self::PRICING_CONSULTATION) {
            return 'Konsultasi';
        }

        $amount = $this->primaryPricing?->amount;
        if ($amount === null) {
            return 'Konsultasi';
        }

        $formattedAmount = 'Rp ' . number_format((int) $amount, 0, ',', '.');

        return match ($this->pricing_mode) {
            self::PRICING_STARTING_FROM => 'Mulai Dari ' . $formattedAmount,
            self::PRICING_FIXED => 'Harga Tetap ' . $formattedAmount,
            default => $formattedAmount,
        };
    }
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
    
}