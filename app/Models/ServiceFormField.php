<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceFormField extends Model
{
    public const TYPE_SHORT_TEXT = 'short_text';
    public const TYPE_LONG_TEXT = 'long_text';
    public const TYPE_NUMBER = 'number';
    public const TYPE_DROPDOWN = 'dropdown';
    public const TYPE_SINGLE_CHOICE = 'single_choice';
    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    public const TYPE_DATE = 'date';

    /**
     * @var list<string>
     */
    public const FIELD_TYPES = [
        self::TYPE_SHORT_TEXT,
        self::TYPE_LONG_TEXT,
        self::TYPE_NUMBER,
        self::TYPE_DROPDOWN,
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_MULTIPLE_CHOICE,
        self::TYPE_DATE,
    ];

    /**
     * @var list<string>
     */
    public const OPTION_FIELD_TYPES = [
        self::TYPE_DROPDOWN,
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_MULTIPLE_CHOICE,
    ];

    protected $fillable = [
        'service_id',
        'label',
        'field_type',
        'placeholder',
        'help_text',
        'is_required',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(FormFieldOption::class, 'field_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function requiresOptions(): bool
    {
        return in_array($this->field_type, self::OPTION_FIELD_TYPES, true);
    }
}