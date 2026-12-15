<?php

namespace Tests\Feature;

use App\Models\DigitalProduct;
use App\Models\PortfolioItem;
use Database\Seeders\PublicShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicShowcaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_showcase_seeder_seeds_portfolios_and_digital_products_idempotently(): void
    {
        $this->seed(PublicShowcaseSeeder::class);
        $this->seed(PublicShowcaseSeeder::class);

        $this->assertDatabaseCount('portfolio_items', 4);
        $this->assertSame(3, PortfolioItem::published()->count());
        $this->assertSame(2, PortfolioItem::published()->featured()->count());

        $this->assertDatabaseCount('digital_products', 3);
        $this->assertSame(3, DigitalProduct::published()->count());

        $proposalKit = DigitalProduct::with(['features', 'primaryLink'])
            ->where('code', 'DIG-001')
            ->firstOrFail();

        $this->assertSame('Rp 149.000', $proposalKit->formatted_price);
        $this->assertCount(3, $proposalKit->features);
        $this->assertNotNull($proposalKit->primaryLink);
        $this->assertSame('https://lynk.id/raffawstudio/proposal-kit', $proposalKit->primaryLink->url);
    }
}