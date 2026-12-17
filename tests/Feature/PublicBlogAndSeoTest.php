<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\DigitalProduct;
use App\Models\Service;
use Database\Seeders\BlogSeeder;
use Database\Seeders\PublicShowcaseSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicBlogAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_blog_index_shows_only_published_articles(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(BlogSeeder::class);

        BlogPost::create([
            'title' => 'Artikel Draf Rahasia Belum Terbit',
            'slug' => 'artikel-draf-rahasia-belum-terbit',
            'category' => 'Sistem & Website',
            'content' => 'Konten draf yang tidak boleh tampil di publik.',
            'is_published' => false,
        ]);

        $response = $this->get('/blog');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('public/BlogIndex')
            ->has('posts', 3)
            ->has('featuredPost')
            ->has('categories')
        );
    }

    public function test_public_blog_show_renders_in_article_and_bottom_ads_and_tracks_views(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(BlogSeeder::class);

        $post = BlogPost::query()
            ->where('slug', 'kesalahan-file-pra-cetak-kemasan-umkm')
            ->firstOrFail();

        $initialViews = (int) $post->views_count;

        $response = $this->get('/blog/' . $post->slug);
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('public/BlogShow')
            ->where('post.slug', $post->slug)
            ->has('seo.title')
            ->has('seo.canonical_url')
            ->has('inArticleAds', 1)
            ->has('bottomCardAds', 1)
            ->has('relatedPosts', 2)
        );

        $this->assertSame($initialViews + 1, (int) $post->fresh()->views_count);

        // Pastikan artikel draf mengembalikan 404
        $draft = BlogPost::create([
            'title' => 'Draf Internal',
            'slug' => 'draf-internal-uji-404',
            'category' => 'Tips Bisnis & UMKM',
            'content' => 'Tidak boleh diakses publik.',
            'is_published' => false,
        ]);

        $this->get('/blog/' . $draft->slug)->assertStatus(404);
    }

    public function test_unpublished_product_or_inactive_service_ad_is_automatically_filtered_out(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(BlogSeeder::class);

        $post = BlogPost::query()
            ->with('promotions')
            ->where('slug', 'kesalahan-file-pra-cetak-kemasan-umkm')
            ->firstOrFail();

        $productPromo = $post->promotions->firstWhere('promotable_type', 'digital_product');
        $servicePromo = $post->promotions->firstWhere('promotable_type', 'service');

        DigitalProduct::where('id', $productPromo->digital_product_id)->update(['is_published' => false]);
        Service::where('id', $servicePromo->service_id)->update(['is_active' => false]);

        $response = $this->get('/blog/' . $post->slug);
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('public/BlogShow')
            ->has('inArticleAds', 0)
            ->has('bottomCardAds', 0)
        );
    }

    public function test_sitemap_xml_contains_published_blog_posts_and_excludes_drafts(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(BlogSeeder::class);

        BlogPost::create([
            'title' => 'Draf Tidak Masuk Sitemap',
            'slug' => 'draf-tidak-masuk-sitemap',
            'category' => 'Tips Bisnis & UMKM',
            'content' => 'Konten draf.',
            'is_published' => false,
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('/blog/kesalahan-file-pra-cetak-kemasan-umkm', false);
        $response->assertDontSee('/blog/draf-tidak-masuk-sitemap', false);
    }
}