<?php

namespace Tests\Feature;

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

class AdminPaymentIndexTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderFixture(User $owner, int $totalAmount = 6000000): Order
    {
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $customer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_COMPANY,
            'name' => 'Budi Santoso',
            'organization_name' => 'PT Maju Bersama',
            'whatsapp' => '081234567890',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081234567890'),
            'email' => 'budi@majubersama.co.id',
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
            'submitted_email' => $customer->email,
            'status' => Inquiry::STATUS_DIHUBUNGI,
            'message' => 'Pengembangan aplikasi operasional internal.',
        ]);

        return Order::createFromSource($inquiry, [
            'total_amount' => $totalAmount,
        ], null, null, $owner);
    }

    public function test_owner_can_view_payments_management_page_and_record_quick_payment(): void
    {
        $this->seed(RbacSeeder::class);
        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $order = $this->createOrderFixture($owner, 6000000);
        OrderPayment::recordForOrder($order, [
            'payment_date' => now()->toDateString(),
            'amount' => 2500000,
            'payment_method' => OrderPayment::METHOD_TRANSFER_BANK,
            'payment_type' => OrderPayment::TYPE_DP,
            'reference_note' => 'TRF-BCA-001',
        ], $owner);

        $response = $this->actingAs($owner)->get('/admin/payments');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/Payments/Index')
            ->where('summary.total_collected', 2500000)
            ->where('summary.total_outstanding', 3500000)
            ->where('summary.outstanding_count', 1)
            ->where('summary.paid_orders_count', 0)
            ->has('payments.data', 1)
            ->where('payments.data.0.payment_method', 'transfer_bank')
            ->where('payments.data.0.reference_note', 'TRF-BCA-001')
            ->has('outstandingOrders', 1)
            ->where('outstandingOrders.0.remaining_amount', 3500000)
            ->where('canRecordPayment', true)
        );

        // Catat pelunasan cepat dari /admin/payments -> wajib redirect kembali ke /admin/payments
        $quickPayResponse = $this->actingAs($owner)
            ->from('/admin/payments')
            ->post("/admin/orders/{$order->id}/payments", [
                'payment_date' => now()->toDateString(),
                'amount' => 3500000,
                'payment_method' => OrderPayment::METHOD_QRIS,
                'payment_type' => OrderPayment::TYPE_PELUNASAN,
                'reference_note' => 'QRIS-002',
            ]);

        $quickPayResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/payments');

        $this->assertSame(Order::PAYMENT_LUNAS, $order->fresh()->payment_status);
    }

    public function test_staff_without_orders_view_permission_is_forbidden_from_payments_page(): void
    {
        $this->seed(RbacSeeder::class);

        $restrictedRole = Role::create([
            'name' => 'Staf Tanpa Akses Pembayaran',
            'slug' => 'staf-tanpa-akses-pembayaran',
            'description' => 'Role pengujian tanpa izin melihat pesanan dan pembayaran.',
            'is_system_role' => false,
        ]);

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($restrictedRole->id);

        $this->actingAs($staff)
            ->get('/admin/payments')
            ->assertForbidden();
    }
}
