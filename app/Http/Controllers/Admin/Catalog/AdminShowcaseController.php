<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\DigitalProduct;
use App\Models\DigitalProductFeature;
use App\Models\DigitalProductLink;
use App\Models\PortfolioItem;
use App\Models\PortfolioMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminShowcaseController extends Controller
{
    public function index(Request $request): Response
    {
        $portfolios = PortfolioItem::query()
            ->with('primaryMedia')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PortfolioItem $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'category' => $item->category,
                'client_type' => $item->client_type ?? '',
                'description' => $item->description ?? '',
                'live_url' => $item->live_url ?? '',
                'safe_live_url' => $item->safe_live_url,
                'live_domain' => $item->live_domain,
                'live_status' => $item->live_status ?? PortfolioItem::LIVE_STATUS_NONE,
                'live_status_label' => $item->live_status_label,
                'project_year' => $item->project_year,
                'sort_order' => (int) $item->sort_order,
                'is_featured' => (bool) $item->is_featured,
                'is_published' => (bool) $item->is_published,
                'cover_url' => $item->cover_url,
            ])
            ->values()
            ->all();

        $digitalProducts = DigitalProduct::query()
            ->with(['features', 'primaryLink'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (DigitalProduct $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'slug' => $product->slug,
                'category' => $product->category,
                'format_label' => $product->format_label ?? '',
                'description' => $product->description ?? '',
                'price_amount' => $product->price_amount,
                'price_label' => $product->price_label ?? '',
                'formatted_price' => $product->formatted_price,
                'sort_order' => (int) $product->sort_order,
                'is_published' => (bool) $product->is_published,
                'thumbnail_url' => $product->thumbnail_url,
                'features' => $product->features
                    ->pluck('feature_text')
                    ->values()
                    ->all(),
                'external_url' => $product->primaryLink?->url ?? '',
                'external_label' => $product->primaryLink?->label ?? 'Beli di Lynk.id',
                'external_platform' => $product->primaryLink?->platform ?? 'lynk.id',
            ])
            ->values()
            ->all();

        $defaultTab = $request->routeIs('admin.digital-products.index')
            ? 'digital-products'
            : (string) $request->query('tab', 'portfolios');

        $initialTab = in_array($defaultTab, ['portfolios', 'digital-products'], true)
            ? $defaultTab
            : 'portfolios';

        return Inertia::render('admin/PortfolioDigital', [
            'portfolios' => $portfolios,
            'digitalProducts' => $digitalProducts,
            'initialTab' => $initialTab,
            'portfolioCategories' => [
                'Pengembangan Sistem',
                'Desain Grafis',
                'Percetakan',
            ],
            'portfolioLiveStatuses' => [
                ['value' => PortfolioItem::LIVE_STATUS_NONE, 'label' => 'Tidak Ada / Karya Non-Web'],
                ['value' => PortfolioItem::LIVE_STATUS_LIVE, 'label' => 'Live Website Klien'],
                ['value' => PortfolioItem::LIVE_STATUS_DEMO, 'label' => 'Live Demo Studio'],
                ['value' => PortfolioItem::LIVE_STATUS_INTERNAL, 'label' => 'Sistem Internal / Privat'],
            ],
        ]);
    }

    public function storePortfolio(Request $request): RedirectResponse
    {
        $validated = $this->validatePortfolio($request);
        $liveFields = $this->normalizeLiveWebsiteFields($request, $validated);

        DB::transaction(function () use ($request, $validated, $liveFields): void {
            $nextSort = (int) ($validated['sort_order'] ?? ((int) PortfolioItem::query()->max('sort_order') + 1));

            $portfolio = PortfolioItem::create([
                'title' => trim($validated['title']),
                'slug' => $this->generateUniquePortfolioSlug($validated['title']),
                'category' => trim($validated['category']),
                'client_type' => isset($validated['client_type']) && trim((string) $validated['client_type']) !== ''
                    ? trim((string) $validated['client_type'])
                    : null,
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'live_url' => $liveFields['live_url'],
                'live_status' => $liveFields['live_status'],
                'project_year' => $validated['project_year'] ?? (int) now()->year,
                'sort_order' => max(1, $nextSort),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_published' => (bool) ($validated['is_published'] ?? true),
            ]);

            if ($request->hasFile('cover_image')) {
                $path = $request->file('cover_image')->store('portfolios', 'public');
                PortfolioMedia::create([
                    'portfolio_item_id' => $portfolio->id,
                    'storage_path' => $path,
                    'alt_text' => $portfolio->title,
                    'sort_order' => 1,
                ]);
            }
        });

        return redirect()
            ->route('admin.portfolios.index')
            ->with('status', 'Karya portofolio baru berhasil ditambahkan.');
    }

    public function updatePortfolio(Request $request, PortfolioItem $portfolio): RedirectResponse
    {
        $validated = $this->validatePortfolio($request);
        $liveFields = $this->normalizeLiveWebsiteFields($request, $validated);

        DB::transaction(function () use ($request, $portfolio, $validated, $liveFields): void {
            $newTitle = trim($validated['title']);
            $slug = $portfolio->title !== $newTitle
                ? $this->generateUniquePortfolioSlug($newTitle, $portfolio->id)
                : $portfolio->slug;

            $portfolio->update([
                'title' => $newTitle,
                'slug' => $slug,
                'category' => trim($validated['category']),
                'client_type' => isset($validated['client_type']) && trim((string) $validated['client_type']) !== ''
                    ? trim((string) $validated['client_type'])
                    : null,
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'live_url' => $liveFields['live_url'],
                'live_status' => $liveFields['live_status'],
                'project_year' => $validated['project_year'] ?? $portfolio->project_year,
                'sort_order' => max(1, (int) ($validated['sort_order'] ?? $portfolio->sort_order)),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_published' => (bool) ($validated['is_published'] ?? false),
            ]);

            if ($request->hasFile('cover_image')) {
                $existingMedia = $portfolio->primaryMedia()->first();
                if ($existingMedia) {
                    $this->deleteLocalPublicFile($existingMedia->storage_path);
                    $existingMedia->delete();
                }

                $path = $request->file('cover_image')->store('portfolios', 'public');
                PortfolioMedia::create([
                    'portfolio_item_id' => $portfolio->id,
                    'storage_path' => $path,
                    'alt_text' => $portfolio->title,
                    'sort_order' => 1,
                ]);
            }
        });

        return redirect()
            ->route('admin.portfolios.index')
            ->with('status', "Detail portofolio \"{$portfolio->title}\" berhasil diperbarui.");
    }

    public function togglePortfolioPublish(PortfolioItem $portfolio): RedirectResponse
    {
        $portfolio->update([
            'is_published' => ! $portfolio->is_published,
        ]);

        $statusLabel = $portfolio->is_published ? 'diterbitkan' : 'disembunyikan sebagai draf';

        return redirect()
            ->route('admin.portfolios.index')
            ->with('status', "Portofolio \"{$portfolio->title}\" berhasil {$statusLabel}.");
    }

    public function destroyPortfolio(PortfolioItem $portfolio): RedirectResponse
    {
        $title = $portfolio->title;

        DB::transaction(function () use ($portfolio): void {
            foreach ($portfolio->media as $media) {
                $this->deleteLocalPublicFile($media->storage_path);
            }
            $portfolio->delete();
        });

        return redirect()
            ->route('admin.portfolios.index')
            ->with('status', "Portofolio \"{$title}\" berhasil dihapus.");
    }

    public function storeDigitalProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:40', 'unique:digital_products,code'],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'format_label' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'price_label' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_published' => ['nullable', 'boolean'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'features' => ['nullable', 'array', 'max:20'],
            'features.*' => ['nullable', 'string', 'max:255'],
            'external_url' => ['required', 'url:http,https', 'max:500'],
            'external_label' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama produk digital wajib diisi.',
            'category.required' => 'Kategori produk digital wajib diisi.',
            'code.unique' => 'Kode produk digital sudah digunakan.',
            'external_url.required' => 'Tautan pembelian eksternal wajib diisi.',
            'external_url.url' => 'Tautan pembelian eksternal harus menggunakan URL http:// atau https:// yang valid.',
            'thumbnail.image' => 'Thumbnail produk harus berupa gambar yang valid.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $nextSort = (int) ($validated['sort_order'] ?? ((int) DigitalProduct::query()->max('sort_order') + 1));
            $code = isset($validated['code']) && trim((string) $validated['code']) !== ''
                ? strtoupper(trim((string) $validated['code']))
                : $this->generateNextDigitalCode();

            $thumbnailPath = $request->hasFile('thumbnail')
                ? $request->file('thumbnail')->store('digital-products', 'public')
                : null;

            $product = DigitalProduct::create([
                'code' => $code,
                'name' => trim($validated['name']),
                'slug' => $this->generateUniqueDigitalSlug($validated['name']),
                'category' => trim($validated['category']),
                'format_label' => isset($validated['format_label']) && trim((string) $validated['format_label']) !== ''
                    ? trim((string) $validated['format_label'])
                    : null,
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'thumbnail_path' => $thumbnailPath,
                'price_amount' => $validated['price_amount'] !== '' && $validated['price_amount'] !== null
                    ? (int) $validated['price_amount']
                    : null,
                'price_label' => isset($validated['price_label']) && trim((string) $validated['price_label']) !== ''
                    ? trim((string) $validated['price_label'])
                    : null,
                'currency' => 'IDR',
                'sort_order' => max(1, $nextSort),
                'is_published' => (bool) ($validated['is_published'] ?? true),
            ]);

            $this->syncDigitalProductFeatures($product, $validated['features'] ?? []);
            $this->syncPrimaryExternalLink(
                $product,
                trim($validated['external_url']),
                $validated['external_label'] ?? null
            );
        });

        return redirect()
            ->route('admin.digital-products.index')
            ->with('status', 'Produk digital baru berhasil ditambahkan.');
    }

    public function updateDigitalProduct(Request $request, DigitalProduct $digitalProduct): RedirectResponse
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('digital_products', 'code')->ignore($digitalProduct->id),
            ],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'format_label' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'price_label' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_published' => ['nullable', 'boolean'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'features' => ['nullable', 'array', 'max:20'],
            'features.*' => ['nullable', 'string', 'max:255'],
            'external_url' => ['required', 'url:http,https', 'max:500'],
            'external_label' => ['nullable', 'string', 'max:100'],
        ], [
            'code.required' => 'Kode produk digital wajib diisi.',
            'code.unique' => 'Kode produk digital sudah digunakan produk lain.',
            'name.required' => 'Nama produk digital wajib diisi.',
            'external_url.required' => 'Tautan pembelian eksternal wajib diisi.',
            'external_url.url' => 'Tautan pembelian eksternal harus menggunakan URL http:// atau https:// yang valid.',
            'thumbnail.image' => 'Thumbnail produk harus berupa gambar yang valid.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($request, $digitalProduct, $validated): void {
            $newName = trim($validated['name']);
            $slug = $digitalProduct->name !== $newName
                ? $this->generateUniqueDigitalSlug($newName, $digitalProduct->id)
                : $digitalProduct->slug;

            $thumbnailPath = $digitalProduct->thumbnail_path;
            if ($request->hasFile('thumbnail')) {
                $this->deleteLocalPublicFile($digitalProduct->thumbnail_path);
                $thumbnailPath = $request->file('thumbnail')->store('digital-products', 'public');
            }

            $digitalProduct->update([
                'code' => strtoupper(trim($validated['code'])),
                'name' => $newName,
                'slug' => $slug,
                'category' => trim($validated['category']),
                'format_label' => isset($validated['format_label']) && trim((string) $validated['format_label']) !== ''
                    ? trim((string) $validated['format_label'])
                    : null,
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'thumbnail_path' => $thumbnailPath,
                'price_amount' => $validated['price_amount'] !== '' && $validated['price_amount'] !== null
                    ? (int) $validated['price_amount']
                    : null,
                'price_label' => isset($validated['price_label']) && trim((string) $validated['price_label']) !== ''
                    ? trim((string) $validated['price_label'])
                    : null,
                'sort_order' => max(1, (int) ($validated['sort_order'] ?? $digitalProduct->sort_order)),
                'is_published' => (bool) ($validated['is_published'] ?? false),
            ]);

            $this->syncDigitalProductFeatures($digitalProduct, $validated['features'] ?? []);
            $this->syncPrimaryExternalLink(
                $digitalProduct,
                trim($validated['external_url']),
                $validated['external_label'] ?? null
            );
        });

        return redirect()
            ->route('admin.digital-products.index')
            ->with('status', "Produk digital \"{$digitalProduct->name}\" berhasil diperbarui.");
    }

    public function toggleDigitalProductPublish(DigitalProduct $digitalProduct): RedirectResponse
    {
        $digitalProduct->update([
            'is_published' => ! $digitalProduct->is_published,
        ]);

        $statusLabel = $digitalProduct->is_published ? 'diaktifkan pada katalog' : 'dinonaktifkan dari katalog';

        return redirect()
            ->route('admin.digital-products.index')
            ->with('status', "Produk digital \"{$digitalProduct->name}\" berhasil {$statusLabel}.");
    }

    public function destroyDigitalProduct(DigitalProduct $digitalProduct): RedirectResponse
    {
        $name = $digitalProduct->name;

        DB::transaction(function () use ($digitalProduct): void {
            $this->deleteLocalPublicFile($digitalProduct->thumbnail_path);
            $digitalProduct->delete();
        });

        return redirect()
            ->route('admin.digital-products.index')
            ->with('status', "Produk digital \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePortfolio(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'client_type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'live_status' => ['nullable', 'string', Rule::in(PortfolioItem::LIVE_STATUSES)],
            'live_url' => [
                'nullable',
                'required_if:live_status,' . PortfolioItem::LIVE_STATUS_LIVE . ',' . PortfolioItem::LIVE_STATUS_DEMO,
                'url:http,https',
                'max:500',
            ],
            'project_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'title.required' => 'Judul karya portofolio wajib diisi.',
            'category.required' => 'Kategori portofolio wajib dipilih.',
            'live_status.in' => 'Status website live tidak valid.',
            'live_url.required_if' => 'Tautan website wajib diisi untuk status Live Website Klien atau Live Demo Studio.',
            'live_url.url' => 'Tautan website harus menggunakan URL http:// atau https:// yang valid.',
            'live_url.max' => 'Tautan website maksimal 500 karakter.',
            'cover_image.image' => 'Berkas sampul harus berupa gambar yang valid.',
            'cover_image.mimes' => 'Format gambar yang didukung: JPG, PNG, atau WEBP.',
            'cover_image.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{live_status: string, live_url: ?string}
     */
    private function normalizeLiveWebsiteFields(Request $request, array $validated): array
    {
        $url = isset($validated['live_url']) && trim((string) $validated['live_url']) !== ''
            ? trim((string) $validated['live_url'])
            : null;

        $status = isset($validated['live_status']) && trim((string) $validated['live_status']) !== ''
            ? trim((string) $validated['live_status'])
            : PortfolioItem::LIVE_STATUS_NONE;

        if (! $request->filled('live_status') && $url !== null) {
            $status = PortfolioItem::LIVE_STATUS_LIVE;
        }

        if (in_array($status, [PortfolioItem::LIVE_STATUS_NONE, PortfolioItem::LIVE_STATUS_INTERNAL], true)) {
            return [
                'live_status' => $status,
                'live_url' => null,
            ];
        }

        return [
            'live_status' => $status,
            'live_url' => $url,
        ];
    }

    /**
     * @param  array<int, string|null>  $features
     */
    private function syncDigitalProductFeatures(DigitalProduct $product, array $features): void
    {
        $product->features()->delete();

        $order = 1;
        foreach ($features as $featureText) {
            $clean = trim((string) $featureText);
            if ($clean === '') {
                continue;
            }

            DigitalProductFeature::create([
                'digital_product_id' => $product->id,
                'feature_text' => $clean,
                'sort_order' => $order++,
            ]);
        }
    }

    private function syncPrimaryExternalLink(DigitalProduct $product, string $url, ?string $label): void
    {
        $host = parse_url($url, PHP_URL_HOST) ?: 'external';
        $platform = preg_replace('/^www\./i', '', strtolower((string) $host));
        $cleanLabel = isset($label) && trim($label) !== ''
            ? trim($label)
            : 'Beli di Lynk.id';

        $primaryLink = $product->primaryLink()->first();

        if ($primaryLink) {
            $primaryLink->update([
                'label' => $cleanLabel,
                'platform' => $platform,
                'url' => $url,
                'is_primary' => true,
                'is_active' => true,
            ]);

            return;
        }

        DigitalProductLink::create([
            'digital_product_id' => $product->id,
            'label' => $cleanLabel,
            'platform' => $platform,
            'url' => $url,
            'is_primary' => true,
            'is_active' => true,
        ]);
    }

    private function generateUniquePortfolioSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'karya-studio';
        $slug = $base;
        $counter = 2;

        while (
            PortfolioItem::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function generateUniqueDigitalSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produk-digital';
        $slug = $base;
        $counter = 2;

        while (
            DigitalProduct::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function generateNextDigitalCode(): string
    {
        $nextNumber = ((int) DigitalProduct::query()->max('id')) + 1;
        do {
            $candidate = 'DIG-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = DigitalProduct::query()->where('code', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    private function deleteLocalPublicFile(?string $path): void
    {
        $clean = trim((string) $path);
        if (
            $clean === '' ||
            str_starts_with($clean, 'http://') ||
            str_starts_with($clean, 'https://') ||
            str_starts_with($clean, '/')
        ) {
            return;
        }

        if (Storage::disk('public')->exists($clean)) {
            Storage::disk('public')->delete($clean);
        }
    }
}