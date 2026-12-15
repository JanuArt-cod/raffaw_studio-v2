<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SiteSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminQuotationController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Quotation::query()
            ->with(['inquiry:id,reference_number,status', 'customer:id,customer_code,name,organization_name'])
            ->withCount('items');

        if ($statusFilter !== '' && array_key_exists($statusFilter, Quotation::statusLabels())) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('quotation_number', 'like', "%{$search}%")
                    ->orWhere('customer_name_snapshot', 'like', "%{$search}%")
                    ->orWhere('customer_organization_snapshot', 'like', "%{$search}%")
                    ->orWhere('service_name_snapshot', 'like', "%{$search}%")
                    ->orWhereHas('inquiry', function ($inqQuery) use ($search) {
                        $inqQuery->where('reference_number', 'like', "%{$search}%");
                    });
            });
        }

        $quotations = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Quotation $quotation) => $this->transformQuotationSummary($quotation))
            ->values();

        $countsByStatus = Quotation::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $summary = [
            'all' => array_sum($countsByStatus),
            'draft' => (int) ($countsByStatus[Quotation::STATUS_DRAFT] ?? 0),
            'dikirim' => (int) ($countsByStatus[Quotation::STATUS_DIKIRIM] ?? 0),
            'disetujui' => (int) ($countsByStatus[Quotation::STATUS_DISETUJUI] ?? 0),
            'ditolak' => (int) ($countsByStatus[Quotation::STATUS_DITOLAK] ?? 0),
            'kedaluwarsa' => (int) ($countsByStatus[Quotation::STATUS_KEDALUWARSA] ?? 0),
            'dibatalkan' => (int) ($countsByStatus[Quotation::STATUS_DIBATALKAN] ?? 0),
        ];

        $eligibleInquiries = Inquiry::query()
            ->where('status', '!=', Inquiry::STATUS_DITUTUP)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Inquiry $inquiry) => [
                'id' => $inquiry->id,
                'reference_number' => $inquiry->reference_number,
                'service_name' => $inquiry->service_name_snapshot,
                'customer_name' => $inquiry->submitted_name,
                'organization_name' => $inquiry->submitted_organization_name,
                'status_label' => $inquiry->status_label,
            ])
            ->values();

        return Inertia::render('admin/Quotations/Index', [
            'quotations' => $quotations,
            'summary' => $summary,
            'statusOptions' => $this->statusOptions(),
            'eligibleInquiries' => $eligibleInquiries,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
        ]);
    }

    public function create(Request $request): InertiaResponse
    {
        $selectedInquiryId = $request->integer('inquiry_id') ?: null;

        $eligibleInquiries = Inquiry::query()
            ->with(['customer', 'service.primaryPricing'])
            ->where('status', '!=', Inquiry::STATUS_DITUTUP)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Inquiry $inquiry) {
                $primaryPricing = $inquiry->service?->primaryPricing;

                return [
                    'id' => $inquiry->id,
                    'reference_number' => $inquiry->reference_number,
                    'service_name' => $inquiry->service_name_snapshot,
                    'customer_id' => $inquiry->customer_id,
                    'customer_name' => $inquiry->customer?->name ?? $inquiry->submitted_name,
                    'organization_name' => $inquiry->customer?->organization_name ?? $inquiry->submitted_organization_name,
                    'whatsapp' => $inquiry->customer?->whatsapp ?? $inquiry->submitted_whatsapp,
                    'email' => $inquiry->customer?->email ?? $inquiry->submitted_email,
                    'address' => $inquiry->customer?->address ?? $inquiry->submitted_address,
                    'message' => $inquiry->message,
                    'default_price' => $primaryPricing?->amount ?? 0,
                    'pricing_label' => $primaryPricing?->label ?? 'Paket Layanan',
                ];
            })
            ->values();

        return Inertia::render('admin/Quotations/Form', [
            'mode' => 'create',
            'quotation' => null,
            'selectedInquiryId' => $selectedInquiryId,
            'eligibleInquiries' => $eligibleInquiries,
            'defaultIssuedAt' => now()->toDateString(),
            'defaultValidUntil' => now()->addDays(14)->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuotationPayload($request, true);

        $inquiry = Inquiry::with('customer')->findOrFail($validated['inquiry_id']);

        if ($inquiry->status === Inquiry::STATUS_DITUTUP) {
            throw ValidationException::withMessages([
                'inquiry_id' => 'Inquiry berstatus Ditutup tidak dapat dibuatkan penawaran harga.',
            ]);
        }

        $action = $validated['action'] ?? 'save_draft';
        $initialStatus = $action === 'mark_sent'
            ? Quotation::STATUS_DIKIRIM
            : Quotation::STATUS_DRAFT;

        $quotation = DB::transaction(function () use ($request, $validated, $inquiry, $initialStatus) {
            $customer = $inquiry->customer;

            $quotation = Quotation::create([
                'quotation_number' => Quotation::generateNextQuotationNumber(),
                'inquiry_id' => $inquiry->id,
                'customer_id' => $customer?->id,
                'parent_quotation_id' => null,
                'revision_number' => 1,
                'service_name_snapshot' => $inquiry->service_name_snapshot,
                'customer_name_snapshot' => $customer?->name ?? $inquiry->submitted_name,
                'customer_organization_snapshot' => $customer?->organization_name ?? $inquiry->submitted_organization_name,
                'customer_whatsapp_snapshot' => $customer?->whatsapp ?? $inquiry->submitted_whatsapp,
                'customer_email_snapshot' => $customer?->email ?? $inquiry->submitted_email,
                'customer_address_snapshot' => $customer?->address ?? $inquiry->submitted_address,
                'status' => $initialStatus,
                'issued_at' => $validated['issued_at'] ?? now()->toDateString(),
                'valid_until' => $validated['valid_until'] ?? now()->addDays(14)->toDateString(),
                'subtotal' => 0,
                'total' => 0,
                'notes' => $validated['notes'] ?? null,
                'terms_notes' => $validated['terms_notes'] ?? null,
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
                'sent_at' => $initialStatus === Quotation::STATUS_DIKIRIM ? now() : null,
            ]);

            $this->syncQuotationItems($quotation, $validated['items']);

            return $quotation;
        });

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', "Penawaran {$quotation->quotation_number} berhasil dibuat.");
    }

    public function show(Quotation $quotation): InertiaResponse
    {
        $quotation->load([
            'inquiry:id,reference_number,status,service_name_snapshot,message,drive_url',
            'customer:id,customer_code,name,organization_name,whatsapp,email',
            'parentQuotation:id,quotation_number,revision_number,status',
            'revisions:id,parent_quotation_id,quotation_number,revision_number,status,total,created_at',
            'order:id,quotation_id,order_number,status,payment_status,total_amount,created_at',
            'items',
            'creator:id,name',
            'updater:id,name',
        ]);

        return Inertia::render('admin/Quotations/Show', [
            'quotation' => $this->transformQuotationDetail($quotation),
            'statusOptions' => $this->statusOptions(),
            'studioSettings' => SiteSetting::allAsMap(),
        ]);
    }

    public function edit(Quotation $quotation): InertiaResponse|RedirectResponse
    {
        if (! $quotation->isEditable()) {
            return redirect()
                ->route('admin.quotations.show', $quotation)
                ->with('error', 'Penawaran yang sudah dikirim atau diproses tidak dapat diedit langsung. Gunakan fitur Buat Revisi.');
        }

        $quotation->load(['inquiry', 'items']);

        return Inertia::render('admin/Quotations/Form', [
            'mode' => 'edit',
            'quotation' => $this->transformQuotationDetail($quotation),
            'selectedInquiryId' => $quotation->inquiry_id,
            'eligibleInquiries' => [],
            'defaultIssuedAt' => $quotation->issued_at?->toDateString() ?? now()->toDateString(),
            'defaultValidUntil' => $quotation->valid_until?->toDateString() ?? now()->addDays(14)->toDateString(),
        ]);
    }

    public function update(Request $request, Quotation $quotation): RedirectResponse
    {
        if (! $quotation->isEditable()) {
            return redirect()
                ->route('admin.quotations.show', $quotation)
                ->with('error', 'Penawaran non-draft bersifat terkunci dan tidak dapat diubah langsung.');
        }

        $validated = $this->validateQuotationPayload($request, false);
        $action = $validated['action'] ?? 'save_draft';
        $nextStatus = $action === 'mark_sent'
            ? Quotation::STATUS_DIKIRIM
            : Quotation::STATUS_DRAFT;

        DB::transaction(function () use ($request, $quotation, $validated, $nextStatus) {
            $quotation->update([
                'status' => $nextStatus,
                'issued_at' => $validated['issued_at'] ?? $quotation->issued_at?->toDateString() ?? now()->toDateString(),
                'valid_until' => $validated['valid_until'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'terms_notes' => $validated['terms_notes'] ?? null,
                'updated_by' => $request->user()?->id,
                'sent_at' => $nextStatus === Quotation::STATUS_DIKIRIM ? ($quotation->sent_at ?? now()) : null,
            ]);

            $this->syncQuotationItems($quotation, $validated['items']);
        });

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', "Penawaran {$quotation->quotation_number} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Quotation::statusLabels()))],
            'status_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $validated['status'];

        if (
            in_array($quotation->status, [Quotation::STATUS_DISETUJUI, Quotation::STATUS_DIBATALKAN], true)
            && $newStatus === Quotation::STATUS_DRAFT
        ) {
            throw ValidationException::withMessages([
                'status' => 'Penawaran yang sudah disetujui atau dibatalkan tidak dapat dikembalikan ke Draft.',
            ]);
        }

        if (
            in_array($newStatus, [Quotation::STATUS_DIKIRIM, Quotation::STATUS_DISETUJUI], true)
            && $quotation->items()->count() === 0
        ) {
            throw ValidationException::withMessages([
                'status' => 'Penawaran harus memiliki minimal 1 item rincian sebelum dikirim atau disetujui.',
            ]);
        }

        $updates = [
            'status' => $newStatus,
            'status_note' => $validated['status_note'] ?? $quotation->status_note,
            'updated_by' => $request->user()?->id,
        ];

        if ($newStatus === Quotation::STATUS_DIKIRIM && $quotation->sent_at === null) {
            $updates['sent_at'] = now();
        }

        if ($newStatus === Quotation::STATUS_DISETUJUI && $quotation->approved_at === null) {
            $updates['approved_at'] = now();
        }

        $quotation->update($updates);

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', 'Status penawaran diperbarui menjadi ' . Quotation::statusLabel($newStatus) . '.');
    }

    public function revise(Request $request, Quotation $quotation): RedirectResponse
    {
        if (! $quotation->canCreateRevision()) {
            return redirect()
                ->route('admin.quotations.show', $quotation)
                ->with('error', 'Revisi hanya dapat dibuat dari penawaran berstatus Dikirim, Ditolak, atau Kedaluwarsa.');
        }

        $quotation->load('items');
        $rootQuotation = $quotation->parentQuotation ?? $quotation;

        $revision = DB::transaction(function () use ($request, $quotation, $rootQuotation) {
            $nextNumberMeta = Quotation::generateNextRevisionNumber($rootQuotation);

            $newQuotation = Quotation::create([
                'quotation_number' => $nextNumberMeta['quotation_number'],
                'inquiry_id' => $quotation->inquiry_id,
                'customer_id' => $quotation->customer_id,
                'parent_quotation_id' => $rootQuotation->id,
                'revision_number' => $nextNumberMeta['revision_number'],
                'service_name_snapshot' => $quotation->service_name_snapshot,
                'customer_name_snapshot' => $quotation->customer_name_snapshot,
                'customer_organization_snapshot' => $quotation->customer_organization_snapshot,
                'customer_whatsapp_snapshot' => $quotation->customer_whatsapp_snapshot,
                'customer_email_snapshot' => $quotation->customer_email_snapshot,
                'customer_address_snapshot' => $quotation->customer_address_snapshot,
                'status' => Quotation::STATUS_DRAFT,
                'issued_at' => now()->toDateString(),
                'valid_until' => now()->addDays(14)->toDateString(),
                'subtotal' => 0,
                'total' => 0,
                'notes' => $quotation->notes,
                'terms_notes' => $quotation->terms_notes,
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            foreach ($quotation->items as $index => $item) {
                QuotationItem::create([
                    'quotation_id' => $newQuotation->id,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'unit_label' => $item->unit_label,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'sort_order' => $index + 1,
                ]);
            }

            $newQuotation->recalculateTotals();

            return $newQuotation;
        });

        return redirect()
            ->route('admin.quotations.edit', $revision)
            ->with('success', "Draft revisi {$revision->quotation_number} berhasil dibuat dari {$quotation->quotation_number}.");
    }

    public function pdf(Request $request, Quotation $quotation): Response
    {
        $quotation->load(['inquiry', 'customer', 'items']);
        $studioSettings = SiteSetting::allAsMap();

        $pdf = Pdf::loadView('pdf.quotation', [
            'quotation' => $quotation,
            'studioSettings' => $studioSettings,
        ])->setPaper('a4', 'portrait');

        $filename = strtolower($quotation->quotation_number) . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        if (! $quotation->isEditable()) {
            return redirect()
                ->route('admin.quotations.show', $quotation)
                ->with('error', 'Hanya penawaran berstatus Draft yang dapat dihapus. Ubah status menjadi Dibatalkan jika penawaran sudah terbit.');
        }

        $number = $quotation->quotation_number;
        $quotation->delete();

        return redirect()
            ->route('admin.quotations.index')
            ->with('success', "Draft penawaran {$number} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuotationPayload(Request $request, bool $requireInquiry): array
    {
        $rules = [
            'issued_at' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'terms_notes' => ['nullable', 'string', 'max:3000'],
            'action' => ['nullable', 'string', Rule::in(['save_draft', 'mark_sent'])],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.item_name' => ['required', 'string', 'max:180'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.unit_label' => ['nullable', 'string', 'max:40'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:100000000000'],
        ];

        if ($requireInquiry) {
            $rules['inquiry_id'] = ['required', 'integer', 'exists:inquiries,id'];
        }

        return $request->validate($rules);
    }

    /**
     * @param array<int, array<string, mixed>> $itemsPayload
     */
    private function syncQuotationItems(Quotation $quotation, array $itemsPayload): void
    {
        $quotation->items()->delete();

        foreach (array_values($itemsPayload) as $index => $row) {
            $quantity = max(1, (int) $row['quantity']);
            $unitPrice = max(0, (int) $row['unit_price']);
            $unitLabel = trim((string) ($row['unit_label'] ?? ''));

            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'item_name' => trim((string) $row['item_name']),
                'description' => isset($row['description']) && trim((string) $row['description']) !== ''
                    ? trim((string) $row['description'])
                    : null,
                'unit_label' => $unitLabel !== '' ? $unitLabel : 'Paket',
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $quantity * $unitPrice,
                'sort_order' => $index + 1,
            ]);
        }

        $quotation->recalculateTotals();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        $options = [];
        foreach (Quotation::statusLabels() as $value => $label) {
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
    private function transformQuotationSummary(Quotation $quotation): array
    {
        return [
            'id' => $quotation->id,
            'quotation_number' => $quotation->quotation_number,
            'revision_number' => $quotation->revision_number,
            'inquiry_id' => $quotation->inquiry_id,
            'inquiry_reference' => $quotation->inquiry?->reference_number,
            'customer_id' => $quotation->customer_id,
            'customer_code' => $quotation->customer?->customer_code,
            'customer_name' => $quotation->customer_name_snapshot,
            'customer_organization' => $quotation->customer_organization_snapshot,
            'service_name' => $quotation->service_name_snapshot,
            'status' => $quotation->status,
            'status_label' => $quotation->status_label,
            'items_count' => (int) ($quotation->items_count ?? 0),
            'subtotal' => (int) $quotation->subtotal,
            'total' => (int) $quotation->total,
            'formatted_total' => Quotation::formatCurrency($quotation->total),
            'issued_at' => $quotation->issued_at?->toDateString(),
            'valid_until' => $quotation->valid_until?->toDateString(),
            'is_editable' => $quotation->isEditable(),
            'can_create_revision' => $quotation->canCreateRevision(),
            'can_convert_to_order' => $quotation->canConvertToOrder(),
            'created_at' => $quotation->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformQuotationDetail(Quotation $quotation): array
    {
        return [
            ...$this->transformQuotationSummary($quotation),
            'customer_whatsapp' => $quotation->customer_whatsapp_snapshot,
            'customer_email' => $quotation->customer_email_snapshot,
            'customer_address' => $quotation->customer_address_snapshot,
            'notes' => $quotation->notes,
            'terms_notes' => $quotation->terms_notes,
            'status_note' => $quotation->status_note,
            'sent_at' => $quotation->sent_at?->toIso8601String(),
            'approved_at' => $quotation->approved_at?->toIso8601String(),
            'creator_name' => $quotation->creator?->name,
            'updater_name' => $quotation->updater?->name,
            'inquiry' => $quotation->inquiry ? [
                'id' => $quotation->inquiry->id,
                'reference_number' => $quotation->inquiry->reference_number,
                'status' => $quotation->inquiry->status,
                'status_label' => $quotation->inquiry->status_label,
                'service_name' => $quotation->inquiry->service_name_snapshot,
                'message' => $quotation->inquiry->message,
                'drive_url' => $quotation->inquiry->drive_url,
            ] : null,
            'parent_quotation' => $quotation->parentQuotation ? [
                'id' => $quotation->parentQuotation->id,
                'quotation_number' => $quotation->parentQuotation->quotation_number,
                'revision_number' => $quotation->parentQuotation->revision_number,
                'status_label' => $quotation->parentQuotation->status_label,
            ] : null,
            'revisions' => $quotation->relationLoaded('revisions')
                ? $quotation->revisions->map(fn (Quotation $rev) => [
                    'id' => $rev->id,
                    'quotation_number' => $rev->quotation_number,
                    'revision_number' => $rev->revision_number,
                    'status' => $rev->status,
                    'status_label' => $rev->status_label,
                    'formatted_total' => Quotation::formatCurrency($rev->total),
                    'created_at' => $rev->created_at?->toIso8601String(),
                ])->values()->all()
                : [],

            'order' => $quotation->relationLoaded('order') && $quotation->order ? [
                'id' => $quotation->order->id,
                'order_number' => $quotation->order->order_number,
                'status' => $quotation->order->status,
                'status_label' => $quotation->order->status_label,
                'payment_status_label' => $quotation->order->payment_status_label,
                'formatted_total' => \App\Models\Order::formatCurrency($quotation->order->total_amount),
            ] : null,
            
            'items' => $quotation->items->map(fn (QuotationItem $item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'unit_label' => $item->unit_label,
                'quantity' => (int) $item->quantity,
                'unit_price' => (int) $item->unit_price,
                'line_total' => (int) $item->line_total,
                'formatted_unit_price' => Quotation::formatCurrency($item->unit_price),
                'formatted_line_total' => Quotation::formatCurrency($item->line_total),
                'sort_order' => (int) $item->sort_order,
            ])->values()->all(),
        ];
    }
}