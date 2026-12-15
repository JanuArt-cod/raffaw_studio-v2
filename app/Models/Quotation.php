<?php

namespace App\Models;

use App\Models\QuotationItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quotation extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DIKIRIM = 'dikirim';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_KEDALUWARSA = 'kedaluwarsa';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'quotation_number',
        'inquiry_id',
        'customer_id',
        'parent_quotation_id',
        'revision_number',
        'service_name_snapshot',
        'customer_name_snapshot',
        'customer_organization_snapshot',
        'customer_whatsapp_snapshot',
        'customer_email_snapshot',
        'customer_address_snapshot',
        'status',
        'issued_at',
        'valid_until',
        'subtotal',
        'total',
        'notes',
        'terms_notes',
        'status_note',
        'created_by',
        'updated_by',
        'sent_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'issued_at' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'integer',
            'total' => 'integer',
            'sent_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class, 'inquiry_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function parentQuotation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_quotation_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_quotation_id')
            ->orderBy('revision_number')
            ->orderBy('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'quotation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_DIKIRIM => 'Dikirim',
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_KEDALUWARSA => 'Kedaluwarsa',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
        ];
    }

    public static function statusLabel(?string $status): string
    {
        $labels = self::statusLabels();

        return $labels[$status ?? ''] ?? 'Draft';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function canCreateRevision(): bool
    {
        return in_array($this->status, [
            self::STATUS_DIKIRIM,
            self::STATUS_DITOLAK,
            self::STATUS_KEDALUWARSA,
        ], true);
    }

    public function canConvertToOrder(): bool
    {
        return $this->status === self::STATUS_DISETUJUI;
    }

    public function recalculateTotals(): void
    {
        $subtotal = (int) $this->items()->sum('line_total');

        $this->forceFill([
            'subtotal' => $subtotal,
            'total' => $subtotal,
        ])->save();
    }

    public static function generateNextQuotationNumber(): string
    {
        $prefix = 'QTN-' . now()->format('Ym') . '-';
        $latestNumber = self::query()
            ->where('quotation_number', 'like', $prefix . '%')
            ->whereNull('parent_quotation_id')
            ->orderByDesc('quotation_number')
            ->value('quotation_number');

        $nextSequence = 1;
        if ($latestNumber !== null && preg_match('/-(\d{4})(?:-R\d+)?$/', $latestNumber, $matches) === 1) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('quotation_number', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    public static function generateNextRevisionNumber(self $rootQuotation): array
    {
        $baseNumber = preg_replace('/-R\d+$/', '', $rootQuotation->quotation_number) ?: $rootQuotation->quotation_number;
        $maxRevision = (int) self::query()
            ->where(function ($query) use ($rootQuotation) {
                $query->where('id', $rootQuotation->id)
                    ->orWhere('parent_quotation_id', $rootQuotation->id);
            })
            ->max('revision_number');

        $nextRevision = max(2, $maxRevision + 1);

        do {
            $candidate = "{$baseNumber}-R{$nextRevision}";
            $exists = self::query()->where('quotation_number', $candidate)->exists();
            if ($exists) {
                $nextRevision++;
            }
        } while ($exists);

        return [
            'quotation_number' => $candidate,
            'revision_number' => $nextRevision,
        ];
    }

    public static function formatCurrency(int|float|null $amount): string
    {
        $value = (int) round((float) ($amount ?? 0));

        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}