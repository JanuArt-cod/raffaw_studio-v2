<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\DigitalProduct;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\BlogSeeder;
use Database\Seeders\PublicShowcaseSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_update_toggle_and_delete_blog_post_with_product_and_service_ads(): void
    {
        Storage::fake('public');

        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(BlogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $product = DigitalProduct::query()->published()->firstOrFail();
        $service = Service::query()->where('is_active', true)->firstOrFail();

        $indexResponse = $this->actingAs($owner)->get('/admin/blog');
        $indexResponse->assertStatus(200);
        $indexResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Blog')
            ->has('posts', 3)
            ->has('digitalProducts')
            ->has('services')
        );

        $cover = UploadedFile::fake()->image('panduan-cetak.jpg', 1200, 630);

        $storeResponse = $this->actingAs($owner)->post('/admin/blog', [
            'title' => 'Panduan Memilih Bahan Stiker Label Produk Anti Air',
            'category' => 'Percetakan & Kemasan',
            'excerpt' => 'Perbandingan stiker vinyl, bontax, dan transparan untuk kemasan botol dan pouch.',
            'content' => "## Perbedaan Bahan Stiker\n\nStiker vinyl tahan air dan cocok untuk produk dingin.",
            'cover_image' => $cover,
            'cover_alt_text' => 'Contoh bahan stiker label kemasan',
            'meta_title' => 'Panduan Bahan Stiker Label Produk Anti Air | Raffaw Studio',
            'meta_description' => 'Pelajari jenis bahan stiker label kemasan anti air untuk UMKM.',
            'focus_keywords' => 'stiker label anti air, cetak stiker kemasan',
            'is_featured' => true,
            'is_published' => true,
            'promotions' => [
                [
                    'promotable_type' => 'digital_product',
                    'digital_product_id' => $product->id,
                    'placement' => 'in_article',
                    'headline_override' => 'Gunakan Template Checklist Label Sebelum Cetak',
                    'cta_label_override' => 'Unduh Template',
                    'sort_order' => 1,
                ],
                [
                    'promotable_type' => 'service',
                    'service_id' => $service->id,
                    'placement' => 'bottom_card',
                    'headline_override' => 'Cetak Stiker Label Kemasan Custom',
                    'cta_label_override' => 'Pesan Cetak Sekarang',
                    'sort_order' => 2,
                ],
            ],
        ]);

        $storeResponse->assertRedirect('/admin/blog');
        $storeResponse->assertSessionHasNoErrors();

        $createdPost = BlogPost::query()
            ->with('promotions')
            ->where('slug', 'panduan-memilih-bahan-stiker-label-produk-anti-air')
            ->firstOrFail();

        $this->assertTrue($createdPost->is_published);
        $this->assertTrue($createdPost->is_featured);
        $this->assertNotNull($createdPost->cover_image_path);
        Storage::disk('public')->assertExists($createdPost->cover_image_path);
        $this->assertCount(2, $createdPost->promotions);

        // Update artikel & slot iklan
        $updateResponse = $this->actingAs($owner)->post("/admin/blog/{$createdPost->id}", [
            'title' => 'Panduan Lengkap Bahan Stiker Label Produk Anti Air',
            'slug' => 'panduan-memilih-bahan-stiker-label-produk-anti-air',
            'category' => 'Percetakan & Kemasan',
            'excerpt' => 'Ringkasan pembaruan bahan stiker.',
            'content' => "Konten artikel yang diperbarui secara lengkap untuk pembaca.",
            'is_featured' => false,
            'is_published' => true,
            'promotions' => [
                [
                    'promotable_type' => 'digital_product',
                    'digital_product_id' => $product->id,
                    'placement' => 'bottom_card',
                    'headline_override' => 'Promo Paket Template',
                    'cta_label_override' => 'Lihat Produk',
                    'sort_order' => 1,
                ],
            ],
        ]);

        $updateResponse->assertRedirect('/admin/blog');
        $updateResponse->assertSessionHasNoErrors();

        $createdPost->refresh();
        $this->assertSame('Panduan Lengkap Bahan Stiker Label Produk Anti Air', $createdPost->title);
        $this->assertCount(1, $createdPost->promotions);

        // Toggle publish -> draf
        $this->actingAs($owner)
            ->patch("/admin/blog/{$createdPost->id}/toggle-publish")
            ->assertRedirect('/admin/blog');

        $this->assertFalse((bool) $createdPost->fresh()->is_published);

        // Hapus artikel & berkas sampul
        $savedCoverPath = $createdPost->cover_image_path;
        $this->actingAs($owner)
            ->delete("/admin/blog/{$createdPost->id}")
            ->assertRedirect('/admin/blog');

        $this->assertDatabaseMissing('blog_posts', ['id' => $createdPost->id]);
        Storage::disk('public')->assertMissing($savedCoverPath);
    }

    public function test_promotion_slot_validation_rejects_missing_target_and_enforces_rbac(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(BlogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $invalidResponse = $this->actingAs($owner)->post('/admin/blog', [
            'title' => 'Artikel Dengan Slot Iklan Kosong',
            'category' => 'Tips Bisnis & UMKM',
            'content' => 'Isi artikel uji validasi slot iklan.',
            'promotions' => [
                [
                    'promotable_type' => 'digital_product',
                    'digital_product_id' => null,
                    'placement' => 'in_article',
                ],
            ],
        ]);

        $invalidResponse->assertSessionHasErrors('promotions.0.digital_product_id');

        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();
        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $post = BlogPost::query()->firstOrFail();

        $this->actingAs($staff)->get('/admin/blog')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/blog', [])->assertStatus(403);
        $this->actingAs($staff)->delete("/admin/blog/{$post->id}")->assertStatus(403);
    }
}