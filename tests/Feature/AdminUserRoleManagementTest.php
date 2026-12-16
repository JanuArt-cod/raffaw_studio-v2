<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_users_and_roles_management_data(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $response = $this->actingAs($owner)->get('/admin/users-roles');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/UsersRoles')
            ->has('users', 1)
            ->has('roles', 2)
            ->has('permissionGroups')
        );

        $moreResponse = $this->actingAs($owner)->get('/admin/more');
        $moreResponse->assertStatus(200);
        $moreResponse->assertInertia(fn (Assert $page) => $page->component('admin/More'));
    }

    public function test_staff_without_users_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);
        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $this->actingAs($staff)->get('/admin/users-roles')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/users', [])->assertStatus(403);
        $this->actingAs($staff)->put("/admin/roles/{$staffRole->id}", ['permission_ids' => []])->assertStatus(403);
    }

    public function test_super_admin_can_create_and_update_staff_account(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();

        $createResponse = $this->actingAs($owner)->post('/admin/users', [
            'name' => 'Rina Kusuma',
            'email' => 'rina@raffawstudio.local',
            'password' => 'RinaSecret#2026',
            'password_confirmation' => 'RinaSecret#2026',
            'role_id' => $staffRole->id,
            'status' => 'active',
        ]);

        $createResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'email' => 'rina@raffawstudio.local',
            'status' => 'active',
            'is_super_admin' => false,
        ]);

        $createdUser = User::where('email', 'rina@raffawstudio.local')->firstOrFail();

        $updateResponse = $this->actingAs($owner)->put("/admin/users/{$createdUser->id}", [
            'name' => 'Rina Kusuma Dewi',
            'email' => 'rina@raffawstudio.local',
            'password' => '',
            'password_confirmation' => '',
            'role_id' => $staffRole->id,
            'status' => 'inactive',
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id' => $createdUser->id,
            'name' => 'Rina Kusuma Dewi',
            'status' => 'inactive',
        ]);
    }

    public function test_super_admin_can_create_and_update_dynamic_role_permissions(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $viewServices = Permission::where('module', 'services')->where('action', 'view')->firstOrFail();
        $viewPortfolios = Permission::where('module', 'portfolios')->where('action', 'view')->firstOrFail();

        $storeResponse = $this->actingAs($owner)->post('/admin/roles', [
            'name' => 'Admin Konten',
            'description' => 'Mengelola layanan dan portofolio.',
            'permission_ids' => [$viewServices->id],
        ]);

        $storeResponse->assertSessionHasNoErrors();
        $role = Role::where('slug', 'admin-konten')->firstOrFail();
        $this->assertEqualsCanonicalizing([$viewServices->id], $role->permissions()->pluck('permissions.id')->all());

        $updateResponse = $this->actingAs($owner)->put("/admin/roles/{$role->id}", [
            'permission_ids' => [$viewServices->id, $viewPortfolios->id],
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(
            [$viewServices->id, $viewPortfolios->id],
            $role->fresh()->permissions()->pluck('permissions.id')->all()
        );
    }

    public function test_primary_super_admin_and_system_role_are_protected_from_lockout(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();

        $deactivateOwner = $this->actingAs($owner)->put("/admin/users/{$owner->id}", [
            'name' => $owner->name,
            'email' => $owner->email,
            'role_id' => $superAdminRole->id,
            'status' => 'inactive',
        ]);
        $deactivateOwner->assertSessionHasErrors('status');

        $demoteOwner = $this->actingAs($owner)->put("/admin/users/{$owner->id}", [
            'name' => $owner->name,
            'email' => $owner->email,
            'role_id' => $staffRole->id,
            'status' => 'active',
        ]);
        $demoteOwner->assertSessionHasErrors('role_id');

        $modifySystemRole = $this->actingAs($owner)->put("/admin/roles/{$superAdminRole->id}", [
            'permission_ids' => [],
        ]);
        $modifySystemRole->assertSessionHasErrors('role');

        $deleteSystemRole = $this->actingAs($owner)->delete("/admin/roles/{$superAdminRole->id}");
        $deleteSystemRole->assertSessionHasErrors('role');
    }

    public function test_super_admin_can_update_own_email_and_password_and_login_with_new_credentials(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();

        $response = $this->actingAs($owner)->put("/admin/users/{$owner->id}", [
            'name' => 'Owner Raffaw Studio',
            'email' => 'admin@raffawstudio.id',
            'password' => 'NewOwnerSecret#2026',
            'password_confirmation' => 'NewOwnerSecret#2026',
            'role_id' => $superAdminRole->id,
            'status' => 'active',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
            'name' => 'Owner Raffaw Studio',
            'email' => 'admin@raffawstudio.id',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->post('/admin/logout');

        $loginResponse = $this->post('/admin/login', [
            'email' => 'admin@raffawstudio.id',
            'password' => 'NewOwnerSecret#2026',
        ]);

        $loginResponse->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner->fresh());
    }
}