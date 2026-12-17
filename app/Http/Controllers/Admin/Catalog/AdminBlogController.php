<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\BlogPostPromotion;
use App\Models\DigitalProduct;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminBlogController extends Controller
{
    public function index(): Response
    {
        $posts = BlogPost::query()
            ->with([
                'author:id,name',
                'promotions.digitalProduct.primaryLink',
                'promotions.service.category',
            ])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (BlogPost $post): array {
                $promotions = $post->promotions
                    ->map(function (BlogPostPromotion $promo): array {
                        $isDigital = $promo->promotable_type === BlogPostPromotion::TYPE_DIGITAL_PRODUCT;
                        $targetName = $isDigital
                            ? ($promo->digitalProduct?->name ?? 'Produk Digital Terhapus')
                            : ($promo->service?->name ?? 'Layanan Terhapus');
                        $targetAvailable = $isDigital
                            ? (bool) ($promo->digitalProduct?->is_published ?? false)
                            : (bool) ($promo->service?->is_active ?? false);

                        return [
                            'id' => $promo->id,
                            'promotable_type' => $promo->promotable_type,
                            'digital_product_id' => $promo->digital_product_id,
                            'service_id' => $promo->service_id,
                            'placement' => $promo->placement,
                            'headline_override' => $promo->headline_override ?? '',
                            'cta_label_override' => $promo->cta_label_override ?? '',
                            'sort_order' => (int) $promo->sort_order,
                            'target_name' => $targetName,
                            'target_available' => $targetAvailable,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'category' => $post->category,
                    'excerpt' => $post->excerpt ?? '',
                    'content' => $post->content,
                    'cover_image_url' => $post->cover_image_url,
                    'cover_alt_text' => $post->cover_alt_text ?? '',
                    'meta_title' => $post->meta_title ?? '',
                    'meta_description' => $post->meta_description ?? '',
                    'focus_keywords' => $post->focus_keywords ?? '',
                    'reading_time_minutes' => (int) $post->reading_time_minutes,
                    'views_count' => (int) $post->views_count,
                    'is_featured' => (bool) $post->is_featured,
                    'is_published' => (bool) $post->is_published,
                    'published_at' => $post->published_at?->format('Y-m-d\TH:i') ?? '',
                    'published_at_label' => $post->published_at?->format('d M Y') ?? 'Belum Dijadwalkan',
                    'author_name' => $post->author?->name ?? 'Admin Studio',
                    'promotions' => $promotions,
                ];
            })
            ->values()
            ->all();

        $digitalProducts = DigitalProduct::query()
            ->with('primaryLink')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (DigitalProduct $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'category' => $product->category,
                'formatted_price' => $product->formatted_price,
                'is_published' => (bool) $product->is_published,
                'external_url' => $product->primaryLink?->url ?? '',
            ])
            ->values()
            ->all();

        $services = Service::query()
            ->with('category:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'code' => $service->code,
                'name' => $service->name,
                'category_name' => $service->category?->name ?? 'Layanan',
                'formatted_price' => $service->formatted_price,
                'is_active' => (bool) $service->is_active,
            ])
            ->values()
            ->all();

        $defaultCategories = [
            'Percetakan & Kemasan',
            'Desain Grafis & Branding',
            'Sistem & Website',
            'Tips Bisnis & UMKM',
        ];

        $existingCategories = collect($posts)
            ->pluck('category')
            ->filter(fn ($cat): bool => is_string($cat) && trim($cat) !== '')
            ->values()
            ->all();

        $blogCategories = array_values(array_unique([...$defaultCategories, ...$existingCategories]));

        return Inertia::render('admin/Blog', [
            'posts' => $posts,
            'digitalProducts' => $digitalProducts,
            'services' => $services,
            'blogCategories' => $blogCategories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBlogPayload($request);

        DB::transaction(function () use ($request, $validated): void {
            $title = trim($validated['title']);
            $rawSlug = trim((string) ($validated['slug'] ?? ''));
            $slug = $rawSlug !== ''
                ? $this->generateUniqueSlug($rawSlug)
                : $this->generateUniqueSlug($title);

            $isPublished = (bool) ($validated['is_published'] ?? false);
            $publishedAt = $this->resolvePublishedAt($validated['published_at'] ?? null, $isPublished, null);

            $coverPath = $request->hasFile('cover_image')
                ? $request->file('cover_image')->store('blog-covers', 'public')
                : null;

            $post = BlogPost::create([
                'author_id' => $request->user()?->id,
                'title' => $title,
                'slug' => $slug,
                'category' => trim($validated['category']),
                'excerpt' => $this->nullableTrimmed($validated['excerpt'] ?? null),
                'content' => trim($validated['content']),
                'cover_image_path' => $coverPath,
                'cover_alt_text' => $this->nullableTrimmed($validated['cover_alt_text'] ?? null) ?? $title,
                'meta_title' => $this->nullableTrimmed($validated['meta_title'] ?? null),
                'meta_description' => $this->nullableTrimmed($validated['meta_description'] ?? null),
                'focus_keywords' => $this->nullableTrimmed($validated['focus_keywords'] ?? null),
                'reading_time_minutes' => BlogPost::estimateReadingTime($validated['content']),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_published' => $isPublished,
                'published_at' => $publishedAt,
            ]);

            $this->syncPromotions($post, $validated['promotions'] ?? []);
        });

        return redirect()
            ->route('admin.blog.index')
            ->with('status', 'Artikel blog baru berhasil disimpan.');
    }

    public function update(Request $request, BlogPost $blogPost): RedirectResponse
    {
        $validated = $this->validateBlogPayload($request, $blogPost);

        DB::transaction(function () use ($request, $blogPost, $validated): void {
            $title = trim($validated['title']);
            $rawSlug = trim((string) ($validated['slug'] ?? ''));
            if ($rawSlug !== '') {
                $slug = $this->generateUniqueSlug($rawSlug, $blogPost->id);
            } elseif ($blogPost->title !== $title) {
                $slug = $this->generateUniqueSlug($title, $blogPost->id);
            } else {
                $slug = $blogPost->slug;
            }

            $coverPath = $blogPost->cover_image_path;
            if ($request->boolean('remove_cover_image')) {
                $this->deleteLocalPublicFile($coverPath);
                $coverPath = null;
            }

            if ($request->hasFile('cover_image')) {
                $this->deleteLocalPublicFile($coverPath);
                $coverPath = $request->file('cover_image')->store('blog-covers', 'public');
            }

            $isPublished = (bool) ($validated['is_published'] ?? false);
            $publishedAt = $this->resolvePublishedAt(
                $validated['published_at'] ?? null,
                $isPublished,
                $blogPost->published_at
            );

            $blogPost->update([
                'title' => $title,
                'slug' => $slug,
                'category' => trim($validated['category']),
                'excerpt' => $this->nullableTrimmed($validated['excerpt'] ?? null),
                'content' => trim($validated['content']),
                'cover_image_path' => $coverPath,
                'cover_alt_text' => $this->nullableTrimmed($validated['cover_alt_text'] ?? null) ?? $title,
                'meta_title' => $this->nullableTrimmed($validated['meta_title'] ?? null),
                'meta_description' => $this->nullableTrimmed($validated['meta_description'] ?? null),
                'focus_keywords' => $this->nullableTrimmed($validated['focus_keywords'] ?? null),
                'reading_time_minutes' => BlogPost::estimateReadingTime($validated['content']),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_published' => $isPublished,
                'published_at' => $publishedAt,
            ]);

            $this->syncPromotions($blogPost, $validated['promotions'] ?? []);
        });

        return redirect()
            ->route('admin.blog.index')
            ->with('status', "Artikel \"{$blogPost->title}\" berhasil diperbarui.");
    }

    public function togglePublish(BlogPost $blogPost): RedirectResponse
    {
        $nextPublished = ! $blogPost->is_published;

        $blogPost->update([
            'is_published' => $nextPublished,
            'published_at' => $nextPublished && ! $blogPost->published_at
                ? now()
                : $blogPost->published_at,
        ]);

        $statusLabel = $nextPublished ? 'diterbitkan ke website publik' : 'dikembalikan ke draf';

        return redirect()
            ->route('admin.blog.index')
            ->with('status', "Artikel \"{$blogPost->title}\" berhasil {$statusLabel}.");
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $title = $blogPost->title;

        DB::transaction(function () use ($blogPost): void {
            $this->deleteLocalPublicFile($blogPost->cover_image_path);
            $blogPost->delete();
        });

        return redirect()
            ->route('admin.blog.index')
            ->with('status', "Artikel \"{$title}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBlogPayload(Request $request, ?BlogPost $ignorePost = null): array
    {
        $input = $request->all();
        if (isset($input['slug']) && trim((string) $input['slug']) !== '') {
            $input['slug'] = Str::slug((string) $input['slug']);
        }

        $validator = Validator::make($input, [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                Rule::unique('blog_posts', 'slug')->ignore($ignorePost?->id),
            ],
            'category' => ['required', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string', 'max:100000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_cover_image' => ['nullable', 'boolean'],
            'cover_alt_text' => ['nullable', 'string', 'max:200'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keywords' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'promotions' => ['nullable', 'array', 'max:6'],
            'promotions.*.promotable_type' => [
                'required',
                'string',
                Rule::in([BlogPostPromotion::TYPE_DIGITAL_PRODUCT, BlogPostPromotion::TYPE_SERVICE]),
            ],
            'promotions.*.digital_product_id' => ['nullable', 'integer', 'exists:digital_products,id'],
            'promotions.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'promotions.*.placement' => [
                'required',
                'string',
                Rule::in([BlogPostPromotion::PLACEMENT_IN_ARTICLE, BlogPostPromotion::PLACEMENT_BOTTOM_CARD]),
            ],
            'promotions.*.headline_override' => ['nullable', 'string', 'max:180'],
            'promotions.*.cta_label_override' => ['nullable', 'string', 'max:80'],
            'promotions.*.sort_order' => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [
            'title.required' => 'Judul artikel wajib diisi.',
            'slug.unique' => 'Slug URL artikel sudah digunakan artikel lain.',
            'category.required' => 'Kategori artikel wajib dipilih atau diisi.',
            'content.required' => 'Isi artikel wajib ditulis.',
            'cover_image.image' => 'Gambar sampul harus berupa berkas gambar yang valid.',
            'cover_image.mimes' => 'Format gambar sampul yang didukung: JPG, PNG, atau WEBP.',
            'cover_image.max' => 'Ukuran gambar sampul maksimal 5 MB.',
            'promotions.max' => 'Maksimal 6 slot iklan produk/layanan per artikel.',
            'promotions.*.promotable_type.in' => 'Jenis promosi harus Produk Digital atau Layanan Studio.',
            'promotions.*.placement.in' => 'Posisi slot iklan harus Tengah Artikel atau Kartu Akhir Artikel.',
            'promotions.*.digital_product_id.exists' => 'Produk digital yang dipilih tidak ditemukan.',
            'promotions.*.service_id.exists' => 'Layanan yang dipilih tidak ditemukan.',
        ]);

        $validator->after(function ($validator) use ($input): void {
            $promotions = $input['promotions'] ?? [];
            if (! is_array($promotions)) {
                return;
            }

            foreach ($promotions as $index => $promo) {
                if (! is_array($promo)) {
                    continue;
                }

                $type = (string) ($promo['promotable_type'] ?? '');
                if ($type === BlogPostPromotion::TYPE_DIGITAL_PRODUCT && empty($promo['digital_product_id'])) {
                    $validator->errors()->add(
                        "promotions.{$index}.digital_product_id",
                        'Pilih produk digital untuk slot iklan ini.'
                    );
                }

                if ($type === BlogPostPromotion::TYPE_SERVICE && empty($promo['service_id'])) {
                    $validator->errors()->add(
                        "promotions.{$index}.service_id",
                        'Pilih layanan studio untuk slot iklan ini.'
                    );
                }
            }
        });

        return $validator->validate();
    }

    /**
     * @param  array<int, array<string, mixed>>  $promotions
     */
    private function syncPromotions(BlogPost $post, array $promotions): void
    {
        $post->promotions()->delete();

        $order = 1;
        foreach ($promotions as $promo) {
            $type = (string) ($promo['promotable_type'] ?? '');
            $isDigital = $type === BlogPostPromotion::TYPE_DIGITAL_PRODUCT;

            $digitalProductId = $isDigital ? (int) ($promo['digital_product_id'] ?? 0) : null;
            $serviceId = ! $isDigital ? (int) ($promo['service_id'] ?? 0) : null;

            if ($isDigital && ! $digitalProductId) {
                continue;
            }

            if (! $isDigital && ! $serviceId) {
                continue;
            }

            BlogPostPromotion::create([
                'blog_post_id' => $post->id,
                'promotable_type' => $type,
                'digital_product_id' => $digitalProductId,
                'service_id' => $serviceId,
                'placement' => (string) ($promo['placement'] ?? BlogPostPromotion::PLACEMENT_IN_ARTICLE),
                'headline_override' => $this->nullableTrimmed($promo['headline_override'] ?? null),
                'cta_label_override' => $this->nullableTrimmed($promo['cta_label_override'] ?? null),
                'sort_order' => isset($promo['sort_order']) ? max(1, (int) $promo['sort_order']) : $order,
            ]);

            $order++;
        }
    }

    private function resolvePublishedAt(?string $rawDate, bool $isPublished, ?Carbon $existingPublishedAt): ?Carbon
    {
        $clean = trim((string) $rawDate);
        if ($clean !== '') {
            return Carbon::parse($clean);
        }

        if ($isPublished) {
            return $existingPublishedAt ?? now();
        }

        return $existingPublishedAt;
    }

    private function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'artikel-raffaw-studio';
        $slug = $base;
        $counter = 2;

        while (
            BlogPost::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        $clean = trim((string) ($value ?? ''));

        return $clean !== '' ? $clean : null;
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