<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\InquiryAnswer;
use App\Models\InquiryStatusHistory;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminInquiryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_inquiries_and_update_status_with_history(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::with('formFields')->where('code', 'SYS-01')->firstOrFail();

        $inquiry = Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'customer_id' => null,
            'customer_match_status' => Inquiry::MATCH_UNLINKED,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_UMKM,
            'submitted_name' => 'Siti Aminah',
            'submitted_organization_name' => 'Kopi Nusantara',
            'submitted_whatsapp' => '081355556666',
            'submitted_whatsapp_normalized' => Customer::normalizeWhatsapp('081355556666'),
            'submitted_email' => 'siti@kopinusantara.id',
            'status' => Inquiry::STATUS_BARU,
            'message' => 'Ingin membuat website katalog produk kopi.',
        ]);

        $firstField = $service->formFields->firstOrFail();
        InquiryAnswer::create([
            'inquiry_id' => $inquiry->id,
            'field_id' => $firstField->id,
            'field_label_snapshot' => $firstField->label,
            'field_type_snapshot' => $firstField->field_type,
            'answer_value' => 'Katalog Produk UMKM',
            'sort_order' => 1,
        ]);

        InquiryStatusHistory::create([
            'inquiry_id' => $inquiry->id,
            'old_status' => null,
            'new_status' => Inquiry::STATUS_BARU,
            'note' => 'Pengajuan masuk dari publik.',
            'changed_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/admin/inquiries')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Inquiries/Index', false)
                ->has('inquiries', 1)
                ->where('inquiries.0.reference_number', $inquiry->reference_number)
            );

        $this->actingAs($owner)
            ->get("/admin/inquiries/{$inquiry->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Inquiries/Show', false)
                ->where('inquiry.reference_number', $inquiry->reference_number)
                ->where('inquiry.service_formatted_price', 'Mulai Dari Rp 8.500.000')
                ->has('inquiry.answers', 1)
            );

        // Tolak penutupan tanpa closed_reason
        $this->actingAs($owner)
            ->patch("/admin/inquiries/{$inquiry->id}/status", [
                'status' => Inquiry::STATUS_DITUTUP,
                'closed_reason' => '',
            ])
            ->assertSessionHasErrors(['closed_reason']);

        // Terima pembaruan status ke Ditinjau dengan catatan
        $this->actingAs($owner)
            ->patch("/admin/inquiries/{$inquiry->id}/status", [
                'status' => Inquiry::STATUS_DITINJAU,
                'note' => 'Spesifikasi awal sudah diperiksa tim teknis.',
            ])
            ->assertSessionHasNoErrors();

        $inquiry->refresh();
        $this->assertSame(Inquiry::STATUS_DITINJAU, $inquiry->status);
        $this->assertCount(2, $inquiry->statusHistories);
        $this->assertSame($owner->id, $inquiry->statusHistories->first()->changed_by);
    }

    public function test_admin_can_manually_link_existing_customer_or_create_new_customer_without_auto_merge(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $existingCustomer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_COMPANY,
            'name' => 'Andi Pratama',
            'organization_name' => 'PT Sentosa Jaya',
            'whatsapp' => '081277778888',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081277778888'),
            'email' => 'andi@sentosajaya.co.id',
            'status' => 'active',
        ]);

        $inquiryA = Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'customer_id' => null,
            'customer_match_status' => Inquiry::MATCH_NEEDS_REVIEW,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_COMPANY,
            'submitted_name' => 'Andi P.',
            'submitted_organization_name' => 'PT Sentosa Jaya',
            'submitted_whatsapp' => '+62 812-7777-8888',
            'submitted_whatsapp_normalized' => Customer::normalizeWhatsapp('+62 812-7777-8888'),
            'submitted_email' => 'andi@sentosajaya.co.id',
            'status' => Inquiry::STATUS_BARU,
        ]);

        $this->actingAs($owner)
            ->post("/admin/inquiries/{$inquiryA->id}/link-customer", [
                'customer_id' => $existingCustomer->id,
                'sync_contact' => false,
            ])
            ->assertSessionHasNoErrors();

        $inquiryA->refresh();
        $this->assertSame($existingCustomer->id, $inquiryA->customer_id);
        $this->assertSame(Inquiry::MATCH_LINKED, $inquiryA->customer_match_status);
        $this->assertDatabaseCount('customers', 1);

        $inquiryB = Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'customer_id' => null,
            'customer_match_status' => Inquiry::MATCH_UNLINKED,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_INDIVIDUAL,
            'submitted_name' => 'Dewi Lestari',
            'submitted_whatsapp' => '081900001122',
            'submitted_whatsapp_normalized' => Customer::normalizeWhatsapp('081900001122'),
            'submitted_email' => 'dewi@contoh.id',
            'status' => Inquiry::STATUS_BARU,
        ]);

        $this->actingAs($owner)
            ->post("/admin/inquiries/{$inquiryB->id}/create-customer", [
                'customer_type' => Customer::TYPE_INDIVIDUAL,
                'name' => 'Dewi Lestari',
                'whatsapp' => '081900001122',
                'email' => 'dewi@contoh.id',
            ])
            ->assertSessionHasNoErrors();

        $inquiryB->refresh();
        $this->assertNotNull($inquiryB->customer_id);
        $this->assertSame(Inquiry::MATCH_LINKED, $inquiryB->customer_match_status);
        $this->assertDatabaseCount('customers', 2);
    }

    public function test_staff_without_inquiries_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);

        $restrictedRole = Role::create([
            'name' => 'Staf Terbatas Tanpa Inquiry',
            'slug' => 'staf-terbatas-tanpa-inquiry',
            'description' => 'Role khusus pengujian tanpa hak akses modul inquiries.',
            'is_system' => false,
        ]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($restrictedRole->id);

        $this->actingAs($staff)
            ->get('/admin/inquiries')
            ->assertStatus(403);
    }
}