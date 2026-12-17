<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\BlogPostPromotion;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class PublicBlogController extends Controller
{
    public function index(Request $request): Response
    {
        $selectedCategory = trim((string) $request->query('category', 'Semua')) ?: 'Semua';
        $searchQuery = trim((string) $request->query('q', ''));

        $publishedPosts = BlogPost::query()
            ->published()
            ->with('author:id,name')
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (BlogPost $post): array => $this->transformPostCard($post))
            ->values()
            ->all();

        $categories = collect($publishedPosts)
            ->pluck('category')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $featuredPost = collect($publishedPosts)->firstWhere('is_featured', true)
            ?? ($publishedPosts[0] ?? null);

        return Inertia::render('public/BlogIndex', [
            'posts' => $publishedPosts,
            'featuredPost' => $featuredPost,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'initialSearch' => $searchQuery,
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $post = BlogPost::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'author:id,name',
                'promotions' => fn ($query) => $query
                    ->with(['digitalProduct.primaryLink', 'service.category'])
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->firstOrFail();

        $viewedSessionKey = 'viewed_blog_posts';
        $viewedIds = $request->session()->get($viewedSessionKey, []);
        if (! in_array($post->id, $viewedIds, true)) {
            $post->increment('views_count');
            $post->refresh();
            $request->session()->put($viewedSessionKey, [...$viewedIds, $post->id]);
        }

        $adCards = $post->promotions
            ->map(fn (BlogPostPromotion $promo): ?array => $promo->toPublicAdCard())
            ->filter()
            ->values();

        $inArticleAds = $adCards
            ->where('placement', BlogPostPromotion::PLACEMENT_IN_ARTICLE)
            ->values()
            ->all();

        $bottomCardAds = $adCards
            ->where('placement', BlogPostPromotion::PLACEMENT_BOTTOM_CARD)
            ->values()
            ->all();

        $relatedPosts = BlogPost::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->with('author:id,name')
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$post->category])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (BlogPost $item): array => $this->transformPostCard($item))
            ->values()
            ->all();

        $canonicalUrl = url('/blog/' . $post->slug);
        $publishedDate = $post->published_at ?? $post->created_at;

        return Inertia::render('public/BlogShow', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'excerpt' => (string) ($post->excerpt ?? ''),
                'content' => (string) $post->content,
                'cover_image_url' => $post->cover_image_url,
                'cover_alt_text' => (string) ($post->cover_alt_text ?: $post->title),
                'focus_keywords' => (string) ($post->focus_keywords ?? ''),
                'reading_time_minutes' => (int) ($post->reading_time_minutes ?: 1),
                'views_count' => (int) $post->views_count,
                'is_featured' => (bool) $post->is_featured,
                'published_at_label' => $publishedDate?->translatedFormat('d M Y') ?? '',
                'published_at_iso' => $publishedDate?->toIso8601String() ?? '',
                'updated_at_iso' => $post->updated_at?->toIso8601String() ?? '',
                'author_name' => $post->author?->name ?? 'Tim Editorial Raffaw Studio',
            ],
            'seo' => [
                'title' => $post->effective_meta_title,
                'description' => $post->effective_meta_description,
                'keywords' => (string) ($post->focus_keywords ?? ''),
                'canonical_url' => $canonicalUrl,
                'og_image' => $post->cover_image_url ? url($post->cover_image_url) : '',
            ],
            'inArticleAds' => $inArticleAds,
            'bottomCardAds' => $bottomCardAds,
            'relatedPosts' => $relatedPosts,
        ]);
    }

    public function sitemap(): HttpResponse
    {
        $staticPaths = [
            ['loc' => url('/'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => url('/layanan'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => url('/portofolio'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => url('/produk-digital'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => url('/blog'), 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => url('/tentang-kami'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => url('/kontak'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => url('/ajukan'), 'changefreq' => 'monthly', 'priority' => '0.8'],
        ];

        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['slug', 'updated_at']);

        $posts = BlogPost::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['slug', 'published_at', 'updated_at']);

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($staticPaths as $entry) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . e($entry['loc']) . '</loc>';
            $xml[] = '    <changefreq>' . e($entry['changefreq']) . '</changefreq>';
            $xml[] = '    <priority>' . e($entry['priority']) . '</priority>';
            $xml[] = '  </url>';
        }

        foreach ($services as $service) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . e(url('/layanan/' . $service->slug)) . '</loc>';
            if ($service->updated_at) {
                $xml[] = '    <lastmod>' . e($service->updated_at->toAtomString()) . '</lastmod>';
            }
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>0.8</priority>';
            $xml[] = '  </url>';
        }

        foreach ($posts as $post) {
            $lastmod = $post->updated_at ?? $post->published_at;
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . e(url('/blog/' . $post->slug)) . '</loc>';
            if ($lastmod) {
                $xml[] = '    <lastmod>' . e($lastmod->toAtomString()) . '</lastmod>';
            }
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>0.8</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPostCard(BlogPost $post): array
    {
        $publishedDate = $post->published_at ?? $post->created_at;

        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'category' => $post->category,
            'excerpt' => $post->effective_meta_description,
            'cover_image_url' => $post->cover_image_url,
            'cover_alt_text' => (string) ($post->cover_alt_text ?: $post->title),
            'reading_time_minutes' => (int) ($post->reading_time_minutes ?: 1),
            'views_count' => (int) $post->views_count,
            'is_featured' => (bool) $post->is_featured,
            'published_at_label' => $publishedDate?->translatedFormat('d M Y') ?? '',
            'author_name' => $post->author?->name ?? 'Tim Editorial Raffaw Studio',
        ];
    }
}