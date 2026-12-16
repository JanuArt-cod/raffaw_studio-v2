<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\InquiryStatusHistory;
use App\Models\Order;
use App\Models\Quotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminInquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $matchFilter = trim((string) $request->query('match', ''));
        $search = trim((string) $request->query('search', ''));

        $inquiries = Inquiry::query()
            ->with(['service:id,code,name,slug', 'customer:id,customer_code,name,organization_name,whatsapp'])
            ->when($statusFilter !== '' && array_key_exists($statusFilter, Inquiry::statusLabels()), function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($matchFilter !== '' && in_array($matchFilter, [
                Inquiry::MATCH_UNLINKED,
                Inquiry::MATCH_NEEDS_REVIEW,
                Inquiry::MATCH_LINKED,
            ], true), function ($query) use ($matchFilter): void {
                $query->where('customer_match_status', $matchFilter);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%' . $search . '%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('reference_number', 'like', $like)
                        ->orWhere('submitted_name', 'like', $like)
                        ->orWhere('submitted_organization_name', 'like', $like)
                        ->orWhere('submitted_whatsapp', 'like', $like)
                        ->orWhere('service_name_snapshot', 'like', $like);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Inquiry $inquiry): array => [
                'id' => $inquiry->id,
                'reference_number' => $inquiry->reference_number,
                'status' => $inquiry->status,
                'status_label' => $inquiry->status_label,
                'customer_match_status' => $inquiry->customer_match_status,
                'service_name' => $inquiry->service_name_snapshot,
                'service_code' => $inquiry->service?->code ?? '',
                'submitted_customer_type' => $inquiry->submitted_customer_type,
                'submitted_customer_type_label' => Customer::typeLabel($inquiry->submitted_customer_type),
                'submitted_name' => $inquiry->submitted_name,
                'submitted_organization_name' => $inquiry->submitted_organization_name ?? '',
                'submitted_whatsapp' => $inquiry->submitted_whatsapp,
                'submitted_email' => $inquiry->submitted_email ?? '',
                'customer' => $inquiry->customer ? [
                    'id' => $inquiry->customer->id,
                    'customer_code' => $inquiry->customer->customer_code,
                    'display_title' => $inquiry->customer->display_title,
                ] : null,
                'created_at_formatted' => $inquiry->created_at?->format('d M Y, H:i') ?? '—',
            ])
            ->values()
            ->all();

        $statusCounts = Inquiry::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $needsReviewCount = Inquiry::query()
            ->where('customer_match_status', Inquiry::MATCH_NEEDS_REVIEW)
            ->count();

        return Inertia::render('admin/Inquiries/Index', [
            'inquiries' => $inquiries,
            'statusOptions' => Inquiry::statusLabels(),
            'statusCounts' => $statusCounts,
            'needsReviewCount' => $needsReviewCount,
            'filters' => [
                'status' => $statusFilter,
                'match' => $matchFilter,
                'search' => $search,
            ],
        ]);
    }

    public function show(Request $request, Inquiry $inquiry): Response
    {
        $inquiry->load([
            'service:id,code,name,slug,pricing_mode',
            'service.primaryPricing',
            'customer',
            'answers',
            'statusHistories.actor:id,name',
        ]);

        $candidateCustomers = $inquiry->findCustomerCandidates()
            ->map(fn (Customer $candidate): array => [
                'id' => $candidate->id,
                'customer_code' => $candidate->customer_code,
                'customer_type' => $candidate->customer_type,
                'customer_type_label' => $candidate->customer_type_label,
                'name' => $candidate->name,
                'organization_name' => $candidate->organization_name ?? '',
                'display_title' => $candidate->display_title,
                'whatsapp' => $candidate->whatsapp,
                'email' => $candidate->email ?? '',
                'address' => $candidate->address ?? '',
                'inquiries_count' => $candidate->inquiries()->count(),
            ])
            ->values()
            ->all();

        $user = $request->user();
        $canViewQuotations = $user !== null && method_exists($user, 'hasPermission')
            ? $user->hasPermission('quotations', 'view')
            : false;
        $canCreateQuotation = $user !== null && method_exists($user, 'hasPermission')
            ? $user->hasPermission('quotations', 'create')
            : false;
        $canViewOrders = $user !== null && method_exists($user, 'hasPermission')
            ? $user->hasPermission('orders', 'view')
            : false;
        $canCreateOrder = $user !== null && method_exists($user, 'hasPermission')
            ? $user->hasPermission('orders', 'create')
            : false;

        $quotations = $canViewQuotations
            ? Quotation::query()
                ->where('inquiry_id', $inquiry->id)
                ->orderByDesc('revision_number')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Quotation $quotation): array => [
                    'id' => $quotation->id,
                    'quotation_number' => $quotation->quotation_number,
                    'revision_number' => (int) $quotation->revision_number,
                    'status' => $quotation->status,
                    'status_label' => $quotation->status_label,
                    'formatted_total' => Quotation::formatCurrency($quotation->total),
                    'valid_until' => $quotation->valid_until?->format('d M Y'),
                ])
                ->values()
                ->all()
            : [];

        $orders = $canViewOrders
            ? Order::query()
                ->where('inquiry_id', $inquiry->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'payment_status' => $order->payment_status,
                    'payment_status_label' => $order->payment_status_label,
                    'total_formatted' => Order::formatCurrency($order->total_amount),
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('admin/Inquiries/Show', [
            'inquiry' => [
                'id' => $inquiry->id,
                'reference_number' => $inquiry->reference_number,
                'status' => $inquiry->status,
                'status_label' => $inquiry->status_label,
                'is_final_status' => Inquiry::isFinalStatus($inquiry->status),
                'customer_match_status' => $inquiry->customer_match_status,
                'service_id' => $inquiry->service_id,
                'service_name_snapshot' => $inquiry->service_name_snapshot,
                'service_code' => $inquiry->service?->code ?? '',
                'service_formatted_price' => $inquiry->service?->formattedPrice() ?? '',
                'submitted_customer_type' => $inquiry->submitted_customer_type,
                'submitted_customer_type_label' => Customer::typeLabel($inquiry->submitted_customer_type),
                'submitted_name' => $inquiry->submitted_name,
                'submitted_organization_name' => $inquiry->submitted_organization_name ?? '',
                'submitted_whatsapp' => $inquiry->submitted_whatsapp,
                'submitted_whatsapp_normalized' => $inquiry->submitted_whatsapp_normalized,
                'submitted_email' => $inquiry->submitted_email ?? '',
                'submitted_address' => $inquiry->submitted_address ?? '',
                'message' => $inquiry->message ?? '',
                'drive_url' => $inquiry->drive_url ?? '',
                'closed_reason' => $inquiry->closed_reason ?? '',
                'created_at_formatted' => $inquiry->created_at?->format('d M Y, H:i') ?? '—',
                'customer' => $inquiry->customer ? [
                    'id' => $inquiry->customer->id,
                    'customer_code' => $inquiry->customer->customer_code,
                    'customer_type_label' => $inquiry->customer->customer_type_label,
                    'name' => $inquiry->customer->name,
                    'organization_name' => $inquiry->customer->organization_name ?? '',
                    'display_title' => $inquiry->customer->display_title,
                    'whatsapp' => $inquiry->customer->whatsapp,
                    'email' => $inquiry->customer->email ?? '',
                    'address' => $inquiry->customer->address ?? '',
                ] : null,
                'answers' => $inquiry->answers->map(fn ($answer): array => [
                    'id' => $answer->id,
                    'label' => $answer->field_label_snapshot,
                    'field_type' => $answer->field_type_snapshot,
                    'value' => $answer->formatted_answer,
                ])->values()->all(),
                'status_histories' => $inquiry->statusHistories->map(fn (InquiryStatusHistory $history): array => [
                    'id' => $history->id,
                    'old_status' => $history->old_status,
                    'old_status_label' => $history->old_status ? Inquiry::statusLabel($history->old_status) : null,
                    'new_status' => $history->new_status,
                    'new_status_label' => Inquiry::statusLabel($history->new_status),
                    'note' => $history->note ?? '',
                    'actor_name' => $history->actor?->name ?? 'Sistem / Pengajuan Publik',
                    'changed_at_formatted' => $history->changed_at?->format('d M Y, H:i') ?? '—',
                ])->values()->all(),
            ],
            'candidateCustomers' => $candidateCustomers,
            'statusOptions' => Inquiry::statusLabels(),
            'customerTypes' => Customer::typeLabels(),
            'quotations' => $quotations,
            'canViewQuotations' => $canViewQuotations,
            'canCreateQuotation' => $canCreateQuotation,
            'orders' => $orders,
            'canViewOrders' => $canViewOrders,
            'canCreateOrder' => $canCreateOrder,
        ]);
    }

    public function updateStatus(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $allowedStatuses = array_keys(Inquiry::statusLabels());

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($allowedStatuses)],
            'note' => ['nullable', 'string', 'max:1000'],
            'closed_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === Inquiry::STATUS_DITUTUP),
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'status.required' => 'Status permintaan wajib dipilih.',
            'status.in' => 'Status permintaan tidak valid.',
            'closed_reason.required' => 'Alasan penutupan wajib diisi saat status diubah menjadi Ditutup.',
        ]);

        $newStatus = $validated['status'];
        $note = isset($validated['note']) && trim((string) $validated['note']) !== ''
            ? trim((string) $validated['note'])
            : null;
        $closedReason = $newStatus === Inquiry::STATUS_DITUTUP
            ? trim((string) ($validated['closed_reason'] ?? ''))
            : null;

        DB::transaction(function () use ($request, $inquiry, $newStatus, $note, $closedReason): void {
            $oldStatus = $inquiry->status;

            $inquiry->update([
                'status' => $newStatus,
                'closed_reason' => $closedReason,
            ]);

            if ($oldStatus !== $newStatus || $note !== null) {
                InquiryStatusHistory::create([
                    'inquiry_id' => $inquiry->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'note' => $note ?? ($closedReason ? "Ditutup: {$closedReason}" : null),
                    'changed_by' => $request->user()?->id,
                    'changed_at' => now(),
                ]);
            }
        });

        return redirect()
            ->route('admin.inquiries.show', $inquiry)
            ->with('status', 'Status permintaan berhasil diperbarui.');
    }

    public function linkCustomer(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'sync_contact' => ['nullable', 'boolean'],
        ], [
            'customer_id.required' => 'Profil pelanggan tujuan wajib dipilih.',
            'customer_id.exists' => 'Profil pelanggan tidak ditemukan.',
        ]);

        $customer = Customer::findOrFail((int) $validated['customer_id']);

        DB::transaction(function () use ($request, $inquiry, $customer, $validated): void {
            if ((bool) ($validated['sync_contact'] ?? false)) {
                $customer->update([
                    'name' => $inquiry->submitted_name ?: $customer->name,
                    'organization_name' => $inquiry->submitted_organization_name ?: $customer->organization_name,
                    'email' => $inquiry->submitted_email ?: $customer->email,
                    'address' => $inquiry->submitted_address ?: $customer->address,
                ]);
            }

            $inquiry->update([
                'customer_id' => $customer->id,
                'customer_match_status' => Inquiry::MATCH_LINKED,
            ]);

            InquiryStatusHistory::create([
                'inquiry_id' => $inquiry->id,
                'old_status' => $inquiry->status,
                'new_status' => $inquiry->status,
                'note' => "Ditautkan secara manual ke profil pelanggan {$customer->customer_code} ({$customer->display_title}).",
                'changed_by' => $request->user()?->id,
                'changed_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.inquiries.show', $inquiry)
            ->with('status', "Permintaan berhasil ditautkan ke pelanggan {$customer->customer_code}.");
    }

    public function createCustomer(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'customer_type' => ['required', 'string', Rule::in(array_keys(Customer::typeLabels()))],
            'name' => ['required', 'string', 'max:150'],
            'organization_name' => [
                Rule::requiredIf(fn () => Customer::requiresOrganizationName($request->input('customer_type'))),
                'nullable',
                'string',
                'max:180',
            ],
            'whatsapp' => ['required', 'string', 'max:35'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_type.required' => 'Jenis pelanggan wajib dipilih.',
            'name.required' => 'Nama pelanggan / PIC wajib diisi.',
            'organization_name.required' => 'Nama instansi wajib diisi untuk jenis pelanggan ini.',
            'whatsapp.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
        ]);

        $normalizedWa = Customer::normalizeWhatsapp($validated['whatsapp']);
        if (strlen($normalizedWa) < 9 || strlen($normalizedWa) > 16) {
            return back()
                ->withErrors(['whatsapp' => 'Nomor WhatsApp pelanggan tidak valid.'])
                ->withInput();
        }

        $createdCustomer = DB::transaction(function () use ($request, $inquiry, $validated, $normalizedWa): Customer {
            $customer = Customer::create([
                'customer_code' => Customer::generateNextCode(),
                'customer_type' => $validated['customer_type'],
                'name' => trim($validated['name']),
                'organization_name' => isset($validated['organization_name']) && trim((string) $validated['organization_name']) !== ''
                    ? trim((string) $validated['organization_name'])
                    : null,
                'whatsapp' => trim($validated['whatsapp']),
                'whatsapp_normalized' => $normalizedWa,
                'email' => Customer::normalizeEmail($validated['email'] ?? null),
                'address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                    ? trim((string) $validated['address'])
                    : null,
                'status' => 'active',
            ]);

            $inquiry->update([
                'customer_id' => $customer->id,
                'customer_match_status' => Inquiry::MATCH_LINKED,
            ]);

            InquiryStatusHistory::create([
                'inquiry_id' => $inquiry->id,
                'old_status' => $inquiry->status,
                'new_status' => $inquiry->status,
                'note' => "Profil pelanggan baru dibuat ({$customer->customer_code}) dan ditautkan ke permintaan.",
                'changed_by' => $request->user()?->id,
                'changed_at' => now(),
            ]);

            return $customer;
        });

        return redirect()
            ->route('admin.inquiries.show', $inquiry)
            ->with('status', "Profil pelanggan baru {$createdCustomer->customer_code} berhasil dibuat dan ditautkan.");
    }
}