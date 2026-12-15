<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryAnswer extends Model
{
    protected $fillable = [
        'inquiry_id',
        'field_id',
        'field_label_snapshot',
        'field_type_snapshot',
        'field_options_snapshot',
        'answer_value',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'field_options_snapshot' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class, 'inquiry_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(ServiceFormField::class, 'field_id');
    }

    public function getFormattedAnswerAttribute(): string
    {
        $raw = $this->answer_value;
        if ($raw === null || trim((string) $raw) === '') {
            return '—';
        }

        if ($this->field_type_snapshot === 'multiple_choice') {
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) {
                $items = array_values(array_filter(array_map('strval', $decoded), fn ($v) => trim($v) !== ''));

                return count($items) > 0 ? implode(', ', $items) : '—';
            }
        }

        return (string) $raw;
    }
}