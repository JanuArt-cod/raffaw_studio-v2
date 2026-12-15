<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_view_update_and_toggle_customer(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $invalidOrgResponse = $this->actingAs($owner)->post('/admin/customers', [
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Drs. Hendra Wijaya',
            'organization_name' => '',
            'whatsapp' => '0812-7788-9900',
            'email' => 'hendra@sman2bogor.sch.id',
        ]);
        $invalidOrgResponse->assertSessionHasErrors('organization_name');

        $createResponse = $this->actingAs($owner)->post('/admin/customers', [
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Drs. Hendra Wijaya',
            'organization_name' => 'SMA Negeri 2 Bogor',
            'whatsapp' => '0812-7788-9900',
            'email' => 'Hendra@SMAN2Bogor.sch.id',
            'address' => 'Jl. Kranji Ujung No. 1, Bogor',
            'notes' => 'PIC pengadaan buku tahunan sekolah.',
        ]);
        $createResponse->assertSessionHasNoErrors();

        $customer = Customer::where('whatsapp_normalized', '6281277889900')->firstOrFail();
        $this->assertSame('CST-0001', $customer->customer_code);
        $this->assertSame('hendra@sman2bogor.sch.id', $customer->email);

        $indexResponse = $this->actingAs($owner)->get('/admin/customers?search=SMAN2Bogor');
        $indexResponse->assertStatus(200);
        $indexResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Customers/Index')
            ->has('customers', 1)
            ->where('customers.0.customer_code', 'CST-0001')
        );

        $showResponse = $this->actingAs($owner)->get("/admin/customers/{$customer->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Customers/Show')
            ->where('customer.id', $customer->id)
            ->where('customer.display_title', 'SMA Negeri 2 Bogor (Drs. Hendra Wijaya)')
        );

        $updateResponse = $this->actingAs($owner)->put("/admin/customers/{$customer->id}", [
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Drs. Hendra Wijaya, M.Pd',
            'organization_name' => 'SMA Negeri 2 Bogor',
            'whatsapp' => '+62 812 7788 9900',
            'email' => 'hendra@sman2bogor.sch.id',
            'address' => 'Jl. Kranji Ujung No. 1, Bogor',
            'notes' => 'Update gelar PIC.',
            'status' => 'active',
        ]);
        $updateResponse->assertSessionHasNoErrors();
        $this->assertSame('Drs. Hendra Wijaya, M.Pd', $customer->fresh()->name);

        $toggleResponse = $this->actingAs($owner)->patch("/admin/customers/{$customer->id}/toggle-status");
        $toggleResponse->assertSessionHasNoErrors();
        $this->assertSame('inactive', $customer->fresh()->status);
    }

    public function test_duplicate_contact_requires_explicit_confirmation_and_linked_customer_cannot_be_deleted(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::firstOrFail();

        $existing = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_UMKM,
            'name' => 'Siti Aminah',
            'organization_name' => 'Kopi Nusantara Bogor',
            'whatsapp' => '081355556666',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081355556666'),
            'email' => 'kopi@nusantara.id',
            'status' => 'active',
        ]);

        // Duplikasi tanpa konfirmasi eksplisit ditolak
        $duplicateBlocked = $this->actingAs($owner)->post('/admin/customers', [
            'customer_type' => Customer::TYPE_UMKM,
            'name' => 'Bagus Pratama',
            'organization_name' => 'Kopi Nusantara Cabang 2',
            'whatsapp' => '+62 813-5555-6666',
            'email' => 'cabang2@nusantara.id',
        ]);
        $duplicateBlocked->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseCount('customers', 1);

        // Duplikasi dengan konfirmasi eksplisit allow_duplicate = true diizinkan sebagai profil terpisah
        $duplicateAllowed = $this->actingAs($owner)->post('/admin/customers', [
            'customer_type' => Customer::TYPE_UMKM,
            'name' => 'Bagus Pratama',
            'organization_name' => 'Kopi Nusantara Cabang 2',
            'whatsapp' => '+62 813-5555-6666',
            'email' => 'cabang2@nusantara.id',
            'allow_duplicate' => true,
        ]);
        $duplicateAllowed->assertSessionHasNoErrors();
        $this->assertDatabaseCount('customers', 2);

        $secondCustomer = Customer::where('name', 'Bagus Pratama')->firstOrFail();

        // Pelanggan tanpa riwayat transaksi dapat dihapus
        $deleteClean = $this->actingAs($owner)->delete("/admin/customers/{$secondCustomer->id}");
        $deleteClean->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('customers', ['id' => $secondCustomer->id]);

        // Kaitkan inquiry ke pelanggan pertama, lalu pastikan hapus ditolak demi jejak audit
        Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'customer_id' => $existing->id,
            'customer_match_status' => Inquiry::MATCH_LINKED,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_UMKM,
            'submitted_name' => $existing->name,
            'submitted_organization_name' => $existing->organization_name,
            'submitted_whatsapp' => $existing->whatsapp,
            'submitted_whatsapp_normalized' => $existing->whatsapp_normalized,
            'status' => Inquiry::STATUS_BARU,
        ]);

        $deleteBlocked = $this->actingAs($owner)->delete("/admin/customers/{$existing->id}");
        $deleteBlocked->assertSessionHasErrors('customer');
        $this->assertDatabaseHas('customers', ['id' => $existing->id]);
    }

    public function test_staff_without_customers_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);

        $restrictedRole = Role::create([
            'name' => 'Staf Terbatas Tanpa Pelanggan',
            'slug' => 'staf-terbatas-tanpa-pelanggan',
            'description' => 'Role khusus pengujian tanpa hak akses modul customers.',
            'is_system' => false,
        ]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($restrictedRole->id);

        $this->actingAs($staff)->get('/admin/customers')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/customers', [])->assertStatus(403);
    }
}