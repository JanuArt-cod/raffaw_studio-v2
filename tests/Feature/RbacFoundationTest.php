<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_seeder_creates_super_admin_owner_and_is_idempotent(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(RbacSeeder::class);

        $this->assertDatabaseCount('roles', 2);
        $this->assertDatabaseHas('roles', [
            'slug' => 'super-admin',
            'is_system_role' => true,
        ]);

        $owner = User::where('email', 'owner@raffawstudio.local')->first();

        $this->assertNotNull($owner);
        $this->assertTrue($owner->isSuperAdmin());
        $this->assertTrue($owner->isActive());
        $this->assertSame(['*'], $owner->permissionKeys());
    }

    public function test_super_admin_has_full_access_across_all_modules(): void
    {
        $this->seed(RbacSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $this->assertTrue($owner->hasPermission('dashboard', 'view'));
        $this->assertTrue($owner->hasPermission('roles', 'delete'));
        $this->assertTrue($owner->hasPermission('settings', 'update'));
        $this->assertTrue($owner->hasPermission('any_future_module', 'manage'));
    }

    public function test_staff_user_only_has_permissions_granted_by_assigned_role(): void
    {
        $this->seed(RbacSeeder::class);

        $customRole = Role::create([
            'name' => 'Admin Katalog',
            'slug' => 'admin-katalog',
            'description' => 'Hanya mengelola layanan dan portofolio.',
            'is_system_role' => false,
        ]);

        $viewServices = Permission::where('module', 'services')->where('action', 'view')->firstOrFail();
        $updateServices = Permission::where('module', 'services')->where('action', 'update')->firstOrFail();
        $customRole->permissions()->sync([$viewServices->id, $updateServices->id]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($customRole->id);

        $this->assertFalse($staff->isSuperAdmin());
        $this->assertTrue($staff->hasPermission('services', 'view'));
        $this->assertTrue($staff->hasPermission('services', 'update'));
        $this->assertFalse($staff->hasPermission('services', 'delete'));
        $this->assertFalse($staff->hasPermission('payments', 'create'));
        $this->assertFalse($staff->hasPermission('roles', 'update'));
        $this->assertEqualsCanonicalizing(['services.view', 'services.update'], $staff->permissionKeys());
    }

    public function test_inactive_user_is_denied_all_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $inactiveOwner = User::factory()->create([
            'status' => 'inactive',
            'is_super_admin' => true,
        ]);

        $this->assertFalse($inactiveOwner->isActive());
        $this->assertFalse($inactiveOwner->isSuperAdmin());
        $this->assertFalse($inactiveOwner->hasPermission('dashboard', 'view'));
        $this->assertSame([], $inactiveOwner->permissionKeys());
    }
}