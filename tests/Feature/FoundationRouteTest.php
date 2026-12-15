<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FoundationRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_route_renders_inertia_component(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page->component('public/Home'));
    }

    public function test_admin_dashboard_route_renders_inertia_component(): void
    {
        $user = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => true,
        ]);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard'));
    }
}