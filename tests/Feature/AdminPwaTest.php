<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_route_includes_pwa_manifest_and_monochrome_meta_tags(): void
    {
        $loginResponse = $this->get('/admin/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('/admin-manifest.webmanifest', false);
        $loginResponse->assertSee('name="theme-color" content="#000000"', false);
        $loginResponse->assertSee('/pwa/admin-icon.svg', false);

        $user = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => true,
        ]);

        $dashboardResponse = $this->actingAs($user)->get('/admin');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('/admin-manifest.webmanifest', false);
        $dashboardResponse->assertSee('name="theme-color" content="#000000"', false);
        $dashboardResponse->assertSee('/pwa/admin-icon.svg', false);
    }

    public function test_public_home_route_excludes_admin_pwa_manifest(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('/admin-manifest.webmanifest', false);
        $response->assertDontSee('apple-mobile-web-app-capable', false);
    }

    public function test_admin_pwa_manifest_icons_and_cache_safe_service_worker_exist(): void
    {
        $manifestPath = public_path('admin-manifest.webmanifest');
        $swPath = public_path('admin-sw.js');
        $iconPath = public_path('pwa/admin-icon.svg');
        $maskableIconPath = public_path('pwa/admin-icon-maskable.svg');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($swPath);
        $this->assertFileExists($iconPath);
        $this->assertFileExists($maskableIconPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        $this->assertIsArray($manifest);
        $this->assertSame('/admin', $manifest['start_url'] ?? null);
        $this->assertSame('/admin', $manifest['scope'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('#111111', $manifest['background_color'] ?? null);
        $this->assertSame('#000000', $manifest['theme_color'] ?? null);
        $this->assertNotEmpty($manifest['icons'] ?? []);

        $swContent = (string) file_get_contents($swPath);
        $this->assertStringContainsString("request.mode === 'navigate'", $swContent);
        $this->assertStringContainsString("request.headers.get('X-Inertia')", $swContent);
        $this->assertStringContainsString('CLEAR_ADMIN_CACHE', $swContent);
    }
}