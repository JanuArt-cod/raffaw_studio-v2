<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Database\Seeders\ServiceWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleOrder(int $totalAmount = 5000000): Order
    {
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $customer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_COMPANY,
            'name' => 'Rina Kartika',
            'organization_name' => 'CV Nusantara Digital',
            'whatsapp' => '081299998888',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081299998888'),
            'email' => 'rina@nusantaradigital.id',
            'status' => 'active',
        ]);

        $inquiry = Inquiry::create([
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
            'status' => Inquiry::STATUS_DIHUBUNGI,
            'message' => 'Pembuatan sistem informasi internal.',
        ]);

        return Order::createFromSource($inquiry, [
            'status' => Order::STATUS_DIKONFIRMASI,
            'total_amount' => $totalAmount,
        ], null, null, $owner);
    }

    public function test_super_admin_can_record_partial_and_full_payments_with_audit_logs(): void
    {
        $this->seed(RbacSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $order = $this->createSampleOrder(5000000);

        // 1. Catat DP Rp 2.000.000
        $this->actingAs($owner)
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => '2026-12-14',
                'amount' => 2000000,
                'payment_method' => OrderPayment::METHOD_TRANSFER_BANK,
                'payment_type' => OrderPayment::TYPE_DP,
                'reference_note' => 'TRF-BCA-001',
                'notes' => 'DP 40% tahap awal.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/orders/{$order->id}");

        $orderAfterDp = $order->fresh();
        $this->assertSame(2000000, $orderAfterDp->paid_amount);
        $this->assertSame(3000000, $orderAfterDp->remaining_amount);
        $this->assertSame(Order::PAYMENT_DIBAYAR_SEBAGIAN, $orderAfterDp->payment_status);

        // 2. Catat Pelunasan Rp 3.000.000
        $this->actingAs($owner)
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => '2026-12-20',
                'amount' => 3000000,
                'payment_method' => OrderPayment::METHOD_QRIS,
                'payment_type' => OrderPayment::TYPE_PELUNASAN,
                'reference_note' => 'QRIS-9921',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/orders/{$order->id}");

        $orderPaid = $order->fresh();
        $this->assertSame(5000000, $orderPaid->paid_amount);
        $this->assertSame(0, $orderPaid->remaining_amount);
        $this->assertSame(Order::PAYMENT_LUNAS, $orderPaid->payment_status);
        $this->assertCount(2, $orderPaid->payments);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.payment_recorded',
            'auditable_type' => Order::class,
            'auditable_id' => $order->id,
            'user_id' => $owner->id,
        ]);
        $this->assertSame(2, AuditLog::where('action', 'order.payment_recorded')->count());

        // 3. Halaman detail Order menampilkan riwayat pembayaran lengkap
        $this->actingAs($owner)
            ->get("/admin/orders/{$order->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Orders/Show', false)
                ->where('order.paid_amount', 5000000)
                ->where('order.remaining_amount', 0)
                ->where('order.payment_status', Order::PAYMENT_LUNAS)
                ->has('order.payments', 2)
            );
    }

    public function test_overpayment_and_payment_on_cancelled_order_are_rejected(): void
    {
        $this->seed(RbacSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $order = $this->createSampleOrder(3000000);

        // Catat pembayaran pertama Rp 2.000.000 (sisa Rp 1.000.000)
        $this->actingAs($owner)
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => '2026-12-14',
                'amount' => 2000000,
                'payment_method' => OrderPayment::METHOD_TUNAI,
                'payment_type' => OrderPayment::TYPE_DP,
            ])
            ->assertSessionHasNoErrors();

        // Pembayaran kedua Rp 1.500.000 melebihi sisa Rp 1.000.000 -> wajib ditolak
        $this->actingAs($owner)
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => '2026-12-15',
                'amount' => 1500000,
                'payment_method' => OrderPayment::METHOD_TRANSFER_BANK,
                'payment_type' => OrderPayment::TYPE_PELUNASAN,
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(2000000, $order->fresh()->paid_amount);
        $this->assertCount(1, $order->fresh()->payments);

        // Batalkan order -> pencatatan pembayaran berikutnya wajib ditolak
        $order->update([
            'status' => Order::STATUS_DIBATALKAN,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Dibatalkan oleh klien.',
        ]);

        $this->actingAs($owner)
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => '2026-12-16',
                'amount' => 1000000,
                'payment_method' => OrderPayment::METHOD_TRANSFER_BANK,
                'payment_type' => OrderPayment::TYPE_PELUNASAN,
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_staff_without_orders_permission_cannot_record_payment(): void
    {
        $this->seed(RbacSeeder::class);

        $order = $this->createSampleOrder(2000000);

        $restrictedRole = Role::create([
            'name' => 'Staf Konten Saja',
            'slug' => 'staf-konten-saja',
            'description' => 'Role tanpa akses orders.',
            'is_system' => false,
        ]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($restrictedRole->id);

        $this->actingAs($staff)
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => '2026-12-14',
                'amount' => 500000,
                'payment_method' => OrderPayment::METHOD_TUNAI,
                'payment_type' => OrderPayment::TYPE_DP,
            ])
            ->assertStatus(403);
    }
}