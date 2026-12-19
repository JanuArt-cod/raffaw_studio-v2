<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\DigitalProduct;
use App\Models\PortfolioItem;
use App\Models\PortfolioMedia;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class AdminSiteSettingController extends Controller
{
    private const TIKTOK_THUMBNAIL_DIR = 'site-settings/tiktok-thumbnails';

    public function edit(): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => SiteSetting::allAsMap(),
            'settingItems' => SiteSetting::orderedItems(),
            'publicContentStats' => $this->gatherPublicContentStats(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $optionalUrls = [
            'google_maps_embed_url',
            'tiktok_url',
            'instagram_url',
            'youtube_url',
            'linkedin_url',
        ];

        $normalizedInput = [];
        foreach ($optionalUrls as $urlKey) {
            if ($request->exists($urlKey)) {
                $raw = trim((string) $request->input($urlKey, ''));
                if ($urlKey === 'google_maps_embed_url' && preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $matches)) {
                    $raw = trim($matches[1]);
                }
                $cleaned = preg_replace('/\s*\(placeholder\)\s*$/i', '', $raw) ?? $raw;
                $normalizedInput[$urlKey] = $cleaned === '' ? null : $cleaned;
            }
        }

        if ($request->exists('digital_products_store_url')) {
            $rawStore = trim((string) $request->input('digital_products_store_url', ''));
            $normalizedInput['digital_products_store_url'] = preg_replace('/\s*\(placeholder\)\s*$/i', '', $rawStore) ?? $rawStore;
        }

        if ($normalizedInput !== []) {
            $request->merge($normalizedInput);
        }

        $validated = $request->validate([
            'studio_name' => ['required', 'string', 'max:120'],
            'studio_tagline' => ['required', 'string', 'max:200'],
            'whatsapp_number' => ['required', 'string', 'max:80'],
            'submission_email' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $raw = trim((string) $value);
                    $normalized = preg_replace('/\s*\(placeholder\)\s*$/i', '', $raw) ?? $raw;
                    if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
                        $fail('Format email penerimaan materi tidak valid.');
                    }
                },
            ],
            'studio_address' => ['nullable', 'string', 'max:255'],
            'operational_hours' => ['nullable', 'string', 'max:120'],
            'google_maps_embed_url' => ['nullable', 'url:http,https', 'max:1000'],
            'tiktok_url' => ['nullable', 'url:http,https', 'max:255'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'client_file_instructions' => ['required', 'string', 'max:1000'],
            'digital_products_store_url' => ['required', 'url:http,https', 'max:255'],
            'running_text_enabled' => ['nullable', 'boolean'],
            'running_text_items' => ['nullable', 'string', 'max:1000'],
            'tiktok_videos_json' => ['nullable', 'string', 'max:10000'],
            'tiktok_thumbnails' => ['nullable', 'array', 'max:20'],
            'tiktok_thumbnails.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'google_reviews_json' => ['nullable', 'string', 'max:10000'],
        ], [
            'studio_name.required' => 'Nama studio wajib diisi.',
            'studio_tagline.required' => 'Tagline studio wajib diisi.',
            'whatsapp_number.required' => 'Nomor WhatsApp resmi studio wajib diisi.',
            'submission_email.required' => 'Email penerimaan materi wajib diisi.',
            'google_maps_embed_url.url' => 'URL embed Google Maps harus berupa tautan HTTP/HTTPS yang valid.',
            'client_file_instructions.required' => 'Instruksi pengiriman berkas klien wajib diisi.',
            'digital_products_store_url.required' => 'Tautan toko produk digital wajib diisi.',
            'digital_products_store_url.url' => 'Tautan toko produk digital harus berupa URL HTTP/HTTPS yang valid.',
            'tiktok_thumbnails.array' => 'Format lampiran thumbnail video tidak valid.',
            'tiktok_thumbnails.*.image' => 'Thumbnail video harus berupa berkas gambar yang valid.',
            'tiktok_thumbnails.*.mimes' => 'Thumbnail video harus berformat JPG, PNG, atau WEBP.',
            'tiktok_thumbnails.*.max' => 'Ukuran setiap thumbnail video maksimal 2 MB.',
        ]);

        $defaults = SiteSetting::defaults();
        $existing = SiteSetting::query()->pluck('value', 'key')->all();

        $previousThumbnailPaths = $this->extractManagedTiktokThumbnailPaths(
            (string) ($existing['tiktok_videos_json'] ?? '[]')
        );
        $uploadedThumbnails = $request->file('tiktok_thumbnails', []);
        if (! is_array($uploadedThumbnails)) {
            $uploadedThumbnails = [];
        }

        $normalizedTiktokJson = null;
        $newlyStoredPaths = [];
        $pathsToDeleteAfterCommit = [];

        if ($request->exists('tiktok_videos_json')) {
            $result = $this->normalizeTiktokVideosJson(
                $validated['tiktok_videos_json'] ?? '',
                $uploadedThumbnails,
                $previousThumbnailPaths
            );
            $normalizedTiktokJson = $result['json'];
            $newlyStoredPaths = $result['stored_paths'];
            $pathsToDeleteAfterCommit = array_values(array_diff(
                $previousThumbnailPaths,
                $result['retained_paths']
            ));
        }

        try {
            DB::transaction(function () use ($request, $validated, $defaults, $existing, $normalizedTiktokJson): void {
                foreach ($defaults as $key => $definition) {
                    if ($key === 'running_text_enabled') {
                        $newValue = $request->exists($key)
                            ? ($request->boolean($key) ? '1' : '0')
                            : (string) ($existing[$key] ?? $definition['value']);
                    } elseif ($key === 'tiktok_videos_json' && $normalizedTiktokJson !== null) {
                        $newValue = $normalizedTiktokJson;
                    } elseif ($request->exists($key)) {
                        $newValue = trim((string) ($validated[$key] ?? ''));
                    } else {
                        $newValue = (string) ($existing[$key] ?? $definition['value']);
                    }

                    $isPlaceholder = stripos($newValue, 'placeholder') !== false;

                    SiteSetting::updateOrCreate(
                        ['key' => $key],
                        [
                            'group' => $definition['group'],
                            'label' => $definition['label'],
                            'value' => $newValue,
                            'is_placeholder' => $isPlaceholder,
                        ]
                    );
                }
            });
        } catch (Throwable $exception) {
            foreach ($newlyStoredPaths as $storedPath) {
                $this->deletePublicStorageFile($storedPath);
            }

            throw $exception;
        }

        foreach ($pathsToDeleteAfterCommit as $obsoletePath) {
            $this->deletePublicStorageFile($obsoletePath);
        }

        return back()->with('status', 'Pengaturan identitas studio dan operasional berhasil disimpan.');
    }

    public function resetPublicContent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'string', Rule::in(['services', 'digital_products', 'portfolios', 'all'])],
            'confirmation_text' => ['required', 'string', 'in:RESET'],
        ], [
            'target.required' => 'Target konten reset wajib dipilih.',
            'target.in' => 'Target konten reset tidak valid.',
            'confirmation_text.required' => 'Ketik RESET untuk mengonfirmasi penghapusan konten.',
            'confirmation_text.in' => 'Teks konfirmasi harus berisi kata RESET dengan huruf kapital.',
        ]);

        $target = $validated['target'];
        $summaryParts = [];

        DB::transaction(function () use ($target, &$summaryParts): void {
            if ($target === 'services' || $target === 'all') {
                $serviceResult = $this->resetServicesContent();
                $summaryParts[] = $serviceResult;
            }

            if ($target === 'digital_products' || $target === 'all') {
                $productCount = $this->resetDigitalProductsContent();
                $summaryParts[] = "{$productCount} produk digital dihapus";
            }

            if ($target === 'portfolios' || $target === 'all') {
                $portfolioCount = $this->resetPortfoliosContent();
                $summaryParts[] = "{$portfolioCount} item portofolio dihapus";
            }
        });

        $labelMap = [
            'services' => 'Layanan Publik',
            'digital_products' => 'Produk Digital',
            'portfolios' => 'Portofolio Karya',
            'all' => 'Seluruh Konten Publik (Layanan, Produk Digital, & Portofolio)',
        ];

        $detail = implode('; ', array_filter($summaryParts));

        return back()->with('status', "Reset {$labelMap[$target]} selesai ({$detail}).");
    }

    /**
     * @param  array<int|string, mixed>  $uploadedThumbnails
     * @param  list<string>  $previousThumbnailPaths
     * @return array{json: string, stored_paths: list<string>, retained_paths: list<string>}
     */
    private function normalizeTiktokVideosJson(
        ?string $raw,
        array $uploadedThumbnails = [],
        array $previousThumbnailPaths = []
    ): array {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return [
                'json' => '[]',
                'stored_paths' => [],
                'retained_paths' => [],
            ];
        }

        $items = [];
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            $items = $decoded;
        } else {
            $lines = preg_split('/\r?\n/', $trimmed) ?: [];
            foreach ($lines as $line) {
                $lineUrl = trim($line);
                if ($lineUrl !== '') {
                    $items[] = ['url' => $lineUrl, 'title' => ''];
                }
            }
        }

        $normalized = [];
        $storedPaths = [];
        $retainedPaths = [];
        $normalizedIndex = 0;

        try {
            foreach ($items as $item) {
                if (is_string($item)) {
                    $url = trim($item);
                    $title = '';
                    $videoId = '';
                    $candidateThumbnailPath = '';
                    $candidateThumbnailUrl = '';
                } elseif (is_array($item)) {
                    $url = trim((string) ($item['url'] ?? $item['video_url'] ?? ''));
                    $title = trim((string) ($item['title'] ?? $item['caption'] ?? ''));
                    $videoId = trim((string) ($item['video_id'] ?? ''));
                    $candidateThumbnailPath = trim((string) ($item['thumbnail_path'] ?? ''));
                    $candidateThumbnailUrl = trim((string) ($item['thumbnail_url'] ?? $item['cover_url'] ?? $item['poster_url'] ?? ''));
                } else {
                    continue;
                }

                if ($url === '') {
                    continue;
                }

                if ($videoId === '' && preg_match('/\/(?:video|v|embed\/v2|player\/v1)\/(\d+)/i', $url, $matches)) {
                    $videoId = $matches[1];
                }

                $entry = [
                    'url' => $url,
                    'title' => $title,
                ];

                if ($videoId !== '') {
                    $entry['video_id'] = $videoId;
                }

                $uploadedFile = $uploadedThumbnails[$normalizedIndex] ?? null;
                if ($uploadedFile instanceof UploadedFile) {
                    $storedPath = $uploadedFile->store(self::TIKTOK_THUMBNAIL_DIR, 'public');
                    if ($storedPath === false) {
                        throw new RuntimeException('Gagal menyimpan berkas thumbnail video ke storage.');
                    }
                    $storedPaths[] = $storedPath;
                    $retainedPaths[] = $storedPath;
                    $entry['thumbnail_path'] = $storedPath;
                    $entry['thumbnail_url'] = '/storage/'.ltrim($storedPath, '/');
                } elseif ($this->isAllowedManagedThumbnailPath($candidateThumbnailPath, $previousThumbnailPaths)) {
                    $retainedPaths[] = $candidateThumbnailPath;
                    $entry['thumbnail_path'] = $candidateThumbnailPath;
                    $entry['thumbnail_url'] = '/storage/'.ltrim($candidateThumbnailPath, '/');
                } elseif ($this->isSafeThumbnailUrl($candidateThumbnailUrl)) {
                    $entry['thumbnail_url'] = $candidateThumbnailUrl;
                }

                $normalized[] = $entry;
                $normalizedIndex++;
            }
        } catch (Throwable $exception) {
            foreach ($storedPaths as $storedPath) {
                $this->deletePublicStorageFile($storedPath);
            }

            throw $exception;
        }

        return [
            'json' => json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]',
            'stored_paths' => $storedPaths,
            'retained_paths' => array_values(array_unique($retainedPaths)),
        ];
    }

    /**
     * @return list<string>
     */
    private function extractManagedTiktokThumbnailPaths(string $rawJson): array
    {
        $decoded = json_decode(trim($rawJson), true);
        if (! is_array($decoded)) {
            return [];
        }

        $paths = [];
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }

            $path = trim((string) ($item['thumbnail_path'] ?? ''));
            if (
                $path !== '' &&
                ! str_contains($path, '..') &&
                ! str_contains($path, '\\') &&
                str_starts_with($path, self::TIKTOK_THUMBNAIL_DIR.'/')
            ) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  list<string>  $previousPaths
     */
    private function isAllowedManagedThumbnailPath(string $path, array $previousPaths): bool
    {
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return false;
        }

        if (! str_starts_with($path, self::TIKTOK_THUMBNAIL_DIR.'/')) {
            return false;
        }

        return in_array($path, $previousPaths, true);
    }

    private function isSafeThumbnailUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '//')) {
            return false;
        }

        return (bool) preg_match('/^(https?:\/\/|\/)/i', $url);
    }

    /**
     * @return array<string, int>
     */
    private function gatherPublicContentStats(): array
    {
        return [
            'services_total' => Schema::hasTable('services') ? Service::query()->count() : 0,
            'services_active' => Schema::hasTable('services') ? Service::query()->where('is_active', true)->count() : 0,
            'digital_products_total' => Schema::hasTable('digital_products') ? DigitalProduct::query()->count() : 0,
            'digital_products_published' => Schema::hasTable('digital_products') ? DigitalProduct::query()->where('is_published', true)->count() : 0,
            'portfolios_total' => Schema::hasTable('portfolio_items') ? PortfolioItem::query()->count() : 0,
            'portfolios_published' => Schema::hasTable('portfolio_items') ? PortfolioItem::query()->where('is_published', true)->count() : 0,
        ];
    }

    private function resetServicesContent(): string
    {
        if (! Schema::hasTable('services')) {
            return '0 layanan diproses';
        }

        $referencedIds = collect();

        foreach (['inquiries', 'orders', 'quotation_items'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'service_id')) {
                $ids = DB::table($table)
                    ->whereNotNull('service_id')
                    ->pluck('service_id');
                $referencedIds = $referencedIds->merge($ids);
            }
        }

        $protectedIds = $referencedIds->map(fn ($id): int => (int) $id)->unique()->values()->all();

        $deactivatedCount = 0;
        if ($protectedIds !== []) {
            $deactivatedCount = Service::query()
                ->whereIn('id', $protectedIds)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $deletableQuery = Service::query();
        if ($protectedIds !== []) {
            $deletableQuery->whereNotIn('id', $protectedIds);
        }

        $deletedCount = (clone $deletableQuery)->count();
        $deletableQuery->delete();

        if (Schema::hasTable('service_categories')) {
            ServiceCategory::query()->doesntHave('services')->delete();
        }

        if ($deactivatedCount > 0) {
            return "{$deletedCount} layanan dihapus & {$deactivatedCount} layanan bertransaksi dinonaktifkan dari publik";
        }

        return "{$deletedCount} layanan dihapus";
    }

    private function resetDigitalProductsContent(): int
    {
        if (! Schema::hasTable('digital_products')) {
            return 0;
        }

        $products = DigitalProduct::query()->get(['id', 'thumbnail_path']);
        $count = $products->count();

        foreach ($products as $product) {
            $this->deletePublicStorageFile($product->thumbnail_path);
        }

        DigitalProduct::query()->delete();

        return $count;
    }

    private function resetPortfoliosContent(): int
    {
        if (! Schema::hasTable('portfolio_items')) {
            return 0;
        }

        $count = PortfolioItem::query()->count();

        if (Schema::hasTable('portfolio_media')) {
            $mediaList = PortfolioMedia::query()->get(['id', 'storage_path']);
            foreach ($mediaList as $media) {
                $this->deletePublicStorageFile($media->storage_path);
            }
        }

        PortfolioItem::query()->delete();

        return $count;
    }

    private function deletePublicStorageFile(?string $path): void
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