<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\PortfolioItem;
use App\Models\Service;
use Database\Seeders\PublicShowcaseSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicWebsiteAndInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_with_database_catalog_and_showcase_props(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Home')
                ->has('serviceCategories', 4)
                ->has('featuredPortfolios')
                ->has('liveWebsites', 0)
                ->has('featuredDigitalProducts')
            );

        $this->get('/layanan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Services', false)
                ->has('serviceCategories', 4)
            );

        $this->get('/layanan/pengembangan-aplikasi-web-kustom')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/ServiceDetail', false)
                ->where('service.code', 'SYS-01')
            );

        $this->get('/portofolio')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Portfolio', false)
                ->has('portfolios', 3)
            );

        $this->get('/produk-digital')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/DigitalProducts', false)
                ->has('digitalProducts', 3)
            );

        $this->get('/tentang-kami')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('public/About', false));

        $this->get('/kontak')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('public/Contact', false));
    }

    public function test_public_inquiry_submission_validates_dynamic_fields_and_flags_duplicate_customer_without_auto_merge(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $existingCustomer = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Drs. Hendra Wijaya',
            'organization_name' => 'SMK Harapan Bangsa',
            'whatsapp' => '081211112222',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('081211112222'),
            'email' => 'tu@smkharapan.sch.id',
            'status' => 'active',
        ]);

        $service = Service::with(['formFields.options'])->where('code', 'SYS-01')->firstOrFail();

        $invalidResponse = $this->post('/ajukan', [
            'service_id' => $service->id,
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Hendra Wijaya',
            'organization_name' => '',
            'whatsapp' => '+62 812-1111-2222',
            'answers' => [],
        ]);

        $invalidResponse->assertSessionHasErrors(['organization_name']);

        $answersPayload = $this->buildValidAnswersPayload($service);

        $validResponse = $this->post('/ajukan', [
            'service_id' => $service->id,
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Hendra Wijaya',
            'organization_name' => 'SMK Harapan Bangsa',
            'whatsapp' => '+62 812-1111-2222',
            'email' => 'tu@smkharapan.sch.id',
            'address' => 'Jl. Pendidikan No. 12, Bogor',
            'message' => 'Mohon penawaran pembuatan portal informasi sekolah.',
            'drive_url' => 'https://drive.google.com/drive/folders/contoh-brief-sekolah',
            'answers' => $answersPayload,
        ]);

        $validResponse->assertSessionHasNoErrors();
        $validResponse->assertSessionHas('submitted_inquiry');

        $inquiry = Inquiry::with(['answers', 'statusHistories'])->firstOrFail();

        $this->assertMatchesRegularExpression('/^INQ-\d{6}-0001$/', $inquiry->reference_number);
        $this->assertSame(Inquiry::STATUS_BARU, $inquiry->status);
        $this->assertNull($inquiry->customer_id);
        $this->assertSame(Inquiry::MATCH_NEEDS_REVIEW, $inquiry->customer_match_status);
        $this->assertCount($service->formFields->count(), $inquiry->answers);
        $this->assertCount(1, $inquiry->statusHistories);
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame($existingCustomer->id, $inquiry->findCustomerCandidates()->first()?->id);
    }

    public function test_public_inquiry_submission_auto_creates_and_links_new_customer_when_no_duplicate_exists(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $service = Service::with(['formFields.options'])->where('code', 'SYS-01')->firstOrFail();
        $answersPayload = $this->buildValidAnswersPayload($service);

        $response = $this->post('/ajukan', [
            'service_id' => $service->id,
            'customer_type' => Customer::TYPE_UMKM,
            'name' => 'Nadia Rahmawati',
            'organization_name' => 'Roastery Bogor',
            'whatsapp' => '081399887766',
            'email' => 'nadia@roasterybogor.id',
            'address' => 'Jl. Pajajaran No. 88, Bogor',
            'message' => 'Butuh sistem pemesanan grosir biji kopi.',
            'answers' => $answersPayload,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('submitted_inquiry');

        $this->assertDatabaseCount('customers', 1);

        $customer = Customer::firstOrFail();
        $this->assertSame('CST-0001', $customer->customer_code);
        $this->assertSame('Nadia Rahmawati', $customer->name);
        $this->assertSame('6281399887766', $customer->whatsapp_normalized);

        $inquiry = Inquiry::firstOrFail();
        $this->assertSame($customer->id, $inquiry->customer_id);
        $this->assertSame(Inquiry::MATCH_LINKED, $inquiry->customer_match_status);
    }

    public function test_home_receives_live_websites_with_safe_live_url_and_sanitizes_internal_items(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $internalItem = PortfolioItem::create([
            'title' => 'Dashboard Internal Klien',
            'slug' => 'dashboard-internal-klien',
            'category' => 'Pengembangan Sistem',
            'client_type' => 'Perusahaan',
            'description' => 'Sistem privat internal.',
            'live_url' => 'https://internal.klien.test',
            'live_status' => PortfolioItem::LIVE_STATUS_INTERNAL,
            'project_year' => 2026,
            'sort_order' => 1,
            'is_featured' => true,
            'is_published' => true,
        ]);

        $liveItem = PortfolioItem::create([
            'title' => 'Portal Sekolah Aktif',
            'slug' => 'portal-sekolah-aktif',
            'category' => 'Pengembangan Sistem',
            'client_type' => 'Sekolah',
            'description' => 'Website aktif produksi.',
            'live_url' => 'https://www.contoh-klien.test/aplikasi',
            'live_status' => PortfolioItem::LIVE_STATUS_LIVE,
            'project_year' => 2026,
            'sort_order' => 2,
            'is_featured' => true,
            'is_published' => true,
        ]);

        $demoItem = PortfolioItem::create([
            'title' => 'Sandbox Demo Inventaris',
            'slug' => 'sandbox-demo-inventaris',
            'category' => 'Pengembangan Sistem',
            'client_type' => 'UMKM',
            'description' => 'Prototipe interaktif.',
            'live_url' => 'https://demo.raffawstudio.test',
            'live_status' => PortfolioItem::LIVE_STATUS_DEMO,
            'project_year' => 2026,
            'sort_order' => 3,
            'is_featured' => false,
            'is_published' => true,
        ]);

        PortfolioItem::create([
            'title' => 'Situs Draf Belum Terbit',
            'slug' => 'situs-draf-belum-terbit',
            'category' => 'Pengembangan Sistem',
            'live_url' => 'https://draf-live.test',
            'live_status' => PortfolioItem::LIVE_STATUS_LIVE,
            'project_year' => 2026,
            'sort_order' => 0,
            'is_featured' => true,
            'is_published' => false,
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Home')
                ->has('liveWebsites', 2)
                ->where('liveWebsites.0.id', $liveItem->id)
                ->where('liveWebsites.0.live_status', PortfolioItem::LIVE_STATUS_LIVE)
                ->where('liveWebsites.0.live_status_label', 'Live')
                ->where('liveWebsites.0.safe_live_url', 'https://www.contoh-klien.test/aplikasi')
                ->where('liveWebsites.0.live_domain', 'contoh-klien.test')
                ->where('liveWebsites.1.id', $demoItem->id)
                ->where('liveWebsites.1.live_status', PortfolioItem::LIVE_STATUS_DEMO)
                ->where('liveWebsites.1.live_status_label', 'Live Demo')
                ->where('liveWebsites.1.safe_live_url', 'https://demo.raffawstudio.test')
                ->where('liveWebsites.1.live_domain', 'demo.raffawstudio.test')
                ->has('featuredPortfolios', 3)
                ->where('featuredPortfolios.0.id', $internalItem->id)
                ->where('featuredPortfolios.0.live_status', PortfolioItem::LIVE_STATUS_INTERNAL)
                ->where('featuredPortfolios.0.live_status_label', 'Sistem Internal')
                ->where('featuredPortfolios.0.safe_live_url', fn ($value): bool => $value === null || $value === '')
                ->where('featuredPortfolios.0.live_domain', fn ($value): bool => $value === null || $value === '')
            );
    }

    /**
     * @return array<int, mixed>
     */
    private function buildValidAnswersPayload(Service $service): array
    {
        $answersPayload = [];

        foreach ($service->formFields as $field) {
            $firstOptionLabel = $field->options->first()?->label;

            if ($field->field_type === 'multiple_choice' && $firstOptionLabel !== null) {
                $answersPayload[$field->id] = [$firstOptionLabel];
            } elseif (in_array($field->field_type, ['single_choice', 'dropdown'], true) && $firstOptionLabel !== null) {
                $answersPayload[$field->id] = $firstOptionLabel;
            } elseif ($field->field_type === 'number') {
                $answersPayload[$field->id] = '10';
            } elseif ($field->field_type === 'date') {
                $answersPayload[$field->id] = '2026-12-30';
            } else {
                $answersPayload[$field->id] = 'Profil Sekolah & PPDB Online';
            }
        }

        return $answersPayload;
    }
}