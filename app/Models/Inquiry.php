<?php

namespace App\Models;

use App\Models\InquiryAnswer;
use App\Models\InquiryStatusHistory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    public const STATUS_BARU = 'baru';
    public const STATUS_DITINJAU = 'ditinjau';
    public const STATUS_DIHUBUNGI = 'dihubungi';
    public const STATUS_MENUNGGU_PELANGGAN = 'menunggu_pelanggan';
    public const STATUS_MENJADI_PESANAN = 'menjadi_pesanan';
    public const STATUS_DITUTUP = 'ditutup';

    public const MATCH_UNLINKED = 'unlinked';
    public const MATCH_NEEDS_REVIEW = 'needs_review';
    public const MATCH_LINKED = 'linked';

    protected $fillable = [
        'reference_number',
        'customer_id',
        'customer_match_status',
        'service_id',
        'service_name_snapshot',
        'submitted_customer_type',
        'submitted_name',
        'submitted_organization_name',
        'submitted_whatsapp',
        'submitted_whatsapp_normalized',
        'submitted_email',
        'submitted_address',
        'status',
        'message',
        'drive_url',
        'closed_reason',
        'submitted_ip',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(InquiryAnswer::class, 'inquiry_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(InquiryStatusHistory::class, 'inquiry_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'inquiry_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'inquiry_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_BARU => 'Baru',
            self::STATUS_DITINJAU => 'Ditinjau',
            self::STATUS_DIHUBUNGI => 'Dihubungi',
            self::STATUS_MENUNGGU_PELANGGAN => 'Menunggu Pelanggan',
            self::STATUS_MENJADI_PESANAN => 'Menjadi Pesanan',
            self::STATUS_DITUTUP => 'Ditutup',
        ];
    }

    public static function statusLabel(?string $status): string
    {
        $labels = self::statusLabels();

        return $labels[$status ?? ''] ?? 'Baru';
    }

    public static function isFinalStatus(?string $status): bool
    {
        return in_array($status, [
            self::STATUS_MENJADI_PESANAN,
            self::STATUS_DITUTUP,
        ], true);
    }

    public static function generateNextReferenceNumber(): string
    {
        $prefix = 'INQ-' . now()->format('Ym') . '-';
        $latestRef = self::query()
            ->where('reference_number', 'like', $prefix . '%')
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSequence = 1;
        if ($latestRef !== null && preg_match('/-(\d{4})$/', $latestRef, $matches) === 1) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('reference_number', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    /**
     * @return Collection<int, Customer>
     */
    public function findCustomerCandidates(): Collection
    {
        return Customer::findDuplicateCandidates(
            $this->submitted_whatsapp_normalized ?: $this->submitted_whatsapp,
            $this->submitted_email
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }
}