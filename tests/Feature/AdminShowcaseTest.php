<?php

namespace Tests\Feature;

use App\Models\DigitalProduct;
use App\Models\PortfolioItem;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PublicShowcaseSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_portfolios_with_image_upload_and_publish_toggle(): void
    {
        Storage::fake('public');
        $this->seed(RbacSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $indexResponse = $this->actingAs($owner)->get('/admin/portfolios');
        $indexResponse->assertStatus(200);
        $indexResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/PortfolioDigital')
            ->has('portfolios', 4)
            ->has('digitalProducts', 3)
            ->where('initialTab', 'portfolios')
        );

        $cover = UploadedFile::fake()->image('karya-arsitektur.png', 1200, 900);

        $storeResponse = $this->actingAs($owner)->post('/admin/portfolios', [
            'title' => 'Sistem Manajemen Logistik Terpadu',
            'category' => 'Pengembangan Sistem',
            'client_type' => 'Perusahaan',
            'description' => 'Dashboard monitoring armada dan distribusi gudang regional.',
            'project_year' => 2026,
            'is_featured' => true,
            'is_published' => true,
            'cover_image' => $cover,
        ]);

        $storeResponse->assertSessionHasNoErrors();

        $created = PortfolioItem::with('primaryMedia')
            ->where('title', 'Sistem Manajemen Logistik Terpadu')
            ->firstOrFail();

        $this->assertTrue($created->is_featured);
        $this->assertTrue($created->is_published);
        $this->assertNotNull($created->primaryMedia);
        Storage::disk('public')->assertExists($created->primaryMedia->storage_path);

        $toggleResponse = $this->actingAs($owner)
            ->patch("/admin/portfolios/{$created->id}/toggle-publish");
        $toggleResponse->assertSessionHasNoErrors();
        $this->assertFalse($created->fresh()->is_published);
    }

    public function test_super_admin_can_manage_digital_products_and_external_url_is_validated(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $invalidResponse = $this->actingAs($owner)->post('/admin/digital-products', [
            'name' => 'Template Tidak Valid',
            'category' => 'Kit Desain',
            'price_amount' => 99000,
            'external_url' => 'javascript:alert(1)',
        ]);
        $invalidResponse->assertSessionHasErrors('external_url');

        $storeResponse = $this->actingAs($owner)->post('/admin/digital-products', [
            'code' => 'DIG-010',
            'name' => 'Sistem Desain Komponen Monokrom UI',
            'category' => 'Kit Desain',
            'format_label' => 'Format Figma & Vue 3',
            'description' => 'Kumpulan komponen antarmuka monokrom siap pakai.',
            'price_amount' => 199000,
            'is_published' => true,
            'features' => [
                '40+ komponen antarmuka responsif',
                'Token tipografi & spasi terstruktur',
            ],
            'external_url' => 'https://lynk.id/raffawstudio/monochrome-ui-kit',
            'external_label' => 'Beli di Lynk.id',
        ]);

        $storeResponse->assertSessionHasNoErrors();

        $product = DigitalProduct::with(['features', 'primaryLink'])
            ->where('code', 'DIG-010')
            ->firstOrFail();

        $this->assertSame('Rp 199.000', $product->formatted_price);
        $this->assertCount(2, $product->features);
        $this->assertSame('https://lynk.id/raffawstudio/monochrome-ui-kit', $product->primaryLink?->url);
    }

    public function test_staff_without_showcase_permissions_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);

        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();
        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $this->actingAs($staff)->get('/admin/portfolios')->assertStatus(403);
        $this->actingAs($staff)->get('/admin/digital-products')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/portfolios', [])->assertStatus(403);
        $this->actingAs($staff)->post('/admin/digital-products', [])->assertStatus(403);
    }
}