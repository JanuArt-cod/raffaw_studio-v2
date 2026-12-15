<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStage;
use App\Models\OrderStageHistory;
use App\Models\Quotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminOrderController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $paymentFilter = trim((string) $request->query('payment_status', ''));
        $renewalFilter = trim((string) $request->query('renewal', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Order::query()
            ->with([
                'inquiry:id,reference_number,status',
                'quotation:id,quotation_number,status',
                'customer:id,customer_code,name,organization_name',
                'previousOrder:id,order_number',
                'stages:id,order_id,name,sort_order,status',
            ])
            ->withCount([
                'stages',
                'stages as completed_stages_count' => function ($stageQuery): void {
                    $stageQuery->where('status', OrderStage::STATUS_COMPLETED);
                },
            ]);

        if ($statusFilter !== '' && array_key_exists($statusFilter, Order::statusLabels())) {
            $query->where('status', $statusFilter);
        }

        if ($paymentFilter !== '' && array_key_exists($paymentFilter, Order::paymentStatusLabels())) {
            $query->where('payment_status', $paymentFilter);
        }

        if ($renewalFilter === 'due_soon') {
            $query->whereNotNull('next_renewal_date')
                ->where('status', '!=', Order::STATUS_DIBATALKAN)
                ->whereDate('next_renewal_date', '<=', now()->addDays(30)->toDateString());
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name_snapshot', 'like', "%{$search}%")
                    ->orWhere('customer_organization_snapshot', 'like', "%{$search}%")
                    ->orWhere('service_name_snapshot', 'like', "%{$search}%")
                    ->orWhereHas('inquiry', function ($inqQuery) use ($search): void {
                        $inqQuery->where('reference_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('quotation', function ($qtnQuery) use ($search): void {
                        $qtnQuery->where('quotation_number', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Order $order) => $this->transformOrderSummary($order))
            ->values();

        $countsByStatus = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $countsByPayment = Order::query()
            ->selectRaw('payment_status, COUNT(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status')
            ->all();

        $renewalDueCount = Order::query()
            ->whereNotNull('next_renewal_date')
            ->where('status', '!=', Order::STATUS_DIBATALKAN)
            ->whereDate('next_renewal_date', '<=', now()->addDays(30)->toDateString())
            ->count();

        $summary = [
            'all' => array_sum($countsByStatus),
            'baru' => (int) ($countsByStatus[Order::STATUS_BARU] ?? 0),
            'dikonfirmasi' => (int) ($countsByStatus[Order::STATUS_DIKONFIRMASI] ?? 0),
            'diproses' => (int) ($countsByStatus[Order::STATUS_DIPROSES] ?? 0),
            'selesai' => (int) ($countsByStatus[Order::STATUS_SELESAI] ?? 0),
            'dibatalkan' => (int) ($countsByStatus[Order::STATUS_DIBATALKAN] ?? 0),
            'belum_dibayar' => (int) ($countsByPayment[Order::PAYMENT_BELUM_DIBAYAR] ?? 0),
            'dibayar_sebagian' => (int) ($countsByPayment[Order::PAYMENT_DIBAYAR_SEBAGIAN] ?? 0),
            'lunas' => (int) ($countsByPayment[Order::PAYMENT_LUNAS] ?? 0),
            'renewal_due' => $renewalDueCount,
        ];

        $approvedQuotations = Quotation::query()
            ->where('status', Quotation::STATUS_DISETUJUI)
            ->whereDoesntHave('order')
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (Quotation $qtn) => [
                'id' => $qtn->id,
                'quotation_number' => $qtn->quotation_number,
                'inquiry_id' => $qtn->inquiry_id,
                'customer_name' => $qtn->customer_name_snapshot,
                'organization_name' => $qtn->customer_organization_snapshot,
                'service_name' => $qtn->service_name_snapshot,
                'total' => (int) $qtn->total,
                'formatted_total' => Quotation::formatCurrency($qtn->total),
            ])
            ->values();

        return Inertia::render('admin/Orders/Index', [
            'orders' => $orders,
            'summary' => $summary,
            'statusOptions' => $this->statusOptions(),
            'paymentStatusOptions' => $this->paymentStatusOptions(),
            'approvedQuotations' => $approvedQuotations,
            'filters' => [
                'status' => $statusFilter,
                'payment_status' => $paymentFilter,
                'renewal' => $renewalFilter,
                'search' => $search,
            ],
        ]);
    }

    public function create(Request $request): InertiaResponse
    {
        $selectedInquiryId = $request->integer('inquiry_id') ?: null;
        $selectedQuotationId = $request->integer('quotation_id') ?: null;
        $renewFromOrderId = $request->integer('renew_from') ?: null;

        $eligibleInquiries = Inquiry::query()
            ->with(['customer', 'service.activeWorkflow.stages', 'service.primaryPricing'])
            ->where('status', '!=', Inquiry::STATUS_DITUTUP)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Inquiry $inquiry): array {
                $activeWorkflow = $inquiry->service?->activeWorkflow;
                $primaryPricing = $inquiry->service?->primaryPricing;

                return [
                    'id' => $inquiry->id,
                    'reference_number' => $inquiry->reference_number,
                    'service_id' => $inquiry->service_id,
                    'service_name' => $inquiry->service_name_snapshot,
                    'customer_id' => $inquiry->customer_id,
                    'customer_name' => $inquiry->customer?->name ?? $inquiry->submitted_name,
                    'organization_name' => $inquiry->customer?->organization_name ?? $inquiry->submitted_organization_name,
                    'whatsapp' => $inquiry->customer?->whatsapp ?? $inquiry->submitted_whatsapp,
                    'email' => $inquiry->customer?->email ?? $inquiry->submitted_email,
                    'address' => $inquiry->customer?->address ?? $inquiry->submitted_address,
                    'status_label' => $inquiry->status_label,
                    'default_price' => (int) ($primaryPricing?->amount ?? 0),
                    'active_workflow' => $activeWorkflow ? [
                        'id' => $activeWorkflow->id,
                        'version_label' => $activeWorkflow->version_label,
                        'stages_count' => $activeWorkflow->stages->count(),
                        'stages' => $activeWorkflow->stages->map(fn ($stage) => [
                            'name' => $stage->name,
                            'estimated_days' => $stage->estimated_days,
                        ])->values()->all(),
                    ] : null,
                ];
            })
            ->values();

        $approvedQuotations = Quotation::query()
            ->with(['inquiry.service.activeWorkflow.stages'])
            ->where('status', Quotation::STATUS_DISETUJUI)
            ->whereDoesntHave('order')
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Quotation $qtn): array {
                $activeWorkflow = $qtn->inquiry?->service?->activeWorkflow;

                return [
                    'id' => $qtn->id,
                    'quotation_number' => $qtn->quotation_number,
                    'inquiry_id' => $qtn->inquiry_id,
                    'inquiry_reference' => $qtn->inquiry?->reference_number,
                    'customer_name' => $qtn->customer_name_snapshot,
                    'organization_name' => $qtn->customer_organization_snapshot,
                    'service_name' => $qtn->service_name_snapshot,
                    'total' => (int) $qtn->total,
                    'formatted_total' => Quotation::formatCurrency($qtn->total),
                    'notes' => $qtn->notes,
                    'active_workflow_version' => $activeWorkflow?->version_label,
                ];
            })
            ->values();

        $renewableOrders = Order::query()
            ->where('status', '!=', Order::STATUS_DIBATALKAN)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Order $ord) => [
                'id' => $ord->id,
                'order_number' => $ord->order_number,
                'inquiry_id' => $ord->inquiry_id,
                'customer_name' => $ord->customer_name_snapshot,
                'organization_name' => $ord->customer_organization_snapshot,
                'service_name' => $ord->service_name_snapshot,
                'total_amount' => (int) $ord->total_amount,
                'formatted_total' => Order::formatCurrency($ord->total_amount),
                'service_period_end' => $ord->service_period_end?->toDateString(),
                'next_renewal_date' => $ord->next_renewal_date?->toDateString(),
            ])
            ->values();

        return Inertia::render('admin/Orders/Create', [
            'eligibleInquiries' => $eligibleInquiries,
            'approvedQuotations' => $approvedQuotations,
            'renewableOrders' => $renewableOrders,
            'selectedInquiryId' => $selectedInquiryId,
            'selectedQuotationId' => $selectedQuotationId,
            'renewFromOrderId' => $renewFromOrderId,
            'initialStatusOptions' => [
                ['value' => Order::STATUS_BARU, 'label' => 'Baru'],
                ['value' => Order::STATUS_DIKONFIRMASI, 'label' => 'Dikonfirmasi'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_type' => ['nullable', 'string', Rule::in(['inquiry', 'quotation', 'renewal'])],
            'inquiry_id' => ['nullable', 'integer', 'exists:inquiries,id'],
            'quotation_id' => ['nullable', 'integer', 'exists:quotations,id'],
            'previous_order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'status' => ['nullable', 'string', Rule::in([Order::STATUS_BARU, Order::STATUS_DIKONFIRMASI])],
            'total_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'service_period_start' => ['nullable', 'date'],
            'service_period_end' => ['nullable', 'date', 'after_or_equal:service_period_start'],
            'next_renewal_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $quotation = null;
        $previousOrder = null;
        $inquiry = null;

        if (! empty($validated['quotation_id'])) {
            $quotation = Quotation::with('inquiry')->findOrFail($validated['quotation_id']);
            $inquiry = ! empty($validated['inquiry_id'])
                ? Inquiry::findOrFail($validated['inquiry_id'])
                : $quotation->inquiry;
        } elseif (! empty($validated['previous_order_id'])) {
            $previousOrder = Order::with('inquiry')->findOrFail($validated['previous_order_id']);
            if ($previousOrder->status === Order::STATUS_DIBATALKAN) {
                throw ValidationException::withMessages([
                    'previous_order_id' => 'Pesanan yang dibatalkan tidak dapat diperpanjang.',
                ]);
            }

            $inquiry = ! empty($validated['inquiry_id'])
                ? Inquiry::findOrFail($validated['inquiry_id'])
                : $previousOrder->inquiry;
        } elseif (! empty($validated['inquiry_id'])) {
            $inquiry = Inquiry::findOrFail($validated['inquiry_id']);
        }

        if (! $inquiry) {
            throw ValidationException::withMessages([
                'inquiry_id' => 'Pilih sumber permintaan, penawaran disetujui, atau pesanan sebelumnya untuk membuat pesanan.',
            ]);
        }

        if ($quotation === null && $previousOrder === null && $inquiry->status === Inquiry::STATUS_DITUTUP) {
            throw ValidationException::withMessages([
                'inquiry_id' => 'Permintaan layanan berstatus Ditutup tidak dapat dijadikan pesanan baru.',
            ]);
        }

        $attributes = [
            'status' => $validated['status'] ?? Order::STATUS_BARU,
            'service_period_start' => $validated['service_period_start'] ?? null,
            'service_period_end' => $validated['service_period_end'] ?? null,
            'next_renewal_date' => $validated['next_renewal_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];

        if ($quotation === null) {
            $attributes['total_amount'] = array_key_exists('total_amount', $validated) && $validated['total_amount'] !== null
                ? (int) $validated['total_amount']
                : ($previousOrder !== null ? (int) $previousOrder->total_amount : 0);
        } elseif (array_key_exists('total_amount', $validated) && $validated['total_amount'] !== null) {
            $attributes['total_amount'] = (int) $validated['total_amount'];
        }

        $order = Order::createFromSource(
            $inquiry,
            $attributes,
            $quotation,
            $previousOrder,
            $request->user()
        );

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat dengan alur kerja {$order->workflow_version_label_snapshot}.");
    }

    public function show(Order $order): InertiaResponse
    {
        $order->load([
            'inquiry:id,reference_number,status,service_name_snapshot,message,drive_url',
            'quotation:id,quotation_number,revision_number,status,total',
            'customer:id,customer_code,name,organization_name,whatsapp,email',
            'service:id,code,name,slug',
            'workflow:id,name,version,version_label',
            'previousOrder:id,order_number,status,service_period_start,service_period_end',
            'renewals:id,previous_order_id,order_number,status,total_amount,created_at',
            'stages.completedByUser:id,name',
            'stageHistories.actor:id,name',
            'payments.recorder:id,name',
            'creator:id,name',
            'updater:id,name',
        ]);

        return Inertia::render('admin/Orders/Show', [
            'order' => $this->transformOrderDetail($order),
            'statusOptions' => $this->statusOptions(),
            'paymentStatusOptions' => $this->paymentStatusOptions(),
            'paymentMethodOptions' => $this->paymentMethodOptions(),
            'paymentTypeOptions' => $this->paymentTypeOptions(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === Order::STATUS_DIBATALKAN) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', 'Pesanan yang telah dibatalkan tidak dapat diubah detailnya.');
        }

        $validated = $request->validate([
            'total_amount' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'service_period_start' => ['nullable', 'date'],
            'service_period_end' => ['nullable', 'date', 'after_or_equal:service_period_start'],
            'next_renewal_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $newTotal = (int) $validated['total_amount'];
        if ($newTotal < (int) $order->paid_amount) {
            throw ValidationException::withMessages([
                'total_amount' => 'Total nilai pesanan tidak boleh lebih kecil dari nominal yang sudah dibayarkan (' . Order::formatCurrency($order->paid_amount) . ').',
            ]);
        }

        $paymentStatus = $this->resolvePaymentStatus($newTotal, (int) $order->paid_amount);

        $order->update([
            'total_amount' => $newTotal,
            'payment_status' => $paymentStatus,
            'service_period_start' => $validated['service_period_start'] ?? null,
            'service_period_end' => $validated['service_period_end'] ?? null,
            'next_renewal_date' => $validated['next_renewal_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Detail pesanan {$order->order_number} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Order::statusLabels()))],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
            'status_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $validated['status'];

        if ($order->status === Order::STATUS_DIBATALKAN && $newStatus !== Order::STATUS_DIBATALKAN) {
            throw ValidationException::withMessages([
                'status' => 'Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali. Buat pesanan baru jika diperlukan.',
            ]);
        }

        if ($newStatus === Order::STATUS_DIBATALKAN && trim((string) ($validated['cancellation_reason'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan wajib diisi saat membatalkan pesanan.',
            ]);
        }

        if ($newStatus === $order->status) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('success', 'Status pesanan tidak berubah.');
        }

        DB::transaction(function () use ($request, $order, $validated, $newStatus): void {
            $oldStatus = $order->status;
            $updates = [
                'status' => $newStatus,
                'updated_by' => $request->user()?->id,
            ];

            if ($newStatus === Order::STATUS_DIKONFIRMASI && $order->confirmed_at === null) {
                $updates['confirmed_at'] = now();
            }

            if ($newStatus === Order::STATUS_DIPROSES && $order->confirmed_at === null) {
                $updates['confirmed_at'] = now();
            }

            if ($newStatus === Order::STATUS_SELESAI) {
                $updates['confirmed_at'] = $order->confirmed_at ?? now();
                $updates['completed_at'] = $order->completed_at ?? now();
            }

            if ($newStatus === Order::STATUS_DIBATALKAN) {
                $updates['cancelled_at'] = now();
                $updates['cancellation_reason'] = trim((string) $validated['cancellation_reason']);
            }

            $order->update($updates);

            $note = trim((string) ($validated['status_note'] ?? ''));
            if ($note === '') {
                $note = $newStatus === Order::STATUS_DIBATALKAN
                    ? 'Pesanan dibatalkan: ' . trim((string) $validated['cancellation_reason'])
                    : 'Status pesanan diubah dari ' . Order::statusLabel($oldStatus) . ' menjadi ' . Order::statusLabel($newStatus) . '.';
            }

            OrderStageHistory::create([
                'order_id' => $order->id,
                'order_stage_id' => null,
                'stage_name_snapshot' => null,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'note' => $note,
                'changed_by' => $request->user()?->id,
                'changed_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan diperbarui menjadi ' . Order::statusLabel($newStatus) . '.');
    }

    public function completeStage(Request $request, Order $order, OrderStage $stage): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $order->completeStage($stage, $request->user(), $validated['note'] ?? null);

        $freshOrder = $order->fresh();
        $message = $freshOrder?->status === Order::STATUS_SELESAI
            ? "Tahap \"{$stage->name}\" selesai dan seluruh pesanan {$order->order_number} kini berstatus Selesai."
            : "Tahap \"{$stage->name}\" ditandai selesai.";

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', $message);
    }

    public function destroy(Order $order): RedirectResponse
    {
        if (! in_array($order->status, [Order::STATUS_BARU, Order::STATUS_DIBATALKAN], true) || (int) $order->paid_amount > 0) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', 'Pesanan yang sedang diproses, selesai, atau memiliki catatan pembayaran tidak dapat dihapus.');
        }

        $number = $order->order_number;
        $order->delete();

        return redirect()
            ->route('admin.orders.index')
            ->with('success', "Pesanan {$number} berhasil dihapus.");
    }

    private function resolvePaymentStatus(int $totalAmount, int $paidAmount): string
    {
        if ($totalAmount === 0 || $paidAmount >= $totalAmount) {
            return Order::PAYMENT_LUNAS;
        }

        if ($paidAmount > 0) {
            return Order::PAYMENT_DIBAYAR_SEBAGIAN;
        }

        return Order::PAYMENT_BELUM_DIBAYAR;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        $options = [];
        foreach (Order::statusLabels() as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function paymentStatusOptions(): array
    {
        $options = [];
        foreach (Order::paymentStatusLabels() as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function transformOrderSummary(Order $order): array
    {
        $totalStages = (int) ($order->stages_count ?? $order->stages->count());
        $completedStages = (int) ($order->completed_stages_count ?? 0);
        $progressPercent = $totalStages > 0
            ? (int) round(($completedStages / $totalStages) * 100)
            : ($order->status === Order::STATUS_SELESAI ? 100 : 0);

        $activeStage = $order->relationLoaded('stages')
            ? $order->stages->firstWhere('status', OrderStage::STATUS_IN_PROGRESS)
            : null;

        $isRenewalDueSoon = $order->next_renewal_date !== null
            && $order->status !== Order::STATUS_DIBATALKAN
            && $order->next_renewal_date->lte(now()->addDays(30));

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'inquiry_id' => $order->inquiry_id,
            'inquiry_reference' => $order->inquiry?->reference_number,
            'quotation_id' => $order->quotation_id,
            'quotation_number' => $order->quotation?->quotation_number,
            'previous_order_id' => $order->previous_order_id,
            'previous_order_number' => $order->previousOrder?->order_number,
            'customer_id' => $order->customer_id,
            'customer_code' => $order->customer?->customer_code,
            'customer_name' => $order->customer_name_snapshot,
            'customer_organization' => $order->customer_organization_snapshot,
            'service_name' => $order->service_name_snapshot,
            'workflow_version' => $order->workflow_version_label_snapshot,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->payment_status_label,
            'total_amount' => (int) $order->total_amount,
            'paid_amount' => (int) $order->paid_amount,
            'remaining_amount' => $order->remaining_amount,
            'formatted_total' => Order::formatCurrency($order->total_amount),
            'formatted_paid' => Order::formatCurrency($order->paid_amount),
            'formatted_remaining' => Order::formatCurrency($order->remaining_amount),
            'total_stages_count' => $totalStages,
            'completed_stages_count' => $completedStages,
            'progress_percent' => $progressPercent,
            'active_stage_name' => $activeStage?->name,
            'service_period_start' => $order->service_period_start?->toDateString(),
            'service_period_end' => $order->service_period_end?->toDateString(),
            'next_renewal_date' => $order->next_renewal_date?->toDateString(),
            'is_renewal_due_soon' => $isRenewalDueSoon,
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformOrderDetail(Order $order): array
    {
        $summary = $this->transformOrderSummary($order);
        $totalStages = $order->stages->count();
        $completedStages = $order->stages->where('status', OrderStage::STATUS_COMPLETED)->count();
        $progressPercent = $totalStages > 0
            ? (int) round(($completedStages / $totalStages) * 100)
            : ($order->status === Order::STATUS_SELESAI ? 100 : 0);

        return [
            ...$summary,
            'total_stages_count' => $totalStages,
            'completed_stages_count' => $completedStages,
            'progress_percent' => $progressPercent,
            'customer_whatsapp' => $order->customer_whatsapp_snapshot,
            'customer_email' => $order->customer_email_snapshot,
            'customer_address' => $order->customer_address_snapshot,
            'notes' => $order->notes,
            'cancellation_reason' => $order->cancellation_reason,
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
            'completed_at' => $order->completed_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'creator_name' => $order->creator?->name,
            'updater_name' => $order->updater?->name,
            'inquiry' => $order->inquiry ? [
                'id' => $order->inquiry->id,
                'reference_number' => $order->inquiry->reference_number,
                'status' => $order->inquiry->status,
                'status_label' => $order->inquiry->status_label,
                'service_name' => $order->inquiry->service_name_snapshot,
                'message' => $order->inquiry->message,
                'drive_url' => $order->inquiry->drive_url,
            ] : null,
            'quotation' => $order->quotation ? [
                'id' => $order->quotation->id,
                'quotation_number' => $order->quotation->quotation_number,
                'revision_number' => $order->quotation->revision_number,
                'status' => $order->quotation->status,
                'status_label' => $order->quotation->status_label,
                'formatted_total' => Quotation::formatCurrency($order->quotation->total),
            ] : null,
            'previous_order' => $order->previousOrder ? [
                'id' => $order->previousOrder->id,
                'order_number' => $order->previousOrder->order_number,
                'status_label' => $order->previousOrder->status_label,
                'service_period_start' => $order->previousOrder->service_period_start?->toDateString(),
                'service_period_end' => $order->previousOrder->service_period_end?->toDateString(),
            ] : null,
            'renewals' => $order->renewals->map(fn (Order $ren) => [
                'id' => $ren->id,
                'order_number' => $ren->order_number,
                'status' => $ren->status,
                'status_label' => $ren->status_label,
                'formatted_total' => Order::formatCurrency($ren->total_amount),
                'created_at' => $ren->created_at?->toIso8601String(),
            ])->values()->all(),
            'stages' => $order->stages->map(fn (OrderStage $stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
                'description' => $stage->description,
                'estimated_days' => $stage->estimated_days,
                'sort_order' => (int) $stage->sort_order,
                'is_start' => (bool) $stage->is_start,
                'is_final' => (bool) $stage->is_final,
                'status' => $stage->status,
                'started_at' => $stage->started_at?->toIso8601String(),
                'completed_at' => $stage->completed_at?->toIso8601String(),
                'completed_by_name' => $stage->completedByUser?->name,
                'notes' => $stage->notes,
            ])->values()->all(),
            'stage_histories' => $order->stageHistories->map(fn (OrderStageHistory $history) => [
                'id' => $history->id,
                'stage_name' => $history->stage_name_snapshot,
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'note' => $history->note,
                'actor_name' => $history->actor?->name ?? 'Sistem',
                'changed_at' => $history->changed_at?->toIso8601String(),
            ])->values()->all(),

            'payments' => $order->payments->map(fn (OrderPayment $payment) => [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'payment_date' => $payment->payment_date?->toDateString(),
                'amount' => (int) $payment->amount,
                'formatted_amount' => Order::formatCurrency($payment->amount),
                'payment_method' => $payment->payment_method,
                'payment_method_label' => $payment->payment_method_label,
                'payment_type' => $payment->payment_type,
                'payment_type_label' => $payment->payment_type_label,
                'reference_note' => $payment->reference_note,
                'notes' => $payment->notes,
                'recorder_name' => $payment->recorder?->name ?? 'Sistem',
                'created_at' => $payment->created_at?->toIso8601String(),
            ])->values()->all(),
        ];

        
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function paymentMethodOptions(): array
    {
        $options = [];
        foreach (OrderPayment::paymentMethodLabels() as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function paymentTypeOptions(): array
    {
        $options = [];
        foreach (OrderPayment::paymentTypeLabels() as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }
}