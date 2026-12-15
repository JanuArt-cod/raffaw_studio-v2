<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminQuotationManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleInquiry(): Inquiry
    {
        $this->seed(ServiceCatalogSeeder::class);
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $customer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_COMPANY,
            'name' => 'Rizky Pratama',
            'organization_name' => 'PT Nusantara Digital',
            'whatsapp' => '081299998888',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081299998888'),
            'email' => 'rizky@nusantaradigital.co.id',
            'address' => 'Jl. Sudirman No. 45, Jakarta',
            'status' => 'active',
        ]);

        return Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'customer_id' => $customer->id,
            'customer_match_status' => Inquiry::MATCH_LINKED,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_COMPANY,
            'submitted_name' => $customer->name,
            'submitted_organization_name' => $customer->organization_name,
            'submitted_whatsapp' => $customer->whatsapp,
            'submitted_whatsapp_normalized' => $customer->whatsapp_normalized,
            'submitted_email' => $customer->email,
            'submitted_address' => $customer->address,
            'status' => Inquiry::STATUS_DITINJAU,
            'message' => 'Kebutuhan pengembangan sistem portal klien terintegrasi.',
        ]);
    }

    public function test_super_admin_can_create_quotation_from_inquiry_with_server_calculated_totals(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(SiteSettingSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $inquiry = $this->createSampleInquiry();

        $storeResponse = $this->actingAs($owner)->post('/admin/quotations', [
            'inquiry_id' => $inquiry->id,
            'issued_at' => '2026-12-14',
            'valid_until' => '2026-12-28',
            'notes' => 'Estimasi pengerjaan 4 minggu kerja.',
            'terms_notes' => 'DP 50% saat persetujuan, pelunasan 50% sebelum deployment.',
            'action' => 'save_draft',
            'items' => [
                [
                    'item_name' => 'Analisis & Desain Sistem',
                    'description' => 'Wireframe dan arsitektur basis data',
                    'unit_label' => 'Paket',
                    'quantity' => 1,
                    'unit_price' => 3500000,
                    'line_total' => 999, // harus diabaikan dan dihitung ulang server
                ],
                [
                    'item_name' => 'Pengembangan Modul Inti',
                    'description' => 'Implementasi backend dan frontend',
                    'unit_label' => 'Modul',
                    'quantity' => 3,
                    'unit_price' => 2500000,
                    'line_total' => 1, // harus diabaikan dan dihitung ulang server
                ],
            ],
        ]);

        $storeResponse->assertSessionHasNoErrors();

        $quotation = Quotation::with('items')->firstOrFail();

        $this->assertMatchesRegularExpression('/^QTN-\d{6}-0001$/', $quotation->quotation_number);
        $this->assertSame(Quotation::STATUS_DRAFT, $quotation->status);
        $this->assertSame(11000000, $quotation->subtotal);
        $this->assertSame(11000000, $quotation->total);
        $this->assertCount(2, $quotation->items);
        $this->assertSame(3500000, $quotation->items[0]->line_total);
        $this->assertSame(7500000, $quotation->items[1]->line_total);

        $this->actingAs($owner)
            ->get('/admin/quotations')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Quotations/Index', false)
                ->has('quotations', 1)
                ->where('summary.draft', 1)
            );
    }

    public function test_sent_quotation_is_immutable_and_can_be_revised_and_exported_to_pdf(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(SiteSettingSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $inquiry = $this->createSampleInquiry();

        $this->actingAs($owner)->post('/admin/quotations', [
            'inquiry_id' => $inquiry->id,
            'action' => 'mark_sent',
            'items' => [
                [
                    'item_name' => 'Paket Website Perusahaan',
                    'unit_label' => 'Paket',
                    'quantity' => 1,
                    'unit_price' => 8000000,
                ],
            ],
        ])->assertSessionHasNoErrors();

        $sentQuotation = Quotation::firstOrFail();
        $this->assertSame(Quotation::STATUS_DIKIRIM, $sentQuotation->status);
        $this->assertNotNull($sentQuotation->sent_at);

        // Upaya mengubah penawaran yang sudah dikirim harus ditolak (nilai lama tetap terjaga)
        $this->actingAs($owner)->put("/admin/quotations/{$sentQuotation->id}", [
            'items' => [
                [
                    'item_name' => 'Harga Diubah Diam-diam',
                    'unit_label' => 'Paket',
                    'quantity' => 1,
                    'unit_price' => 1000000,
                ],
            ],
        ])->assertRedirect("/admin/quotations/{$sentQuotation->id}");

        $this->assertSame(8000000, $sentQuotation->fresh()->total);

        // Membuat revisi baru dari penawaran yang sudah dikirim
        $reviseResponse = $this->actingAs($owner)
            ->post("/admin/quotations/{$sentQuotation->id}/revise");
        $reviseResponse->assertSessionHasNoErrors();

        $revision = Quotation::where('parent_quotation_id', $sentQuotation->id)->firstOrFail();
        $this->assertSame($sentQuotation->quotation_number . '-R2', $revision->quotation_number);
        $this->assertSame(2, $revision->revision_number);
        $this->assertSame(Quotation::STATUS_DRAFT, $revision->status);
        $this->assertSame(8000000, $revision->total);

        // Mengubah status revisi menjadi Disetujui
        $this->actingAs($owner)
            ->patch("/admin/quotations/{$revision->id}/status", [
                'status' => Quotation::STATUS_DISETUJUI,
                'status_note' => 'Disetujui klien via WhatsApp pada 14 Des 2026.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(Quotation::STATUS_DISETUJUI, $revision->fresh()->status);
        $this->assertNotNull($revision->fresh()->approved_at);

        // Unduh / Pratinjau PDF penawaran
        $pdfResponse = $this->actingAs($owner)
            ->get("/admin/quotations/{$revision->id}/pdf?download=1");
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());
    }

    public function test_staff_without_quotations_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);

        $restrictedRole = Role::create([
            'name' => 'Staf Tanpa Penawaran',
            'slug' => 'staf-tanpa-penawaran',
            'description' => 'Role pengujian tanpa akses modul quotations.',
            'is_system' => false,
        ]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($restrictedRole->id);

        $this->actingAs($staff)
            ->get('/admin/quotations')
            ->assertStatus(403);
    }
}