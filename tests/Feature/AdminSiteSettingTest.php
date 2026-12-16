<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminSiteSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_setting_seeder_seeds_defaults_and_is_idempotent(): void
    {
        $this->seed(SiteSettingSeeder::class);

        SiteSetting::where('key', 'studio_name')->update(['value' => 'Raffaw Creative Studio']);

        $this->seed(SiteSettingSeeder::class);

        $this->assertDatabaseCount('site_settings', count(SiteSetting::defaults()));
        $this->assertDatabaseHas('site_settings', [
            'key' => 'studio_name',
            'value' => 'Raffaw Creative Studio',
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'whatsapp_number',
            'is_placeholder' => true,
        ]);
    }

    public function test_super_admin_can_view_and_update_site_settings(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(SiteSettingSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $viewResponse = $this->actingAs($owner)->get('/admin/settings');
        $viewResponse->assertStatus(200);
        $viewResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Settings')
            ->where('settings.studio_name', 'Raffaw Studio')
            ->where('siteSettings.studio_name', 'Raffaw Studio')
            ->has('settingItems', count(SiteSetting::defaults()))
        );

        $updateResponse = $this->actingAs($owner)->put('/admin/settings', [
            'studio_name' => 'Raffaw Studio',
            'studio_tagline' => 'Creative Design, Web & Digital Systems',
            'whatsapp_number' => '+62 812-3456-7890',
            'submission_email' => 'project@raffawstudio.id',
            'studio_address' => 'Bogor, Jawa Barat',
            'google_maps_embed_url' => '<iframe src="https://www.google.com/maps/embed?pb=raffawstudio" width="600" height="450"></iframe>',
            'client_file_instructions' => 'Kirim tautan folder Google Drive atau email ke project@raffawstudio.id.',
            'digital_products_store_url' => 'https://lynk.id/raffawstudio',
            'running_text_enabled' => true,
            'running_text_items' => 'Promo Cetak Banner | Desain Logo Express | Sistem Web Custom',
            'tiktok_videos_json' => json_encode([
                [
                    'url' => 'https://www.tiktok.com/@raffawstudio/video/7456789012345678901',
                    'title' => 'Behind The Scene',
                ],
            ]),
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('site_settings', [
            'key' => 'whatsapp_number',
            'value' => '+62 812-3456-7890',
            'is_placeholder' => false,
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'google_maps_embed_url',
            'value' => 'https://www.google.com/maps/embed?pb=raffawstudio',
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'running_text_items',
            'value' => 'Promo Cetak Banner | Desain Logo Express | Sistem Web Custom',
        ]);

        $savedTiktok = SiteSetting::where('key', 'tiktok_videos_json')->value('value');
        $decodedTiktok = json_decode((string) $savedTiktok, true);
        $this->assertIsArray($decodedTiktok);
        $this->assertSame('7456789012345678901', $decodedTiktok[0]['video_id'] ?? null);
    }

    public function test_public_home_receives_shared_site_settings(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('public/Home')
            ->where('siteSettings.studio_name', 'Raffaw Studio')
            ->where('siteSettings.digital_products_store_url', 'https://lynk.id/raffawstudio')
        );
    }

    public function test_staff_without_settings_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);
        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $this->actingAs($staff)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($staff)->put('/admin/settings', [])->assertStatus(403);
    }

    public function test_invalid_digital_store_url_is_rejected_by_validation(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $response = $this->actingAs($owner)->put('/admin/settings', [
            'studio_name' => 'Raffaw Studio',
            'studio_tagline' => 'One Stop Creative & Digital Solutions',
            'whatsapp_number' => '+62 811-0000-0000 (Placeholder)',
            'submission_email' => 'halo@raffawstudio.id (Placeholder)',
            'studio_address' => 'Indonesia',
            'client_file_instructions' => 'Sertakan tautan Google Drive.',
            'digital_products_store_url' => 'javascript:alert(1)',
        ]);

        $response->assertSessionHasErrors('digital_products_store_url');
    }

    public function test_super_admin_can_reset_public_content_individually_and_all(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(SiteSettingSeeder::class);
        $this->seed(\Database\Seeders\ServiceCatalogSeeder::class);
        $this->seed(\Database\Seeders\PublicShowcaseSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        // 1. Reset Portofolio saja
        $this->actingAs($owner)
            ->post('/admin/settings/reset-public-content', [
                'target' => 'portfolios',
                'confirmation_text' => 'RESET',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('portfolio_items', 0);
        $this->assertGreaterThan(0, \App\Models\DigitalProduct::count());
        $this->assertGreaterThan(0, \App\Models\Service::count());

        // 2. Reset Produk Digital saja
        $this->actingAs($owner)
            ->post('/admin/settings/reset-public-content', [
                'target' => 'digital_products',
                'confirmation_text' => 'RESET',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('digital_products', 0);
        $this->assertGreaterThan(0, \App\Models\Service::count());

        // 3. Reset Semua Konten Publik
        $this->actingAs($owner)
            ->post('/admin/settings/reset-public-content', [
                'target' => 'all',
                'confirmation_text' => 'RESET',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('services', 0);
    }

    public function test_reset_public_content_requires_exact_confirmation_and_permission(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $this->actingAs($owner)
            ->post('/admin/settings/reset-public-content', [
                'target' => 'portfolios',
                'confirmation_text' => 'salah',
            ])
            ->assertSessionHasErrors('confirmation_text');

        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();
        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $this->actingAs($staff)
            ->post('/admin/settings/reset-public-content', [
                'target' => 'all',
                'confirmation_text' => 'RESET',
            ])
            ->assertStatus(403);
    }
}