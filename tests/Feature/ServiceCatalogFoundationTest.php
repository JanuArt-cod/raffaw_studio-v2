<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCatalogFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_catalog_seeder_seeds_categories_services_and_is_idempotent(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        Service::where('code', 'SYS-01')->update(['name' => 'Pengembangan Sistem Web Custom']);

        $this->seed(ServiceCatalogSeeder::class);

        $this->assertDatabaseCount('service_categories', 4);
        $this->assertDatabaseCount('services', 5);
        $this->assertDatabaseHas('services', [
            'code' => 'SYS-01',
            'name' => 'Pengembangan Sistem Web Custom',
        ]);
    }

    public function test_service_relations_and_price_formatting_work_across_all_modes(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $webService = Service::with(['category', 'primaryPricing', 'formFields.options'])
            ->where('code', 'SYS-01')
            ->firstOrFail();

        $this->assertSame('Pengelolaan & Pengembangan Sistem', $webService->category->name);
        $this->assertSame('Mulai Dari Rp 8.500.000', $webService->formattedPrice());
        $this->assertCount(4, $webService->formFields);
        $this->assertCount(4, $webService->formFields->first()->options);

        $portalService = Service::with('primaryPricing')->where('code', 'SYS-02')->firstOrFail();
        $this->assertSame('Konsultasi', $portalService->formattedPrice());

        $printService = Service::with('primaryPricing')->where('code', 'PRT-02')->firstOrFail();
        $this->assertSame('Harga Tetap Rp 1.200.000', $printService->formattedPrice());

        $category = ServiceCategory::firstOrFail();
        $hiddenService = Service::create([
            'category_id' => $category->id,
            'code' => 'HID-01',
            'name' => 'Layanan Privat',
            'slug' => 'layanan-privat',
            'pricing_mode' => Service::PRICING_HIDE,
            'is_active' => true,
        ]);

        $this->assertSame('Harga Tersembunyi', $hiddenService->formattedPrice());
    }
}