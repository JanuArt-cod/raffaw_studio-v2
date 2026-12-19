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
        $categories = (Schema::hasTable('service_categories') && Schema::hasTable('services'))
            ? ServiceCategory::query()
                ->where('is_active', true)
                ->with(['services' => function ($query): void {
                    $query->where('is_active', true)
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

        $publishedPortfolios = Schema::hasTable('portfolio_items')
            ? PortfolioItem::query()
                ->published()
                ->with('primaryMedia')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->get()
                ->map(fn (PortfolioItem $item): array => $this->transformPortfolio($item))
                ->values()
            : collect();

        $featuredPortfolios = $publishedPortfolios
            ->take(3)
            ->values()
            ->all();

        $liveWebsites = $publishedPortfolios
            ->filter(fn (array $item): bool => in_array($item['live_status'], ['live', 'demo'], true)
                && $item['safe_live_url'] !== '')
            ->values()
            ->all();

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
            'featuredPortfolios' => $featuredPortfolios,
            'liveWebsites' => $liveWebsites,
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
            'formFields' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
        ]);

        if ($service->category && ! $service->category->is_active) {
            abort(404);
        }

        $relatedServices = Service::query()
            ->where('is_active', true)
            ->where('category_id', $service->category_id)
            ->where('id', '!=', $service->id)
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
        ];

        $mode = (string) ($service->pricing_mode ?? 'consultation');

        return [
            'id' => $service->id,
            'code' => $service->code,
            'name' => $service->name,
            'slug' => $service->slug,
            'summary' => (string) (data_get($service, 'summary') ?? data_get($service, 'short_description') ?? data_get($service, 'description') ?? ''),
            'pricing_mode' => $mode,
            'pricing_mode_label' => $pricingModeLabels[$mode] ?? 'Konsultasi',
            'formatted_price' => $service->formatted_price,
            'is_price_visible' => (bool) ($service->is_price_visible ?? true),
            'form_fields_count' => (int) ($service->form_fields_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPortfolio(PortfolioItem $item): array
    {
        $liveStatusLabels = [
            'live' => 'Live',
            'demo' => 'Live Demo',
            'internal' => 'Sistem Internal',
        ];

        $status = strtolower(trim((string) (data_get($item, 'live_status') ?? 'none')));
        $safeLiveUrl = $this->sanitizeExternalUrl(
            in_array($status, ['live', 'demo'], true)
                ? (string) (data_get($item, 'live_url') ?? '')
                : ''
        );

        $liveDomain = '';
        if ($safeLiveUrl !== '') {
            $host = (string) (parse_url($safeLiveUrl, PHP_URL_HOST) ?? '');
            $liveDomain = preg_replace('/^www\./i', '', $host) ?? '';
        }

        return [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category,
            'client_type' => $item->client_type ?? '',
            'description' => $item->description ?? '',
            'project_year' => $item->project_year,
            'is_featured' => (bool) $item->is_featured,
            'cover_url' => $item->cover_url,
            'live_status' => $status,
            'live_status_label' => $liveStatusLabels[$status] ?? '',
            'safe_live_url' => $safeLiveUrl,
            'live_domain' => $liveDomain,
        ];
    }

    private function sanitizeExternalUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $scheme = strtolower((string) (parse_url($trimmed, PHP_URL_SCHEME) ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        return filter_var($trimmed, FILTER_VALIDATE_URL) ? $trimmed : '';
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