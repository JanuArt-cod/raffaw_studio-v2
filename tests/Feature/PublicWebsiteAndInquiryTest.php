<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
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
                ->has('featuredPortfolios', 3)
                ->has('featuredDigitalProducts', 3)
            );

        $this->get('/layanan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Services')
                ->has('serviceCategories', 4)
            );

        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $this->get("/layanan/{$service->slug}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/ServiceDetail')
                ->where('service.code', 'SYS-01')
            );

        $this->get("/ajukan?service={$service->slug}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/InquiryCreate')
                ->where('selectedServiceSlug', $service->slug)
                ->has('services')
                ->has('customerTypes', 5)
            );

        $this->get('/portofolio')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Portfolio')
                ->has('portfolios', 3)
            );

        $this->get('/produk-digital')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/DigitalProducts')
                ->has('digitalProducts', 3)
            );

        $this->get('/tentang-kami')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/About')
                ->where('serviceCategoriesCount', 4)
                ->where('publishedPortfoliosCount', 3)
            );

        $this->get('/kontak')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Contact')
            );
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

        $service = Service::with('formFields')->where('code', 'SYS-01')->firstOrFail();

        $invalidResponse = $this->post('/ajukan', [
            'service_id' => $service->id,
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Hendra Wijaya',
            'organization_name' => '',
            'whatsapp' => '+62 812-1111-2222',
            'answers' => [],
        ]);

        $invalidResponse->assertSessionHasErrors(['organization_name']);

        $answersPayload = [];
        foreach ($service->formFields as $field) {
            if ($field->field_type === 'multiple_choice' && is_array($field->options) && count($field->options) > 0) {
                $answersPayload[$field->id] = [$field->options[0]];
            } elseif ($field->field_type === 'single_choice' && is_array($field->options) && count($field->options) > 0) {
                $answersPayload[$field->id] = $field->options[0];
            } elseif ($field->field_type === 'number') {
                $answersPayload[$field->id] = '10';
            } elseif ($field->field_type === 'date') {
                $answersPayload[$field->id] = '2026-12-30';
            } else {
                $answersPayload[$field->id] = 'Profil Sekolah & PPDB Online';
            }
        }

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

        $this->get('/ajukan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/InquiryCreate')
                ->where('submittedInquiry.reference_number', $inquiry->reference_number)
            );
    }
}