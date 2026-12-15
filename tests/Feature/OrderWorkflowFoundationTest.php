<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderStage;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderWorkflowFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_created_from_inquiry_locks_workflow_version_and_updates_inquiry_status(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $inquiry = Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => 'company',
            'submitted_name' => 'Budi Santoso',
            'submitted_organization_name' => 'PT Nusantara Karya Mandiri',
            'submitted_whatsapp' => '081234567890',
            'submitted_whatsapp_normalized' => '6281234567890',
            'status' => Inquiry::STATUS_DITINJAU,
            'message' => 'Butuh pengembangan aplikasi web internal.',
        ]);

        $order = Order::createFromSource(
            inquiry: $inquiry,
            attributes: [
                'total_amount' => 8500000,
                'service_period_start' => '2026-12-15',
                'service_period_end' => '2027-02-15',
                'next_renewal_date' => '2027-02-01',
            ],
            actor: $owner
        );

        $this->assertStringStartsWith('ORD-', $order->order_number);
        $this->assertSame('v2.1', $order->workflow_version_label_snapshot);
        $this->assertCount(5, $order->stages);
        $this->assertSame(OrderStage::STATUS_IN_PROGRESS, $order->stages->first()->status);
        $this->assertSame(Inquiry::STATUS_MENJADI_PESANAN, $inquiry->fresh()->status);

        // Terbitkan workflow v2.2 pada layanan yang sama -> order lama harus tetap v2.1 (5 tahap)
        $this->actingAs($owner)->post("/admin/services/{$service->id}/workflows", [
            'change_summary' => 'Tambah tahap ke-6 Audit Keamanan',
            'stages' => [
                ['name' => 'Tahap 1', 'estimated_days' => 2],
                ['name' => 'Tahap 2', 'estimated_days' => 3],
                ['name' => 'Tahap 3', 'estimated_days' => 5],
                ['name' => 'Tahap 4', 'estimated_days' => 2],
                ['name' => 'Tahap 5', 'estimated_days' => 2],
                ['name' => 'Tahap 6 Audit Keamanan', 'estimated_days' => 2],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame('v2.2', $service->fresh()->activeWorkflow->version_label);
        $this->assertSame('v2.1', $order->fresh()->workflow_version_label_snapshot);
        $this->assertCount(5, $order->fresh()->stages);
    }

    public function test_approved_quotation_converts_once_and_completing_all_stages_finishes_order(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'PRT-04')->firstOrFail(); // 3 stages

        $inquiry = Inquiry::create([
            'reference_number' => Inquiry::generateNextReferenceNumber(),
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => 'institution',
            'submitted_name' => 'Siti Aminah',
            'submitted_organization_name' => 'SMA Harapan Bangsa',
            'submitted_whatsapp' => '081298765432',
            'submitted_whatsapp_normalized' => '6281298765432',
            'status' => Inquiry::STATUS_DIHUBUNGI,
        ]);

        $quotation = Quotation::create([
            'quotation_number' => Quotation::generateNextQuotationNumber(),
            'inquiry_id' => $inquiry->id,
            'revision_number' => 1,
            'service_name_snapshot' => $service->name,
            'customer_name_snapshot' => $inquiry->submitted_name,
            'customer_organization_snapshot' => $inquiry->submitted_organization_name,
            'customer_whatsapp_snapshot' => $inquiry->submitted_whatsapp,
            'status' => Quotation::STATUS_DRAFT,
            'issued_at' => now()->toDateString(),
            'subtotal' => 950000,
            'total' => 950000,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'item_name' => 'Cetak Kalender Meja',
            'quantity' => 1,
            'unit_price' => 950000,
        ]);

        // Quotation berstatus Draft harus ditolak saat konversi
        try {
            Order::createFromSource($inquiry, [], $quotation, null, $owner);
            $this->fail('Quotation Draft seharusnya tidak dapat dikonversi menjadi Order.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quotation_id', $e->errors());
        }

        // Ubah status menjadi Disetujui lalu konversi
        $quotation->update(['status' => Quotation::STATUS_DISETUJUI, 'approved_at' => now()]);
        $order = Order::createFromSource($inquiry, [], $quotation, null, $owner);

        $this->assertSame($quotation->id, $order->quotation_id);
        $this->assertSame(950000, $order->total_amount);

        // Percobaan konversi ulang quotation yang sama harus ditolak
        try {
            Order::createFromSource($inquiry, [], $quotation, null, $owner);
            $this->fail('Konversi ganda atas Quotation yang sama seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quotation_id', $e->errors());
        }

        // Selesaikan seluruh tahapan satu per satu -> order otomatis berstatus Selesai
        foreach ($order->stages as $stage) {
            $order = $order->completeStage($stage, $owner);
        }

        $this->assertSame(Order::STATUS_SELESAI, $order->status);
        $this->assertNotNull($order->completed_at);

        // Buat Order perpanjangan yang merujuk Order sebelumnya
        $renewalOrder = Order::createFromSource(
            inquiry: $inquiry->fresh(),
            attributes: ['total_amount' => 950000],
            previousOrder: $order,
            actor: $owner
        );

        $this->assertSame($order->id, $renewalOrder->previous_order_id);
        $this->assertCount(1, $order->fresh()->renewals);
    }
}