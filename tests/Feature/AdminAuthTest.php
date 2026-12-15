<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_admin_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
    }

    public function test_guest_can_view_admin_login_page(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page->component('admin/Login'));
    }

    public function test_active_owner_can_login_and_access_admin_dashboard(): void
    {
        $this->seed(RbacSeeder::class);

        $response = $this->post('/admin/login', [
            'email' => 'owner@raffawstudio.local',
            'password' => 'RaffawOwner#2026',
            'remember' => true,
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();

        $dashboardResponse = $this->get('/admin');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Dashboard')
            ->where('auth.user.email', 'owner@raffawstudio.local')
            ->where('auth.user.is_super_admin', true)
            ->where('auth.permissions', ['*'])
        );
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $this->seed(RbacSeeder::class);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'owner@raffawstudio.local',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_or_retain_active_session(): void
    {
        $inactiveUser = User::factory()->create([
            'email' => 'nonaktif@raffawstudio.local',
            'password' => 'SecretPass#2026',
            'status' => 'inactive',
            'is_super_admin' => false,
        ]);

        $loginResponse = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'nonaktif@raffawstudio.local',
            'password' => 'SecretPass#2026',
        ]);

        $loginResponse->assertRedirect('/admin/login');
        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        $forcedSessionResponse = $this->actingAs($inactiveUser)->get('/admin');
        $forcedSessionResponse->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $response = $this->actingAs($owner)->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->get('/admin')->assertRedirect('/admin/login');
    }
}