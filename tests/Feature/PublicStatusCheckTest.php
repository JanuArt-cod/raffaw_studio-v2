<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\InquiryAnswer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Database\Seeders\ServiceWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicStatusCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_visitor_can_view_status_check_page_without_login(): void
    {
        $this->get('/cek-status')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/StatusCheck')
                ->where('hasSearched', false)
                ->where('result', null)
            );
    }

    public function test_customer_can_track_inquiry_official_quotations_and_order_stages_with_matching_whatsapp(): void
    {
        $this->seed([
            RbacSeeder::class,
            ServiceCatalogSeeder::class,
            ServiceWorkflowSeeder::class,
        ]);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $customer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Ahmad Fauzi',
            'organization_name' => 'SMK Negeri 1 Bogor',
            'whatsapp' => '081299887766',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081299887766'),
            'status' => 'active',
        ]);

        $inquiry = Inquiry::create([
            'reference_number' => 'INQ-202612-0042',
            'customer_id' => $customer->id,
            'customer_match_status' => Inquiry::MATCH_LINKED,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_SCHOOL,
            'submitted_name' => $customer->name,
            'submitted_organization_name' => $customer->organization_name,
            'submitted_whatsapp' => $customer->whatsapp,
            'submitted_whatsapp_normalized' => $customer->whatsapp_normalized,
            'status' => Inquiry::STATUS_DIHUBUNGI,
            'message' => 'Pengembangan portal akademik sekolah.',
        ]);

        InquiryAnswer::create([
            'inquiry_id' => $inquiry->id,
            'field_label_snapshot' => 'Jumlah Pengguna Aktif',
            'field_type_snapshot' => 'short_text',
            'answer_value' => '1.200 Siswa & Guru',
            'sort_order' => 1,
        ]);

        // Penawaran Draft TIDAK boleh tampil ke publik
        Quotation::create([
            'quotation_number' => 'QTN-202612-0010',
            'inquiry_id' => $inquiry->id,
            'customer_id' => $customer->id,
            'revision_number' => 1,
            'service_name_snapshot' => $service->name,
            'customer_name_snapshot' => $customer->name,
            'customer_whatsapp_snapshot' => $customer->whatsapp,
            'status' => Quotation::STATUS_DRAFT,
            'subtotal' => 9999999,
            'total' => 9999999,
        ]);

        // Penawaran Resmi (Disetujui) WAJIB tampil
        $approvedQuotation = Quotation::create([
            'quotation_number' => 'QTN-202612-0011',
            'inquiry_id' => $inquiry->id,
            'customer_id' => $customer->id,
            'revision_number' => 1,
            'service_name_snapshot' => $service->name,
            'customer_name_snapshot' => $customer->name,
            'customer_whatsapp_snapshot' => $customer->whatsapp,
            'status' => Quotation::STATUS_DISETUJUI,
            'subtotal' => 8500000,
            'total' => 8500000,
        ]);

        QuotationItem::create([
            'quotation_id' => $approvedQuotation->id,
            'item_name' => 'Paket Sistem Akademik Web',
            'unit_label' => 'Paket',
            'quantity' => 1,
            'unit_price' => 8500000,
            'sort_order' => 1,
        ]);

        $order = Order::createFromSource($inquiry, [
            'total_amount' => 8500000,
        ], $approvedQuotation, null, $owner);

        OrderPayment::recordForOrder($order, [
            'payment_date' => now()->toDateString(),
            'amount' => 4000000,
            'payment_method' => OrderPayment::METHOD_TRANSFER_BANK,
            'payment_type' => OrderPayment::TYPE_DP,
            'reference_note' => 'TRF-001',
        ], $owner);

        // Cek dengan format +62 dan nomor referensi INQ-...
        $this->get('/cek-status?code=inq-202612-0042&whatsapp=%2B62%20812-9988-7766')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/StatusCheck')
                ->where('lookupError', null)
                ->where('result.inquiry.reference_number', 'INQ-202612-0042')
                ->where('result.inquiry.answers.0.value', '1.200 Siswa & Guru')
                ->has('result.quotations', 1)
                ->where('result.quotations.0.quotation_number', 'QTN-202612-0011')
                ->has('result.orders', 1)
                ->where('result.orders.0.order_number', $order->order_number)
                ->where('result.orders.0.paid_amount', 4000000)
                ->where('result.orders.0.remaining_amount', 4500000)
            );

        // Cek menggunakan nomor pesanan ORD-... secara langsung
        $this->get("/cek-status?code={$order->order_number}&whatsapp=081299887766")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lookupError', null)
                ->where('result.inquiry.reference_number', 'INQ-202612-0042')
            );
    }

    public function test_mismatched_whatsapp_is_rejected_without_leaking_record_data(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        Inquiry::create([
            'reference_number' => 'INQ-202612-0099',
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_INDIVIDUAL,
            'submitted_name' => 'Rahasia Klien',
            'submitted_whatsapp' => '081211112222',
            'submitted_whatsapp_normalized' => '6281211112222',
            'status' => Inquiry::STATUS_BARU,
        ]);

        $this->get('/cek-status?code=INQ-202612-0099&whatsapp=081299990000')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('hasSearched', true)
                ->where('result', null)
                ->whereNot('lookupError', null)
            );
    }
}