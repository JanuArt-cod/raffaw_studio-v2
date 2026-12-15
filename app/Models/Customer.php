<?php

namespace App\Models;

use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    public const TYPE_INDIVIDUAL = 'individual';
    public const TYPE_UMKM = 'umkm';
    public const TYPE_SCHOOL = 'school';
    public const TYPE_COMPANY = 'company';
    public const TYPE_ORGANIZATION = 'organization';

    protected $fillable = [
        'customer_code',
        'customer_type',
        'name',
        'organization_name',
        'whatsapp',
        'whatsapp_normalized',
        'email',
        'address',
        'notes',
        'status',
    ];

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'customer_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_INDIVIDUAL => 'Individu',
            self::TYPE_UMKM => 'UMKM',
            self::TYPE_SCHOOL => 'Sekolah / Institusi Pendidikan',
            self::TYPE_COMPANY => 'Perusahaan',
            self::TYPE_ORGANIZATION => 'Organisasi',
        ];
    }

    public static function typeLabel(?string $type): string
    {
        $labels = self::typeLabels();

        return $labels[$type ?? ''] ?? 'Individu';
    }

    public static function requiresOrganizationName(?string $type): bool
    {
        return in_array($type, [
            self::TYPE_SCHOOL,
            self::TYPE_COMPANY,
            self::TYPE_ORGANIZATION,
        ], true);
    }

    public static function normalizeWhatsapp(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === null || $digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function normalizeEmail(?string $raw): ?string
    {
        $clean = strtolower(trim((string) $raw));

        return $clean !== '' ? $clean : null;
    }

    /**
     * Cari kandidat profil pelanggan aktif berdasarkan nomor WhatsApp atau email
     * tanpa menggabungkan data secara otomatis.
     *
     * @return Collection<int, Customer>
     */
    public static function findDuplicateCandidates(?string $whatsapp, ?string $email): Collection
    {
        $normalizedWa = self::normalizeWhatsapp($whatsapp);
        $normalizedEmail = self::normalizeEmail($email);

        if ($normalizedWa === '' && $normalizedEmail === null) {
            return new Collection();
        }

        return self::query()
            ->active()
            ->where(function (Builder $query) use ($normalizedWa, $normalizedEmail): void {
                if ($normalizedWa !== '') {
                    $query->where('whatsapp_normalized', $normalizedWa);
                }

                if ($normalizedEmail !== null) {
                    if ($normalizedWa !== '') {
                        $query->orWhereRaw('LOWER(email) = ?', [$normalizedEmail]);
                    } else {
                        $query->whereRaw('LOWER(email) = ?', [$normalizedEmail]);
                    }
                }
            })
            ->orderBy('id')
            ->get();
    }

    public static function generateNextCode(): string
    {
        $nextNumber = ((int) self::query()->max('id')) + 1;

        do {
            $candidate = 'CST-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('customer_code', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    public function getDisplayTitleAttribute(): string
    {
        if ($this->organization_name !== null && trim($this->organization_name) !== '') {
            return "{$this->organization_name} ({$this->name})";
        }

        return $this->name;
    }

    public function getCustomerTypeLabelAttribute(): string
    {
        return self::typeLabel($this->customer_type);
    }
}