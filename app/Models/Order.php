<?php

namespace App\Models;

use App\Models\OrderStageHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Order extends Model
{
    public const STATUS_BARU = 'baru';
    public const STATUS_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const PAYMENT_BELUM_DIBAYAR = 'belum_dibayar';
    public const PAYMENT_DIBAYAR_SEBAGIAN = 'dibayar_sebagian';
    public const PAYMENT_LUNAS = 'lunas';

    protected $fillable = [
        'order_number',
        'inquiry_id',
        'quotation_id',
        'customer_id',
        'service_id',
        'workflow_id',
        'previous_order_id',
        'service_name_snapshot',
        'workflow_version_label_snapshot',
        'customer_name_snapshot',
        'customer_organization_snapshot',
        'customer_whatsapp_snapshot',
        'customer_email_snapshot',
        'customer_address_snapshot',
        'status',
        'payment_status',
        'total_amount',
        'paid_amount',
        'service_period_start',
        'service_period_end',
        'next_renewal_date',
        'notes',
        'cancellation_reason',
        'created_by',
        'updated_by',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'service_period_start' => 'date',
            'service_period_end' => 'date',
            'next_renewal_date' => 'date',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class, 'inquiry_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_id');
    }

    public function previousOrder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_order_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(self::class, 'previous_order_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(OrderStage::class, 'order_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(OrderStageHistory::class, 'order_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'order_id')
            ->orderByDesc('payment_date')
            ->orderByDesc('id');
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
            self::STATUS_BARU => 'Baru',
            self::STATUS_DIKONFIRMASI => 'Dikonfirmasi',
            self::STATUS_DIPROSES => 'Diproses',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
        ];
    }

    public static function statusLabel(?string $status): string
    {
        return self::statusLabels()[$status ?? ''] ?? 'Baru';
    }

    /**
     * @return array<string, string>
     */
    public static function paymentStatusLabels(): array
    {
        return [
            self::PAYMENT_BELUM_DIBAYAR => 'Belum Dibayar',
            self::PAYMENT_DIBAYAR_SEBAGIAN => 'Dibayar Sebagian',
            self::PAYMENT_LUNAS => 'Lunas',
        ];
    }

    public static function paymentStatusLabel(?string $status): string
    {
        return self::paymentStatusLabels()[$status ?? ''] ?? 'Belum Dibayar';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::paymentStatusLabel($this->payment_status);
    }

    public function getRemainingAmountAttribute(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->paid_amount);
    }

    public static function generateNextOrderNumber(): string
    {
        $prefix = 'ORD-' . now()->format('Ym') . '-';
        $latestNumber = self::query()
            ->where('order_number', 'like', $prefix . '%')
            ->orderByDesc('order_number')
            ->value('order_number');

        $nextSequence = 1;
        if ($latestNumber !== null && preg_match('/-(\d{4})$/', $latestNumber, $matches) === 1) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('order_number', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Membuat Order baru dari Inquiry (langsung, konversi Quotation Disetujui, atau Perpanjangan),
     * mengunci versi alur kerja aktif saat ini, dan menyinkronkan status Inquiry ke Menjadi Pesanan.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createFromSource(
        Inquiry $inquiry,
        array $attributes = [],
        ?Quotation $quotation = null,
        ?self $previousOrder = null,
        ?User $actor = null
    ): self {
        return DB::transaction(function () use ($inquiry, $attributes, $quotation, $previousOrder, $actor): self {
            $inquiry->loadMissing(['customer', 'service.activeWorkflow.stages']);

            if ($quotation !== null) {
                if ((int) $quotation->inquiry_id !== (int) $inquiry->id) {
                    throw ValidationException::withMessages([
                        'quotation_id' => 'Penawaran harga tidak sesuai dengan permintaan layanan yang dipilih.',
                    ]);
                }

                if ($quotation->status !== Quotation::STATUS_DISETUJUI) {
                    throw ValidationException::withMessages([
                        'quotation_id' => 'Hanya penawaran berstatus Disetujui yang dapat dikonversi menjadi pesanan.',
                    ]);
                }

                $alreadyConverted = self::query()
                    ->where('quotation_id', $quotation->id)
                    ->exists();

                if ($alreadyConverted) {
                    throw ValidationException::withMessages([
                        'quotation_id' => 'Penawaran harga ini sudah pernah dikonversi menjadi pesanan.',
                    ]);
                }
            }

            $service = $inquiry->service;
            if (! $service) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'Layanan pada permintaan sumber tidak ditemukan.',
                ]);
            }

            $activeWorkflow = $service->activeWorkflow()
                ->with('stages')
                ->first();

            if (! $activeWorkflow) {
                $activeWorkflow = $service->workflows()
                    ->with('stages')
                    ->first();
            }

            $customer = $inquiry->customer;
            $totalAmount = array_key_exists('total_amount', $attributes)
                ? max(0, (int) $attributes['total_amount'])
                : ($quotation !== null ? max(0, (int) $quotation->total) : 0);

            $initialStatus = (string) ($attributes['status'] ?? self::STATUS_BARU);
            if (! array_key_exists($initialStatus, self::statusLabels())) {
                $initialStatus = self::STATUS_BARU;
            }

            $paymentStatus = $totalAmount === 0
                ? self::PAYMENT_LUNAS
                : self::PAYMENT_BELUM_DIBAYAR;

            $order = self::create([
                'order_number' => self::generateNextOrderNumber(),
                'inquiry_id' => $inquiry->id,
                'quotation_id' => $quotation?->id,
                'customer_id' => $customer?->id ?? $quotation?->customer_id,
                'service_id' => $service->id,
                'workflow_id' => $activeWorkflow?->id,
                'previous_order_id' => $previousOrder?->id,
                'service_name_snapshot' => $quotation?->service_name_snapshot
                    ?: ($inquiry->service_name_snapshot ?: $service->name),
                'workflow_version_label_snapshot' => $activeWorkflow?->version_label,
                'customer_name_snapshot' => $customer?->name
                    ?: ($quotation?->customer_name_snapshot ?: $inquiry->submitted_name),
                'customer_organization_snapshot' => $customer?->organization_name
                    ?: ($quotation?->customer_organization_snapshot ?: $inquiry->submitted_organization_name),
                'customer_whatsapp_snapshot' => $customer?->whatsapp
                    ?: ($quotation?->customer_whatsapp_snapshot ?: $inquiry->submitted_whatsapp),
                'customer_email_snapshot' => $customer?->email
                    ?: ($quotation?->customer_email_snapshot ?: $inquiry->submitted_email),
                'customer_address_snapshot' => $customer?->address
                    ?: ($quotation?->customer_address_snapshot ?: $inquiry->submitted_address),
                'status' => $initialStatus,
                'payment_status' => $paymentStatus,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'service_period_start' => $attributes['service_period_start'] ?? null,
                'service_period_end' => $attributes['service_period_end'] ?? null,
                'next_renewal_date' => $attributes['next_renewal_date'] ?? null,
                'notes' => $attributes['notes'] ?? $quotation?->notes,
                'created_by' => $actor?->id,
                'updated_by' => $actor?->id,
                'confirmed_at' => $initialStatus === self::STATUS_DIKONFIRMASI ? now() : null,
            ]);

            if ($activeWorkflow !== null) {
                foreach ($activeWorkflow->stages as $index => $workflowStage) {
                    $isFirst = $index === 0;
                    OrderStage::create([
                        'order_id' => $order->id,
                        'workflow_stage_id' => $workflowStage->id,
                        'name' => $workflowStage->name,
                        'description' => $workflowStage->description,
                        'estimated_days' => $workflowStage->estimated_days,
                        'sort_order' => $workflowStage->sort_order,
                        'is_start' => (bool) $workflowStage->is_start,
                        'is_final' => (bool) $workflowStage->is_final,
                        'status' => $isFirst ? OrderStage::STATUS_IN_PROGRESS : OrderStage::STATUS_PENDING,
                        'started_at' => $isFirst ? now() : null,
                    ]);
                }
            }

            $sourceLabel = $previousOrder !== null
                ? "Perpanjangan dari {$previousOrder->order_number}"
                : ($quotation !== null
                    ? "Konversi dari penawaran {$quotation->quotation_number}"
                    : "Dibuat langsung dari permintaan {$inquiry->reference_number}");

            OrderStageHistory::create([
                'order_id' => $order->id,
                'order_stage_id' => null,
                'stage_name_snapshot' => null,
                'from_status' => null,
                'to_status' => $order->status,
                'note' => $sourceLabel,
                'changed_by' => $actor?->id,
                'changed_at' => now(),
            ]);

            if ($inquiry->status !== Inquiry::STATUS_MENJADI_PESANAN) {
                $oldInquiryStatus = $inquiry->status;
                $inquiry->forceFill(['status' => Inquiry::STATUS_MENJADI_PESANAN])->save();

                InquiryStatusHistory::create([
                    'inquiry_id' => $inquiry->id,
                    'old_status' => $oldInquiryStatus,
                    'new_status' => Inquiry::STATUS_MENJADI_PESANAN,
                    'note' => "Otomatis diubah saat pesanan {$order->order_number} dibuat ({$sourceLabel}).",
                    'changed_by' => $actor?->id,
                    'changed_at' => now(),
                ]);
            }

            return $order->load(['stages', 'stageHistories', 'inquiry', 'quotation', 'previousOrder']);
        });
    }

    public function completeStage(OrderStage $stage, ?User $actor = null, ?string $note = null): self
    {
        if ((int) $stage->order_id !== (int) $this->id) {
            throw ValidationException::withMessages([
                'stage' => 'Tahapan kerja tidak termasuk dalam pesanan ini.',
            ]);
        }

        if ($this->status === self::STATUS_DIBATALKAN) {
            throw ValidationException::withMessages([
                'status' => 'Pesanan yang sudah dibatalkan tidak dapat diperbarui tahapannya.',
            ]);
        }

        return DB::transaction(function () use ($stage, $actor, $note): self {
            if ($stage->status !== OrderStage::STATUS_COMPLETED) {
                $previousStageStatus = $stage->status;
                $stage->forceFill([
                    'status' => OrderStage::STATUS_COMPLETED,
                    'started_at' => $stage->started_at ?? now(),
                    'completed_at' => now(),
                    'completed_by' => $actor?->id,
                    'notes' => $note !== null && trim($note) !== '' ? trim($note) : $stage->notes,
                ])->save();

                OrderStageHistory::create([
                    'order_id' => $this->id,
                    'order_stage_id' => $stage->id,
                    'stage_name_snapshot' => $stage->name,
                    'from_status' => $previousStageStatus,
                    'to_status' => OrderStage::STATUS_COMPLETED,
                    'note' => $note !== null && trim($note) !== '' ? trim($note) : "Tahap \"{$stage->name}\" ditandai selesai.",
                    'changed_by' => $actor?->id,
                    'changed_at' => now(),
                ]);
            }

            $nextStage = $this->stages()
                ->where('status', '!=', OrderStage::STATUS_COMPLETED)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            if ($nextStage !== null) {
                if ($nextStage->status === OrderStage::STATUS_PENDING) {
                    $nextStage->forceFill([
                        'status' => OrderStage::STATUS_IN_PROGRESS,
                        'started_at' => now(),
                    ])->save();
                }

                if (in_array($this->status, [self::STATUS_BARU, self::STATUS_DIKONFIRMASI], true)) {
                    $this->forceFill([
                        'status' => self::STATUS_DIPROSES,
                        'confirmed_at' => $this->confirmed_at ?? now(),
                        'updated_by' => $actor?->id,
                    ])->save();
                }
            } else {
                $oldOrderStatus = $this->status;
                if ($oldOrderStatus !== self::STATUS_SELESAI) {
                    $this->forceFill([
                        'status' => self::STATUS_SELESAI,
                        'confirmed_at' => $this->confirmed_at ?? now(),
                        'completed_at' => now(),
                        'updated_by' => $actor?->id,
                    ])->save();

                    OrderStageHistory::create([
                        'order_id' => $this->id,
                        'order_stage_id' => $stage->id,
                        'stage_name_snapshot' => $stage->name,
                        'from_status' => $oldOrderStatus,
                        'to_status' => self::STATUS_SELESAI,
                        'note' => 'Seluruh tahapan alur kerja telah selesai; status pesanan diperbarui menjadi Selesai.',
                        'changed_by' => $actor?->id,
                        'changed_at' => now(),
                    ]);
                }
            }

            return $this->fresh(['stages', 'stageHistories']);
        });
    }

    public static function formatCurrency(int|float|null $amount): string
    {
        $value = (int) round((float) ($amount ?? 0));

        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}