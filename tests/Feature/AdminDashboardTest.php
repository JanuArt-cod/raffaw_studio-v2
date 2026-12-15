<?php

namespace Tests\Feature;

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

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_live_dashboard_metrics_and_recent_records(): void
    {
        $this->seed([
            RbacSeeder::class,
            ServiceCatalogSeeder::class,
            ServiceWorkflowSeeder::class,
        ]);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::query()->firstOrFail();

        $newInquiry = Inquiry::create([
            'reference_number' => 'INQ-202612-0001',
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => 'business',
            'submitted_name' => 'Andi Pratama',
            'submitted_organization_name' => 'CV Karya Mandiri',
            'submitted_whatsapp' => '081234567890',
            'submitted_whatsapp_normalized' => '6281234567890',
            'status' => Inquiry::STATUS_BARU,
            'message' => 'Butuh pembuatan landing page perusahaan.',
        ]);

        $orderSourceInquiry = Inquiry::create([
            'reference_number' => 'INQ-202612-0002',
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => 'institution',
            'submitted_name' => 'Rina Kartika',
            'submitted_organization_name' => 'SMK Negeri 2 Bogor',
            'submitted_whatsapp' => '081298765432',
            'submitted_whatsapp_normalized' => '6281298765432',
            'status' => Inquiry::STATUS_BARU,
            'message' => 'Pengembangan portal sekolah.',
        ]);

        $order = Order::createFromSource($orderSourceInquiry, [
            'total_amount' => 5_000_000,
        ], null, null, $owner);

        OrderPayment::recordForOrder($order, [
            'payment_date' => now()->toDateString(),
            'amount' => 2_000_000,
            'payment_method' => OrderPayment::METHOD_TRANSFER_BANK,
            'payment_type' => OrderPayment::TYPE_DP,
        ], $owner);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('metrics.total_inquiries', 2)
                ->where('metrics.new_inquiries', 1)
                ->where('metrics.active_orders', 1)
                ->where('metrics.outstanding_orders_count', 1)
                ->where('metrics.outstanding_amount', 3_000_000)
                ->where('metrics.monthly_revenue', 2_000_000)
                ->where('metrics.monthly_payments_count', 1)
                ->has('recentInquiries', 2)
                ->where('recentInquiries.0.reference_number', $orderSourceInquiry->reference_number)
                ->where('recentInquiries.1.reference_number', $newInquiry->reference_number)
                ->has('recentOrders', 1)
                ->where('recentOrders.0.order_number', $order->order_number)
            );
    }

    public function test_staff_without_dashboard_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);

        $restrictedRole = Role::create([
            'name' => 'Operator Terbatas',
            'slug' => 'operator-terbatas',
            'description' => 'Tanpa izin melihat dasbor.',
            'is_system_role' => false,
        ]);

        $staff = User::create([
            'name' => 'Staf Terbatas',
            'email' => 'terbatas@raffawstudio.test',
            'password' => 'Password123!',
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->sync([$restrictedRole->id]);

        $this->actingAs($staff)
            ->get('/admin')
            ->assertForbidden();
    }
}