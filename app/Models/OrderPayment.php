<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderPayment extends Model
{
    public const METHOD_TRANSFER_BANK = 'transfer_bank';
    public const METHOD_TUNAI = 'tunai';
    public const METHOD_QRIS = 'qris';
    public const METHOD_LAINNYA = 'lainnya';

    public const TYPE_DP = 'dp';
    public const TYPE_CICILAN = 'cicilan';
    public const TYPE_PELUNASAN = 'pelunasan';

    protected $fillable = [
        'payment_number',
        'order_id',
        'payment_date',
        'amount',
        'payment_method',
        'payment_type',
        'reference_note',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return array<string, string>
     */
    public static function paymentMethodLabels(): array
    {
        return [
            self::METHOD_TRANSFER_BANK => 'Transfer Bank',
            self::METHOD_TUNAI => 'Tunai',
            self::METHOD_QRIS => 'QRIS',
            self::METHOD_LAINNYA => 'Lainnya',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paymentTypeLabels(): array
    {
        return [
            self::TYPE_DP => 'DP (Uang Muka)',
            self::TYPE_CICILAN => 'Cicilan',
            self::TYPE_PELUNASAN => 'Pelunasan',
        ];
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::paymentMethodLabels()[$this->payment_method] ?? 'Transfer Bank';
    }

    public function getPaymentTypeLabelAttribute(): string
    {
        return self::paymentTypeLabels()[$this->payment_type] ?? 'Cicilan';
    }

    public static function generateNextPaymentNumber(): string
    {
        $prefix = 'PAY-' . now()->format('Ym') . '-';
        $latestNumber = self::query()
            ->where('payment_number', 'like', $prefix . '%')
            ->orderByDesc('payment_number')
            ->value('payment_number');

        $nextSequence = 1;
        if ($latestNumber !== null && preg_match('/-(\d{4})$/', $latestNumber, $matches) === 1) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('payment_number', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Mencatat pembayaran manual secara atomik dengan lock row Order,
     * mencegah overpayment, menyinkronkan total terbayar & status pembayaran Order,
     * serta menyimpan jejak audit.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function recordForOrder(Order $order, array $attributes, ?User $actor = null): self
    {
        return DB::transaction(function () use ($order, $attributes, $actor): self {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_DIBATALKAN) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran tidak dapat dicatat untuk pesanan yang telah dibatalkan.',
                ]);
            }

            $amount = (int) ($attributes['amount'] ?? 0);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
                ]);
            }

            $remaining = max(0, (int) $lockedOrder->total_amount - (int) $lockedOrder->paid_amount);
            if ($remaining === 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Pesanan ini sudah lunas dan tidak memiliki sisa tagihan.',
                ]);
            }

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran (' . Order::formatCurrency($amount) . ') melebihi sisa tagihan (' . Order::formatCurrency($remaining) . ').',
                ]);
            }

            $paymentType = (string) ($attributes['payment_type'] ?? self::TYPE_CICILAN);
            if (! array_key_exists($paymentType, self::paymentTypeLabels())) {
                $paymentType = self::TYPE_CICILAN;
            }

            $paymentMethod = (string) ($attributes['payment_method'] ?? self::METHOD_TRANSFER_BANK);
            if (! array_key_exists($paymentMethod, self::paymentMethodLabels())) {
                $paymentMethod = self::METHOD_TRANSFER_BANK;
            }

            $payment = self::create([
                'payment_number' => self::generateNextPaymentNumber(),
                'order_id' => $lockedOrder->id,
                'payment_date' => $attributes['payment_date'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'payment_type' => $paymentType,
                'reference_note' => isset($attributes['reference_note']) && trim((string) $attributes['reference_note']) !== ''
                    ? trim((string) $attributes['reference_note'])
                    : null,
                'notes' => isset($attributes['notes']) && trim((string) $attributes['notes']) !== ''
                    ? trim((string) $attributes['notes'])
                    : null,
                'recorded_by' => $actor?->id,
            ]);

            $oldPaid = (int) $lockedOrder->paid_amount;
            $oldPaymentStatus = $lockedOrder->payment_status;

            $newPaid = (int) self::query()
                ->where('order_id', $lockedOrder->id)
                ->sum('amount');

            $newPaymentStatus = $newPaid >= (int) $lockedOrder->total_amount
                ? Order::PAYMENT_LUNAS
                : ($newPaid > 0 ? Order::PAYMENT_DIBAYAR_SEBAGIAN : Order::PAYMENT_BELUM_DIBAYAR);

            $lockedOrder->forceFill([
                'paid_amount' => $newPaid,
                'payment_status' => $newPaymentStatus,
                'updated_by' => $actor?->id,
            ])->save();

            AuditLog::record(
                'order.payment_recorded',
                $lockedOrder,
                $actor,
                "Pembayaran {$payment->payment_number} sebesar " . Order::formatCurrency($amount) . " ({$payment->payment_type_label} - {$payment->payment_method_label}) dicatat untuk pesanan {$lockedOrder->order_number}.",
                [
                    'paid_amount' => $oldPaid,
                    'payment_status' => $oldPaymentStatus,
                ],
                [
                    'payment_number' => $payment->payment_number,
                    'amount' => $amount,
                    'paid_amount' => $newPaid,
                    'payment_status' => $newPaymentStatus,
                ]
            );

            return $payment;
        });
    }
}