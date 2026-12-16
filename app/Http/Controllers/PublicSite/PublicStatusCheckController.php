<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\InquiryAnswer;
use App\Models\InquiryStatusHistory;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStage;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicStatusCheckController extends Controller
{
    public function index(Request $request): Response
    {
        $rawCode = strtoupper(trim((string) $request->query('code', '')));
        $rawWhatsapp = trim((string) $request->query('whatsapp', ''));

        $hasSearched = $rawCode !== '' || $rawWhatsapp !== '';
        $lookupError = null;
        $result = null;

        if ($hasSearched) {
            $normalizedWa = Customer::normalizeWhatsapp($rawWhatsapp);

            if ($rawCode === '' || mb_strlen($rawCode) > 40) {
                $lookupError = 'Masukkan Nomor Referensi Pengajuan (contoh: INQ-202612-0001) atau Nomor Pesanan (contoh: ORD-202612-0001).';
            } elseif (strlen($normalizedWa) < 9 || strlen($normalizedWa) > 16) {
                $lookupError = 'Masukkan Nomor WhatsApp valid yang digunakan saat pengajuan layanan.';
            } else {
                $inquiry = $this->findMatchingInquiry($rawCode, $normalizedWa);

                if ($inquiry === null) {
                    $lookupError = 'Data pengajuan atau pesanan tidak ditemukan. Pastikan Nomor Referensi/Pesanan dan Nomor WhatsApp sesuai dengan data saat pengajuan.';
                } else {
                    $result = $this->transformPublicTracking($inquiry, $rawCode);
                }
            }
        }

        return Inertia::render('public/StatusCheck', [
            'filters' => [
                'code' => $rawCode,
                'whatsapp' => $rawWhatsapp,
            ],
            'hasSearched' => $hasSearched,
            'lookupError' => $lookupError,
            'result' => $result,
        ]);
    }

    private function findMatchingInquiry(string $code, string $normalizedWa): ?Inquiry
    {
        $relations = [
            'customer:id,customer_code,name,organization_name,whatsapp,whatsapp_normalized',
            'answers',
            'statusHistories',
            'quotations' => fn ($q) => $q
                ->whereIn('status', [
                    Quotation::STATUS_DIKIRIM,
                    Quotation::STATUS_DISETUJUI,
                    Quotation::STATUS_DITOLAK,
                    Quotation::STATUS_KEDALUWARSA,
                ])
                ->with('items')
                ->orderByDesc('revision_number')
                ->orderByDesc('id'),
            'orders' => fn ($q) => $q
                ->with(['stages', 'payments'])
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        ];

        if (str_starts_with($code, 'ORD-')) {
            $order = Order::query()
                ->with(['customer:id,whatsapp,whatsapp_normalized', 'inquiry'])
                ->whereRaw('UPPER(order_number) = ?', [$code])
                ->first();

            if (! $order || ! $order->inquiry) {
                return null;
            }

            if (! $this->matchesWhatsapp($normalizedWa, [
                $order->customer_whatsapp_snapshot,
                $order->customer?->whatsapp_normalized,
                $order->customer?->whatsapp,
                $order->inquiry->submitted_whatsapp_normalized,
                $order->inquiry->submitted_whatsapp,
            ])) {
                return null;
            }

            return Inquiry::query()
                ->with($relations)
                ->find($order->inquiry_id);
        }

        $inquiry = Inquiry::query()
            ->with($relations)
            ->whereRaw('UPPER(reference_number) = ?', [$code])
            ->first();

        if (! $inquiry) {
            return null;
        }

        if (! $this->matchesWhatsapp($normalizedWa, [
            $inquiry->submitted_whatsapp_normalized,
            $inquiry->submitted_whatsapp,
            $inquiry->customer?->whatsapp_normalized,
            $inquiry->customer?->whatsapp,
        ])) {
            return null;
        }

        return $inquiry;
    }

    /**
     * @param  array<int, string|null>  $candidates
     */
    private function matchesWhatsapp(string $normalizedInput, array $candidates): bool
    {
        foreach ($candidates as $candidate) {
            if ($candidate === null || trim($candidate) === '') {
                continue;
            }

            $normalizedCandidate = Customer::normalizeWhatsapp($candidate);
            if ($normalizedCandidate !== '' && hash_equals($normalizedCandidate, $normalizedInput)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPublicTracking(Inquiry $inquiry, string $searchedCode): array
    {
        $quotations = $inquiry->quotations
            ->map(function (Quotation $quotation): array {
                return [
                    'id' => $quotation->id,
                    'quotation_number' => $quotation->quotation_number,
                    'revision_number' => (int) $quotation->revision_number,
                    'status' => $quotation->status,
                    'status_label' => $quotation->status_label,
                    'issued_at' => $quotation->issued_at?->translatedFormat('d M Y'),
                    'valid_until' => $quotation->valid_until?->translatedFormat('d M Y'),
                    'subtotal' => (int) $quotation->subtotal,
                    'total' => (int) $quotation->total,
                    'formatted_total' => Quotation::formatCurrency($quotation->total),
                    'terms_notes' => $quotation->terms_notes,
                    'items' => $quotation->items
                        ->map(fn (QuotationItem $item): array => [
                            'id' => $item->id,
                            'item_name' => $item->item_name,
                            'description' => $item->description,
                            'unit_label' => $item->unit_label,
                            'quantity' => (int) $item->quantity,
                            'unit_price' => (int) $item->unit_price,
                            'formatted_unit_price' => Quotation::formatCurrency($item->unit_price),
                            'line_total' => (int) $item->line_total,
                            'formatted_line_total' => Quotation::formatCurrency($item->line_total),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        $orders = $inquiry->orders
            ->map(function (Order $order): array {
                $stages = $order->stages->map(fn (OrderStage $stage): array => [
                    'id' => $stage->id,
                    'name' => $stage->name,
                    'description' => $stage->description,
                    'estimated_days' => $stage->estimated_days,
                    'sort_order' => (int) $stage->sort_order,
                    'status' => $stage->status,
                    'started_at' => $stage->started_at?->translatedFormat('d M Y'),
                    'completed_at' => $stage->completed_at?->translatedFormat('d M Y'),
                ])->values()->all();

                $totalStages = count($stages);
                $completedStages = count(array_filter(
                    $stages,
                    fn (array $s): bool => $s['status'] === OrderStage::STATUS_COMPLETED
                ));
                $stageProgressPercent = $totalStages > 0
                    ? (int) round(($completedStages / $totalStages) * 100)
                    : ($order->status === Order::STATUS_SELESAI ? 100 : 0);

                $payments = $order->payments->map(fn (OrderPayment $payment): array => [
                    'id' => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'payment_date' => $payment->payment_date?->translatedFormat('d M Y') ?? '-',
                    'amount' => (int) $payment->amount,
                    'formatted_amount' => Order::formatCurrency($payment->amount),
                    'payment_method_label' => $payment->payment_method_label,
                    'payment_type_label' => $payment->payment_type_label,
                ])->values()->all();

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'is_renewal' => $order->previous_order_id !== null,
                    'service_name' => $order->service_name_snapshot,
                    'workflow_version' => $order->workflow_version_label_snapshot,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'payment_status' => $order->payment_status,
                    'payment_status_label' => $order->payment_status_label,
                    'total_amount' => (int) $order->total_amount,
                    'formatted_total_amount' => Order::formatCurrency($order->total_amount),
                    'paid_amount' => (int) $order->paid_amount,
                    'formatted_paid_amount' => Order::formatCurrency($order->paid_amount),
                    'remaining_amount' => (int) $order->remaining_amount,
                    'formatted_remaining_amount' => Order::formatCurrency($order->remaining_amount),
                    'service_period_start' => $order->service_period_start?->translatedFormat('d M Y'),
                    'service_period_end' => $order->service_period_end?->translatedFormat('d M Y'),
                    'completed_at' => $order->completed_at?->translatedFormat('d M Y'),
                    'cancellation_reason' => $order->status === Order::STATUS_DIBATALKAN
                        ? $order->cancellation_reason
                        : null,
                    'total_stages' => $totalStages,
                    'completed_stages' => $completedStages,
                    'stage_progress_percent' => $stageProgressPercent,
                    'stages' => $stages,
                    'payments' => $payments,
                ];
            })
            ->values()
            ->all();

        return [
            'searched_code' => $searchedCode,
            'inquiry' => [
                'reference_number' => $inquiry->reference_number,
                'customer_code' => $inquiry->customer?->customer_code,
                'service_name' => $inquiry->service_name_snapshot,
                'submitted_name' => $inquiry->submitted_name,
                'submitted_organization_name' => $inquiry->submitted_organization_name,
                'status' => $inquiry->status,
                'status_label' => $inquiry->status_label,
                'message' => $inquiry->message,
                'drive_url' => $inquiry->drive_url,
                'closed_reason' => $inquiry->status === Inquiry::STATUS_DITUTUP
                    ? $inquiry->closed_reason
                    : null,
                'submitted_at' => $inquiry->created_at?->translatedFormat('d M Y, H:i') . ' WIB',
                'answers' => $inquiry->answers->map(fn (InquiryAnswer $answer): array => [
                    'id' => $answer->id,
                    'label' => $answer->field_label_snapshot,
                    'value' => $answer->formatted_answer,
                ])->values()->all(),
                'status_histories' => $inquiry->statusHistories->map(fn (InquiryStatusHistory $history): array => [
                    'id' => $history->id,
                    'status' => $history->new_status,
                    'status_label' => Inquiry::statusLabel($history->new_status),
                    'note' => $history->note,
                    'changed_at' => $history->changed_at?->translatedFormat('d M Y, H:i'),
                ])->values()->all(),
            ],
            'quotations' => $quotations,
            'orders' => $orders,
        ];
    }
}