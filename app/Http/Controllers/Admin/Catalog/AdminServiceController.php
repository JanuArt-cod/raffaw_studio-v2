<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceFormField;
use App\Models\ServicePricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = ServiceCategory::query()
            ->withCount('services')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ServiceCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'sort_order' => (int) $category->sort_order,
                'is_active' => (bool) $category->is_active,
                'services_count' => (int) $category->services_count,
            ])
            ->values()
            ->all();

        $services = Service::query()
            ->with([
                'category:id,name,slug',
                'primaryPricing',
                'formFields.options',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (Service $service): array {
                return [
                    'id' => $service->id,
                    'category_id' => $service->category_id,
                    'category_name' => $service->category?->name ?? 'Tanpa Kategori',
                    'category_slug' => $service->category?->slug ?? '',
                    'code' => $service->code,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'description' => $service->description ?? '',
                    'pricing_mode' => $service->pricing_mode,
                    'price_amount' => $service->primaryPricing?->amount,
                    'formatted_price' => $service->formattedPrice(),
                    'target_audiences' => $service->target_audiences ?? [],
                    'show_drive_link_field' => (bool) $service->show_drive_link_field,
                    'sort_order' => (int) $service->sort_order,
                    'is_active' => (bool) $service->is_active,
                    'is_featured' => (bool) $service->is_featured,
                    'form_fields' => $service->formFields->map(fn (ServiceFormField $field): array => [
                        'id' => $field->id,
                        'label' => $field->label,
                        'field_type' => $field->field_type,
                        'placeholder' => $field->placeholder ?? '',
                        'help_text' => $field->help_text ?? '',
                        'is_required' => (bool) $field->is_required,
                        'sort_order' => (int) $field->sort_order,
                        'is_active' => (bool) $field->is_active,
                        'options' => $field->options->map(fn ($opt): array => [
                            'id' => $opt->id,
                            'label' => $opt->label,
                            'value' => $opt->value,
                            'sort_order' => (int) $opt->sort_order,
                        ])->values()->all(),
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $requestedServiceId = (int) $request->query('service', 0);
        $validServiceIds = array_column($services, 'id');
        $selectedServiceId = in_array($requestedServiceId, $validServiceIds, true)
            ? $requestedServiceId
            : ($validServiceIds[0] ?? null);

        return Inertia::render('admin/Services', [
            'categories' => $categories,
            'services' => $services,
            'selectedServiceId' => $selectedServiceId,
            'pricingModes' => Service::PRICING_MODES,
            'audienceOptions' => Service::TARGET_AUDIENCE_OPTIONS,
            'fieldTypes' => ServiceFormField::FIELD_TYPES,
            'optionFieldTypes' => ServiceFormField::OPTION_FIELD_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateService($request);

        $service = DB::transaction(function () use ($validated): Service {
            $nextSortOrder = ((int) Service::query()->max('sort_order')) + 1;

            $service = Service::create([
                'category_id' => $validated['category_id'],
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'slug' => $this->generateUniqueSlug($validated['name']),
                'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
                'pricing_mode' => $validated['pricing_mode'],
                'target_audiences' => $this->normalizeAudiences($validated['target_audiences'] ?? []),
                'show_drive_link_field' => (bool) ($validated['show_drive_link_field'] ?? true),
                'sort_order' => $nextSortOrder,
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
            ]);

            ServicePricing::create([
                'service_id' => $service->id,
                'label' => 'Harga Utama',
                'amount' => $this->resolveStoredAmount($validated['pricing_mode'], $validated['price_amount'] ?? null),
                'currency' => 'IDR',
                'is_active' => true,
                'sort_order' => 1,
            ]);

            return $service;
        });

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', "Layanan {$service->code} — {$service->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validateService($request, $service->id);

        DB::transaction(function () use ($service, $validated): void {
            $nameChanged = $service->name !== trim($validated['name']);

            $service->update([
                'category_id' => $validated['category_id'],
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'slug' => $nameChanged ? $this->generateUniqueSlug($validated['name'], $service->id) : $service->slug,
                'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
                'pricing_mode' => $validated['pricing_mode'],
                'target_audiences' => $this->normalizeAudiences($validated['target_audiences'] ?? []),
                'show_drive_link_field' => (bool) ($validated['show_drive_link_field'] ?? true),
                'is_active' => (bool) ($validated['is_active'] ?? $service->is_active),
                'is_featured' => (bool) ($validated['is_featured'] ?? $service->is_featured),
            ]);

            $amount = $this->resolveStoredAmount($validated['pricing_mode'], $validated['price_amount'] ?? null);
            $primaryPricing = $service->primaryPricing()->first();

            if ($primaryPricing) {
                $primaryPricing->update([
                    'amount' => $amount,
                    'is_active' => true,
                ]);
            } else {
                ServicePricing::create([
                    'service_id' => $service->id,
                    'label' => 'Harga Utama',
                    'amount' => $amount,
                    'currency' => 'IDR',
                    'is_active' => true,
                    'sort_order' => 1,
                ]);
            }
        });

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', "Konfigurasi layanan {$service->code} berhasil diperbarui.");
    }

    public function toggleStatus(Service $service): RedirectResponse
    {
        $service->update([
            'is_active' => ! $service->is_active,
        ]);

        $label = $service->is_active ? 'diaktifkan pada katalog publik' : 'dinonaktifkan dari katalog publik';

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', "Layanan {$service->code} berhasil {$label}.");
    }

    public function toggleFeatured(Service $service): RedirectResponse
    {
        $nextFeatured = ! $service->is_featured;

        $service->update([
            'is_featured' => $nextFeatured,
        ]);

        $label = $nextFeatured
            ? 'ditandai sebagai layanan unggulan di beranda'
            : 'dilepas dari daftar layanan unggulan';

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', "Layanan {$service->code} berhasil {$label}.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('service_categories', 'name')],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Nama kategori bisnis wajib diisi.',
            'name.unique' => 'Nama kategori bisnis sudah terdaftar.',
            'name.max' => 'Nama kategori bisnis maksimal 120 karakter.',
            'description.max' => 'Deskripsi kategori maksimal 500 karakter.',
        ]);

        $category = DB::transaction(function () use ($validated): ServiceCategory {
            $nextSortOrder = ((int) ServiceCategory::query()->max('sort_order')) + 1;

            return ServiceCategory::create([
                'name' => trim($validated['name']),
                'slug' => $this->generateUniqueCategorySlug($validated['name']),
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'sort_order' => $nextSortOrder,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);
        });

        return back()->with('status', "Kategori bisnis \"{$category->name}\" berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, ServiceCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('service_categories', 'name')->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Nama kategori bisnis wajib diisi.',
            'name.unique' => 'Nama kategori bisnis sudah digunakan kategori lain.',
            'name.max' => 'Nama kategori bisnis maksimal 120 karakter.',
            'description.max' => 'Deskripsi kategori maksimal 500 karakter.',
        ]);

        $trimmedName = trim($validated['name']);
        $nameChanged = $category->name !== $trimmedName;

        $category->update([
            'name' => $trimmedName,
            'slug' => $nameChanged ? $this->generateUniqueCategorySlug($trimmedName, $category->id) : $category->slug,
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'is_active' => (bool) ($validated['is_active'] ?? $category->is_active),
        ]);

        return back()->with('status', "Kategori bisnis \"{$category->name}\" berhasil diperbarui.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request, ?int $ignoreServiceId = null): array
    {
        $requiresAmount = in_array(
            $request->input('pricing_mode'),
            [Service::PRICING_FIXED, Service::PRICING_STARTING_FROM],
            true
        );

        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('services', 'code')->ignore($ignoreServiceId),
            ],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'pricing_mode' => ['required', 'string', Rule::in(Service::PRICING_MODES)],
            'price_amount' => [
                Rule::requiredIf($requiresAmount),
                'nullable',
                'integer',
                'min:0',
                'max:999999999999',
            ],
            'target_audiences' => ['nullable', 'array'],
            'target_audiences.*' => ['string', Rule::in(Service::TARGET_AUDIENCE_OPTIONS)],
            'show_drive_link_field' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ], [
            'category_id.required' => 'Kategori layanan wajib dipilih.',
            'category_id.exists' => 'Kategori layanan tidak ditemukan.',
            'code.required' => 'Kode layanan wajib diisi.',
            'code.unique' => 'Kode layanan sudah digunakan oleh layanan lain.',
            'name.required' => 'Nama layanan wajib diisi.',
            'pricing_mode.required' => 'Format harga layanan wajib dipilih.',
            'pricing_mode.in' => 'Format harga layanan tidak valid.',
            'price_amount.required' => 'Nominal acuan wajib diisi untuk format harga tetap atau mulai dari.',
            'price_amount.integer' => 'Nominal acuan harus berupa angka bulat Rupiah.',
            'price_amount.min' => 'Nominal acuan tidak boleh bernilai negatif.',
        ]);
    }

    private function resolveStoredAmount(string $pricingMode, mixed $rawAmount): ?int
    {
        if (! in_array($pricingMode, [Service::PRICING_FIXED, Service::PRICING_STARTING_FROM], true)) {
            return null;
        }

        return $rawAmount !== null && $rawAmount !== '' ? (int) $rawAmount : null;
    }

    /**
     * @param  array<int, string>  $audiences
     * @return list<string>
     */
    private function normalizeAudiences(array $audiences): array
    {
        return array_values(array_intersect(Service::TARGET_AUDIENCE_OPTIONS, array_unique($audiences)));
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'layanan';
        }

        $slug = $base;
        $counter = 2;

        while (
            Service::query()
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function generateUniqueCategorySlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base;
        $counter = 2;

        while (
            ServiceCategory::query()
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}