<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\BlogPostPromotion;
use App\Models\Permission;
use Database\Seeders\BlogSeeder;
use Database\Seeders\PublicShowcaseSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_seeder_seeds_articles_promotions_and_permissions_idempotently(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);

        $this->seed(BlogSeeder::class);
        $this->seed(BlogSeeder::class);

        $this->assertSame(3, BlogPost::query()->count());
        $this->assertSame(6, BlogPostPromotion::query()->count());
        $this->assertSame(4, Permission::query()->where('module', 'blog')->count());

        $featuredPost = BlogPost::query()
            ->with(['promotions.digitalProduct.primaryLink', 'promotions.service.category'])
            ->where('slug', 'kesalahan-file-pra-cetak-kemasan-umkm')
            ->firstOrFail();

        $this->assertTrue($featuredPost->is_featured);
        $this->assertTrue($featuredPost->is_published);
        $this->assertGreaterThanOrEqual(1, $featuredPost->reading_time_minutes);
        $this->assertCount(2, $featuredPost->promotions);

        $inArticleAd = $featuredPost->promotions
            ->firstWhere('placement', BlogPostPromotion::PLACEMENT_IN_ARTICLE)
            ?->toPublicAdCard();

        $this->assertNotNull($inArticleAd);
        $this->assertSame(BlogPostPromotion::TYPE_DIGITAL_PRODUCT, $inArticleAd['type']);
        $this->assertTrue($inArticleAd['is_external']);
        $this->assertStringStartsWith('https://', $inArticleAd['cta_url']);

        $bottomAd = $featuredPost->promotions
            ->firstWhere('placement', BlogPostPromotion::PLACEMENT_BOTTOM_CARD)
            ?->toPublicAdCard();

        $this->assertNotNull($bottomAd);
        $this->assertSame(BlogPostPromotion::TYPE_SERVICE, $bottomAd['type']);
        $this->assertFalse($bottomAd['is_external']);
        $this->assertStringStartsWith('/ajukan?service=', $bottomAd['cta_url']);
    }

    public function test_unpublished_promoted_product_is_hidden_from_public_ad_card(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(BlogSeeder::class);

        $promo = BlogPostPromotion::query()
            ->with('digitalProduct')
            ->where('promotable_type', BlogPostPromotion::TYPE_DIGITAL_PRODUCT)
            ->firstOrFail();

        $promo->digitalProduct->update(['is_published' => false]);
        $promo->refresh();

        $this->assertNull($promo->toPublicAdCard());
    }
}