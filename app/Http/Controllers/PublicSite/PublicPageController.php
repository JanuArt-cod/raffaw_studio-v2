<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\DigitalProduct;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function home(): Response
    {
        $hasServiceTables = Schema::hasTable('service_categories') && Schema::hasTable('services');
        $hasIsFeaturedColumn = $hasServiceTables && Schema::hasColumn('services', 'is_featured');

        $categories = $hasServiceTables
            ? ServiceCategory::query()
                ->where('is_active', true)
                ->with(['services' => function ($query): void {
                    $query->where('is_active', true)
                        ->with('primaryPricing')
                        ->orderBy('sort_order')
                        ->orderBy('id');
                }])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (ServiceCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => (string) (data_get($category, 'description') ?? ''),
                    'services' => $category->services
                        ->map(fn (Service $service): array => $this->transformServiceSummary($service))
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all()
            : [];

        $featuredServices = [];
        if ($hasServiceTables) {
            $featuredLimit = 3;
            $featuredCandidates = collect();

            if ($hasIsFeaturedColumn) {
                $featuredCandidates = Service::query()
                    ->where('is_active', true)
                    ->where('is_featured', true)
                    ->whereHas('category', fn ($query) => $query->where('is_active', true))
                    ->with(['category:id,name,slug', 'primaryPricing'])
                    ->inRandomOrder()
                    ->limit($featuredLimit)
                    ->get();
            }

            $remainingSlots = $featuredLimit - $featuredCandidates->count();

            if ($remainingSlots > 0) {
                $randomFallback = Service::query()
                    ->where('is_active', true)
                    ->whereHas('category', fn ($query) => $query->where('is_active', true))
                    ->when(
                        $featuredCandidates->isNotEmpty(),
                        fn ($query) => $query->whereNotIn('id', $featuredCandidates->pluck('id')->all())
                    )
                    ->with(['category:id,name,slug', 'primaryPricing'])
                    ->inRandomOrder()
                    ->limit($remainingSlots)
                    ->get();

                $featuredCandidates = $featuredCandidates->concat($randomFallback);
            }

            $featuredServices = $featuredCandidates
                ->map(fn (Service $service): array => [
                    ...$this->transformServiceSummary($service),
                    'category_name' => $service->category?->name ?? 'Layanan',
                ])
                ->values()
                ->all();
        }

        $featuredPortfolios = Schema::hasTable('portfolio_items')
            ? PortfolioItem::query()
                ->published()
                ->with('primaryMedia')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(4)
                ->get()
                ->map(fn (PortfolioItem $item): array => $this->transformPortfolio($item))
                ->values()
                ->all()
            : [];

        $featuredDigitalProducts = Schema::hasTable('digital_products')
            ? DigitalProduct::query()
                ->published()
                ->with(['features', 'primaryLink'])
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (DigitalProduct $product): array => $this->transformDigitalProduct($product))
                ->values()
                ->all()
            : [];

        return Inertia::render('public/Home', [
            'serviceCategories' => $categories,
            'featuredServices' => $featuredServices,
            'featuredPortfolios' => $featuredPortfolios,
            'featuredDigitalProducts' => $featuredDigitalProducts,
        ]);
    }

    public function services(Request $request): Response
    {
        $selectedCategory = trim((string) $request->query('category', ''));

        $categories = (Schema::hasTable('service_categories') && Schema::hasTable('services'))
            ? ServiceCategory::query()
                ->where('is_active', true)
                ->with(['services' => function ($query): void {
                    $query->where('is_active', true)
                        ->with('primaryPricing')
                        ->withCount('formFields')
                        ->orderBy('sort_order')
                        ->orderBy('id');
                }])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (ServiceCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => (string) (data_get($category, 'description') ?? ''),
                    'services' => $category->services
                        ->map(fn (Service $service): array => $this->transformServiceSummary($service))
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('public/Services', [
            'serviceCategories' => $categories,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function serviceDetail(Service $service): Response
    {
        if (! $service->is_active) {
            abort(404);
        }

        $service->load([
            'category',
            'primaryPricing',
            'formFields' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
        ]);

        if ($service->category && ! $service->category->is_active) {
            abort(404);
        }

        $relatedServices = Service::query()
            ->where('is_active', true)
            ->where('category_id', $service->category_id)
            ->where('id', '!=', $service->id)
            ->with('primaryPricing')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(3)
            ->get()
            ->map(fn (Service $item): array => $this->transformServiceSummary($item))
            ->values()
            ->all();

        return Inertia::render('public/ServiceDetail', [
            'service' => [
                ...$this->transformServiceSummary($service),
                'description' => (string) (data_get($service, 'description') ?? data_get($service, 'summary') ?? ''),
                'deliverables' => data_get($service, 'deliverables'),
                'estimated_duration' => (string) (data_get($service, 'estimated_duration') ?? ''),
                'category' => $service->category ? [
                    'id' => $service->category->id,
                    'name' => $service->category->name,
                    'slug' => $service->category->slug,
                ] : null,
                'form_fields' => $service->formFields
                    ->map(fn ($field): array => [
                        'id' => $field->id,
                        'label' => $field->label,
                        'field_type' => $field->field_type,
                        'is_required' => (bool) $field->is_required,
                    ])
                    ->values()
                    ->all(),
            ],
            'relatedServices' => $relatedServices,
        ]);
    }

    public function portfolios(Request $request): Response
    {
        $items = Schema::hasTable('portfolio_items')
            ? PortfolioItem::query()
                ->published()
                ->with('primaryMedia')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->get()
                ->map(fn (PortfolioItem $item): array => $this->transformPortfolio($item))
                ->values()
                ->all()
            : [];

        $categories = collect($items)
            ->pluck('category')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return Inertia::render('public/Portfolio', [
            'portfolios' => $items,
            'categories' => $categories,
            'selectedCategory' => trim((string) $request->query('category', 'Semua')) ?: 'Semua',
        ]);
    }

    public function digitalProducts(Request $request): Response
    {
        $products = Schema::hasTable('digital_products')
            ? DigitalProduct::query()
                ->published()
                ->with(['features', 'primaryLink'])
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->get()
                ->map(fn (DigitalProduct $product): array => $this->transformDigitalProduct($product))
                ->values()
                ->all()
            : [];

        $categories = collect($products)
            ->pluck('category')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return Inertia::render('public/DigitalProducts', [
            'digitalProducts' => $products,
            'categories' => $categories,
            'selectedCategory' => trim((string) $request->query('category', 'Semua')) ?: 'Semua',
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('public/About', [
            'serviceCategoriesCount' => Schema::hasTable('service_categories')
                ? ServiceCategory::query()->where('is_active', true)->count()
                : 0,
            'activeServicesCount' => Schema::hasTable('services')
                ? Service::query()->where('is_active', true)->count()
                : 0,
            'publishedPortfoliosCount' => Schema::hasTable('portfolio_items')
                ? PortfolioItem::query()->published()->count()
                : 0,
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('public/Contact');
    }

    /**
     * @return array<string, mixed>
     */
    private function transformServiceSummary(Service $service): array
    {
        $pricingModeLabels = [
            'fixed' => 'Harga Tetap',
            'starting_from' => 'Mulai Dari',
            'consultation' => 'Konsultasi',
            'hide_price' => 'Konsultasi',
        ];

        $mode = (string) ($service->pricing_mode ?? 'consultation');
        $formattedPrice = method_exists($service, 'formattedPrice')
            ? (string) $service->formattedPrice()
            : (string) ($service->formatted_price ?? '');

        if ($mode === 'hide_price') {
            $formattedPrice = 'Hubungi Studio';
        } elseif (trim($formattedPrice) === '') {
            $formattedPrice = 'Konsultasi';
        }

        $summary = (string) (
            data_get($service, 'summary')
            ?? data_get($service, 'short_description')
            ?? data_get($service, 'description')
            ?? ''
        );

        return [
            'id' => $service->id,
            'code' => $service->code,
            'name' => $service->name,
            'slug' => $service->slug,
            'summary' => $summary,
            'short_description' => $summary,
            'pricing_mode' => $mode,
            'pricing_mode_label' => $pricingModeLabels[$mode] ?? 'Konsultasi',
            'formatted_price' => $formattedPrice,
            'price_display' => $formattedPrice,
            'is_price_visible' => $mode !== 'hide_price' && (bool) ($service->is_price_visible ?? true),
            'is_featured' => (bool) ($service->is_featured ?? false),
            'form_fields_count' => (int) ($service->form_fields_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPortfolio(PortfolioItem $item): array
    {
        $clientType = (string) ($item->client_type ?? '');
        $description = (string) ($item->description ?? '');

        return [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category,
            'client_type' => $clientType,
            'client_segment' => $clientType,
            'description' => $description,
            'summary' => $description,
            'project_year' => $item->project_year,
            'is_featured' => (bool) $item->is_featured,
            'cover_url' => $item->cover_url,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformDigitalProduct(DigitalProduct $product): array
    {
        $thumbnailUrl = $product->thumbnail_url;

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'slug' => $product->slug,
            'category' => $product->category,
            'format_label' => $product->format_label ?? '',
            'description' => $product->description ?? '',
            'formatted_price' => $product->formatted_price,
            'thumbnail_url' => $thumbnailUrl,
            'cover_url' => $thumbnailUrl,
            'features' => $product->features
                ->pluck('feature_text')
                ->values()
                ->all(),
            'external_url' => $product->primaryLink?->url ?? '',
            'external_label' => $product->primaryLink?->label ?? 'Beli di Lynk.id',
            'external_platform' => $product->primaryLink?->platform ?? 'lynk.id',
        ];
    }
}