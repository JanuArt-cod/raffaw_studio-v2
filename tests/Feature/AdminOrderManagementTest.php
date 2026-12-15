<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Database\Seeders\ServiceWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleInquiry(string $serviceCode = 'SYS-01'): Inquiry
    {
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $service = Service::where('code', $serviceCode)->firstOrFail();

        $customer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_COMPANY,
            'name' => 'Dimas Saputra',
            'organization_name' => 'PT Solusi Niaga Utama',
            'whatsapp' => '081355557777',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081355557777'),
            'email' => 'dimas@solusiniaga.co.id',
            'address' => 'Jl. Gatot Subroto Kav. 12, Jakarta',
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
            'status' => Inquiry::STATUS_DIHUBUNGI,
            'message' => 'Pengembangan aplikasi sistem manajemen operasional cabang.',
        ]);
    }

    public function test_super_admin_can_create_order_from_inquiry_and_complete_all_stages(): void
    {
        $this->seed(RbacSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $inquiry = $this->createSampleInquiry('PRT-04'); // 3 tahapan alur kerja

        $response = $this->actingAs($owner)->post('/admin/orders', [
            'inquiry_id' => $inquiry->id,
            'status' => Order::STATUS_DIKONFIRMASI,
            'total_amount' => 4500000,
            'service_period_start' => '2026-12-15',
            'service_period_end' => '2027-01-15',
            'notes' => 'Produksi kalender meja akhir tahun.',
        ]);

        $response->assertSessionHasNoErrors();

        $order = Order::with('stages')->firstOrFail();
        $this->assertMatchesRegularExpression('/^ORD-\d{6}-0001$/', $order->order_number);
        $this->assertSame(Order::STATUS_DIKONFIRMASI, $order->status);
        $this->assertSame(Order::PAYMENT_BELUM_DIBAYAR, $order->payment_status);
        $this->assertSame(4500000, $order->total_amount);
        $this->assertSame('v1.0', $order->workflow_version_label_snapshot);
        $this->assertCount(3, $order->stages);
        $this->assertSame(Inquiry::STATUS_MENJADI_PESANAN, $inquiry->fresh()->status);

        // Selesaikan seluruh tahapan kerja satu per satu
        foreach ($order->stages as $index => $stage) {
            $this->actingAs($owner)
                ->post("/admin/orders/{$order->id}/stages/{$stage->id}/complete", [
                    'note' => 'Tahap ke-' . ($index + 1) . ' selesai diverifikasi.',
                ])
                ->assertSessionHasNoErrors();

            if ($index < 2) {
                $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status);
            }
        }

        $completedOrder = $order->fresh();
        $this->assertSame(Order::STATUS_SELESAI, $completedOrder->status);
        $this->assertNotNull($completedOrder->completed_at);

        $this->actingAs($owner)
            ->get('/admin/orders')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Orders/Index', false)
                ->has('orders', 1)
                ->where('summary.selesai', 1)
            );
    }

    public function test_super_admin_can_convert_approved_quotation_and_create_renewal_order(): void
    {
        $this->seed(RbacSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $inquiry = $this->createSampleInquiry('SYS-01');

        $draftQuotation = Quotation::create([
            'quotation_number' => Quotation::generateNextQuotationNumber(),
            'inquiry_id' => $inquiry->id,
            'customer_id' => $inquiry->customer_id,
            'revision_number' => 1,
            'service_name_snapshot' => $inquiry->service_name_snapshot,
            'customer_name_snapshot' => $inquiry->submitted_name,
            'customer_organization_snapshot' => $inquiry->submitted_organization_name,
            'customer_whatsapp_snapshot' => $inquiry->submitted_whatsapp,
            'customer_email_snapshot' => $inquiry->submitted_email,
            'customer_address_snapshot' => $inquiry->submitted_address,
            'status' => Quotation::STATUS_DRAFT,
            'subtotal' => 12000000,
            'total' => 12000000,
        ]);

        QuotationItem::create([
            'quotation_id' => $draftQuotation->id,
            'item_name' => 'Paket Sistem Operasional Web',
            'unit_label' => 'Paket',
            'quantity' => 1,
            'unit_price' => 12000000,
            'sort_order' => 1,
        ]);

        // Penawaran masih Draft -> wajib ditolak saat dicoba konversi
        $this->actingAs($owner)
            ->post('/admin/orders', [
                'quotation_id' => $draftQuotation->id,
            ])
            ->assertSessionHasErrors('quotation_id');

        // Setujui penawaran lalu konversi menjadi pesanan
        $draftQuotation->update([
            'status' => Quotation::STATUS_DISETUJUI,
            'approved_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post('/admin/orders', [
                'quotation_id' => $draftQuotation->id,
                'service_period_start' => '2026-12-15',
                'service_period_end' => '2027-12-15',
                'next_renewal_date' => '2027-01-05',
            ])
            ->assertSessionHasNoErrors();

        $primaryOrder = Order::where('quotation_id', $draftQuotation->id)->firstOrFail();
        $this->assertSame(12000000, $primaryOrder->total_amount);
        $this->assertSame('v2.1', $primaryOrder->workflow_version_label_snapshot);

        // Konversi ulang penawaran yang sama wajib ditolak
        $this->actingAs($owner)
            ->post('/admin/orders', [
                'quotation_id' => $draftQuotation->id,
            ])
            ->assertSessionHasErrors('quotation_id');

        // Buat pesanan perpanjangan dari pesanan pertama
        $this->actingAs($owner)
            ->post('/admin/orders', [
                'previous_order_id' => $primaryOrder->id,
                'total_amount' => 3500000,
                'service_period_start' => '2027-12-16',
                'service_period_end' => '2028-12-15',
                'next_renewal_date' => '2028-12-01',
                'notes' => 'Perpanjangan lisensi & pemeliharaan tahun ke-2.',
            ])
            ->assertSessionHasNoErrors();

        $renewalOrder = Order::where('previous_order_id', $primaryOrder->id)->firstOrFail();
        $this->assertSame($primaryOrder->id, $renewalOrder->previous_order_id);
        $this->assertSame(3500000, $renewalOrder->total_amount);
    }

    public function test_order_cancellation_requires_reason_and_rbac_is_enforced(): void
    {
        $this->seed(RbacSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $inquiry = $this->createSampleInquiry('DES-01');

        $order = Order::createFromSource($inquiry, ['total_amount' => 2500000], null, null, $owner);

        // Pembatalan tanpa alasan wajib gagal validasi
        $this->actingAs($owner)
            ->patch("/admin/orders/{$order->id}/status", [
                'status' => Order::STATUS_DIBATALKAN,
                'cancellation_reason' => '',
            ])
            ->assertSessionHasErrors('cancellation_reason');

        // Pembatalan dengan alasan valid berhasil
        $this->actingAs($owner)
            ->patch("/admin/orders/{$order->id}/status", [
                'status' => Order::STATUS_DIBATALKAN,
                'cancellation_reason' => 'Jadwal proyek ditunda oleh pihak klien hingga kuartal berikutnya.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(Order::STATUS_DIBATALKAN, $order->fresh()->status);

        // Staf tanpa izin orders wajib mendapat 403
        $restrictedRole = Role::create([
            'name' => 'Staf Tanpa Pesanan',
            'slug' => 'staf-tanpa-pesanan',
            'description' => 'Role pengujian tanpa akses modul orders.',
            'is_system' => false,
        ]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($restrictedRole->id);

        $this->actingAs($staff)
            ->get('/admin/orders')
            ->assertStatus(403);
    }
}