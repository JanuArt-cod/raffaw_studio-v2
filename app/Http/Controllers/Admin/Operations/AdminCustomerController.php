<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminCustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $typeFilter = trim((string) $request->query('type', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $validTypes = array_keys(Customer::typeLabels());
        if (! in_array($typeFilter, $validTypes, true)) {
            $typeFilter = '';
        }

        if (! in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = '';
        }

        $query = Customer::query()
            ->withCount('inquiries')
            ->withMax('inquiries', 'created_at');

        if ($typeFilter !== '') {
            $query->where('customer_type', $typeFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $normalizedSearchWa = Customer::normalizeWhatsapp($search);
            $query->where(function ($builder) use ($search, $normalizedSearchWa): void {
                $like = '%' . $search . '%';
                $builder->where('customer_code', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('organization_name', 'like', $like)
                    ->orWhere('whatsapp', 'like', $like)
                    ->orWhere('email', 'like', $like);

                if ($normalizedSearchWa !== '') {
                    $builder->orWhere('whatsapp_normalized', 'like', '%' . $normalizedSearchWa . '%');
                }
            });
        }

        $customersCollection = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $customerIds = $customersCollection->pluck('id')->all();

        $quotationCounts = ($customerIds !== [] && Schema::hasTable('quotations'))
            ? DB::table('quotations')
                ->selectRaw('customer_id, COUNT(*) as total')
                ->whereIn('customer_id', $customerIds)
                ->groupBy('customer_id')
                ->pluck('total', 'customer_id')
                ->all()
            : [];

        $orderCounts = ($customerIds !== [] && Schema::hasTable('orders'))
            ? DB::table('orders')
                ->selectRaw('customer_id, COUNT(*) as total')
                ->whereIn('customer_id', $customerIds)
                ->groupBy('customer_id')
                ->pluck('total', 'customer_id')
                ->all()
            : [];

        $customers = $customersCollection
            ->map(function (Customer $customer) use ($quotationCounts, $orderCounts): array {
                return [
                    'id' => $customer->id,
                    'customer_code' => $customer->customer_code,
                    'customer_type' => $customer->customer_type,
                    'customer_type_label' => $customer->customer_type_label,
                    'name' => $customer->name,
                    'organization_name' => $customer->organization_name ?? '',
                    'display_title' => $customer->display_title,
                    'whatsapp' => $customer->whatsapp,
                    'whatsapp_normalized' => $customer->whatsapp_normalized,
                    'email' => $customer->email ?? '',
                    'address' => $customer->address ?? '',
                    'notes' => $customer->notes ?? '',
                    'status' => $customer->status,
                    'inquiries_count' => (int) ($customer->inquiries_count ?? 0),
                    'quotations_count' => (int) ($quotationCounts[$customer->id] ?? 0),
                    'orders_count' => (int) ($orderCounts[$customer->id] ?? 0),
                    'latest_inquiry_at' => $customer->inquiries_max_created_at
                        ? date('d M Y', strtotime((string) $customer->inquiries_max_created_at))
                        : null,
                    'created_at_formatted' => $customer->created_at?->translatedFormat('d M Y') ?? '',
                ];
            })
            ->values()
            ->all();

        $rawTypeCounts = Customer::query()
            ->selectRaw('customer_type, COUNT(*) as total')
            ->groupBy('customer_type')
            ->pluck('total', 'customer_type')
            ->all();

        $typeCounts = [];
        foreach ($validTypes as $typeKey) {
            $typeCounts[$typeKey] = (int) ($rawTypeCounts[$typeKey] ?? 0);
        }

        $rawStatusCounts = Customer::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return Inertia::render('admin/Customers/Index', [
            'customers' => $customers,
            'typeOptions' => Customer::typeLabels(),
            'typeCounts' => $typeCounts,
            'statusCounts' => [
                'active' => (int) ($rawStatusCounts['active'] ?? 0),
                'inactive' => (int) ($rawStatusCounts['inactive'] ?? 0),
            ],
            'filters' => [
                'search' => $search,
                'type' => $typeFilter,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function show(Customer $customer): Response
    {
        $customer->load([
            'inquiries.service:id,code,name',
        ]);

        $relatedCustomers = Customer::query()
            ->where('id', '!=', $customer->id)
            ->where(function ($query) use ($customer): void {
                if ($customer->whatsapp_normalized !== '') {
                    $query->where('whatsapp_normalized', $customer->whatsapp_normalized);
                }

                if ($customer->email !== null && trim($customer->email) !== '') {
                    $normalizedEmail = strtolower(trim($customer->email));
                    if ($customer->whatsapp_normalized !== '') {
                        $query->orWhereRaw('LOWER(email) = ?', [$normalizedEmail]);
                    } else {
                        $query->whereRaw('LOWER(email) = ?', [$normalizedEmail]);
                    }
                }
            })
            ->withCount('inquiries')
            ->orderBy('id')
            ->get()
            ->map(fn (Customer $item): array => [
                'id' => $item->id,
                'customer_code' => $item->customer_code,
                'customer_type_label' => $item->customer_type_label,
                'display_title' => $item->display_title,
                'whatsapp' => $item->whatsapp,
                'email' => $item->email ?? '',
                'status' => $item->status,
                'inquiries_count' => (int) ($item->inquiries_count ?? 0),
            ])
            ->values()
            ->all();

        $quotations = Schema::hasTable('quotations')
            ? DB::table('quotations')
                ->where('customer_id', $customer->id)
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($row): array => (array) $row)
                ->values()
                ->all()
            : [];

        $orders = Schema::hasTable('orders')
            ? DB::table('orders')
                ->where('customer_id', $customer->id)
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($row): array => (array) $row)
                ->values()
                ->all()
            : [];

        return Inertia::render('admin/Customers/Show', [
            'customer' => [
                'id' => $customer->id,
                'customer_code' => $customer->customer_code,
                'customer_type' => $customer->customer_type,
                'customer_type_label' => $customer->customer_type_label,
                'name' => $customer->name,
                'organization_name' => $customer->organization_name ?? '',
                'display_title' => $customer->display_title,
                'whatsapp' => $customer->whatsapp,
                'whatsapp_normalized' => $customer->whatsapp_normalized,
                'email' => $customer->email ?? '',
                'address' => $customer->address ?? '',
                'notes' => $customer->notes ?? '',
                'status' => $customer->status,
                'created_at_formatted' => $customer->created_at?->translatedFormat('d M Y, H:i') ?? '',
                'updated_at_formatted' => $customer->updated_at?->translatedFormat('d M Y, H:i') ?? '',
                'inquiries' => $customer->inquiries
                    ->map(fn (Inquiry $inquiry): array => [
                        'id' => $inquiry->id,
                        'reference_number' => $inquiry->reference_number,
                        'service_name' => $inquiry->service?->name ?? $inquiry->service_name_snapshot,
                        'service_code' => $inquiry->service?->code ?? '',
                        'status' => $inquiry->status,
                        'status_label' => $inquiry->status_label,
                        'created_at_formatted' => $inquiry->created_at?->translatedFormat('d M Y') ?? '',
                    ])
                    ->values()
                    ->all(),
                'quotations' => $quotations,
                'orders' => $orders,
            ],
            'relatedCustomers' => $relatedCustomers,
            'typeOptions' => Customer::typeLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCustomerPayload($request);
        $normalizedWa = Customer::normalizeWhatsapp($validated['whatsapp']);
        $normalizedEmail = Customer::normalizeEmail($validated['email'] ?? null);

        if (! $request->boolean('allow_duplicate')) {
            $this->ensureNoUnconfirmedDuplicate($normalizedWa, $normalizedEmail);
        }

        $customer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => $validated['customer_type'],
            'name' => trim($validated['name']),
            'organization_name' => isset($validated['organization_name']) && trim((string) $validated['organization_name']) !== ''
                ? trim((string) $validated['organization_name'])
                : null,
            'whatsapp' => trim($validated['whatsapp']),
            'whatsapp_normalized' => $normalizedWa,
            'email' => $normalizedEmail,
            'address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                ? trim((string) $validated['address'])
                : null,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
            'status' => $validated['status'] ?? 'active',
        ]);

        return redirect()
            ->route('admin.customers.show', $customer)
            ->with('status', "Profil pelanggan {$customer->customer_code} ({$customer->display_title}) berhasil ditambahkan.");
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $this->validateCustomerPayload($request);
        $normalizedWa = Customer::normalizeWhatsapp($validated['whatsapp']);
        $normalizedEmail = Customer::normalizeEmail($validated['email'] ?? null);

        if (! $request->boolean('allow_duplicate')) {
            $this->ensureNoUnconfirmedDuplicate($normalizedWa, $normalizedEmail, $customer->id);
        }

        $customer->update([
            'customer_type' => $validated['customer_type'],
            'name' => trim($validated['name']),
            'organization_name' => isset($validated['organization_name']) && trim((string) $validated['organization_name']) !== ''
                ? trim((string) $validated['organization_name'])
                : null,
            'whatsapp' => trim($validated['whatsapp']),
            'whatsapp_normalized' => $normalizedWa,
            'email' => $normalizedEmail,
            'address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                ? trim((string) $validated['address'])
                : null,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
            'status' => $validated['status'] ?? $customer->status,
        ]);

        return back()->with('status', "Data pelanggan {$customer->customer_code} berhasil diperbarui.");
    }

    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $nextStatus = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->update(['status' => $nextStatus]);

        $label = $nextStatus === 'active' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Profil pelanggan {$customer->customer_code} berhasil {$label}.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $hasInquiries = $customer->inquiries()->exists();
        $hasQuotations = Schema::hasTable('quotations')
            && DB::table('quotations')->where('customer_id', $customer->id)->exists();
        $hasOrders = Schema::hasTable('orders')
            && DB::table('orders')->where('customer_id', $customer->id)->exists();

        if ($hasInquiries || $hasQuotations || $hasOrders) {
            throw ValidationException::withMessages([
                'customer' => 'Profil pelanggan yang sudah terhubung dengan permintaan, penawaran, atau pesanan tidak dapat dihapus. Gunakan tombol Nonaktifkan untuk menjaga jejak audit.',
            ]);
        }

        $code = $customer->customer_code;
        $customer->delete();

        return redirect()
            ->route('admin.customers.index')
            ->with('status', "Profil pelanggan {$code} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomerPayload(Request $request): array
    {
        $validTypes = array_keys(Customer::typeLabels());

        $validated = $request->validate([
            'customer_type' => ['required', Rule::in($validTypes)],
            'name' => ['required', 'string', 'max:160'],
            'organization_name' => ['nullable', 'string', 'max:180'],
            'whatsapp' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'allow_duplicate' => ['nullable', 'boolean'],
        ], [
            'customer_type.required' => 'Jenis pelanggan wajib dipilih.',
            'customer_type.in' => 'Jenis pelanggan tidak valid.',
            'name.required' => 'Nama PIC / pelanggan wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        if (
            Customer::requiresOrganizationName($validated['customer_type'])
            && trim((string) ($validated['organization_name'] ?? '')) === ''
        ) {
            throw ValidationException::withMessages([
                'organization_name' => 'Nama instansi, sekolah, perusahaan, atau organisasi wajib diisi untuk kategori pelanggan ini.',
            ]);
        }

        $normalizedWa = Customer::normalizeWhatsapp($validated['whatsapp']);
        if (strlen($normalizedWa) < 8) {
            throw ValidationException::withMessages([
                'whatsapp' => 'Nomor WhatsApp harus berisi minimal 8 digit angka yang valid.',
            ]);
        }

        return $validated;
    }

    private function ensureNoUnconfirmedDuplicate(
        string $normalizedWa,
        ?string $normalizedEmail,
        ?int $ignoreCustomerId = null
    ): void {
        $duplicates = Customer::query()
            ->when($ignoreCustomerId !== null, fn ($query) => $query->where('id', '!=', $ignoreCustomerId))
            ->where(function ($query) use ($normalizedWa, $normalizedEmail): void {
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

        if ($duplicates->isEmpty()) {
            return;
        }

        $summary = $duplicates
            ->map(fn (Customer $item): string => "{$item->customer_code} — {$item->display_title}")
            ->implode(', ');

        throw ValidationException::withMessages([
            'whatsapp' => "Kontak WhatsApp atau email sudah terdaftar pada profil pelanggan: {$summary}. Centang konfirmasi pembuatan profil terpisah jika Anda tetap ingin menyimpannya.",
        ]);
    }
}