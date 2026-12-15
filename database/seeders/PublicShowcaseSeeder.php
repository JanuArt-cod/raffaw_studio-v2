<?php

namespace Database\Seeders;

use App\Models\DigitalProduct;
use App\Models\DigitalProductFeature;
use App\Models\DigitalProductLink;
use App\Models\PortfolioItem;
use Illuminate\Database\Seeder;

class PublicShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (PortfolioItem::query()->count() === 0) {
            $portfolios = [
                [
                    'title' => 'Portal Inventaris Cabang Terpadu',
                    'slug' => 'portal-inventaris-cabang-terpadu',
                    'category' => 'Pengembangan Sistem',
                    'client_type' => 'Perusahaan',
                    'description' => 'Sistem informasi pengelolaan stok lintas cabang, mutasi barang, dan pelaporan audit harian berbasis web.',
                    'project_year' => 2026,
                    'sort_order' => 1,
                    'is_featured' => true,
                    'is_published' => true,
                ],
                [
                    'title' => 'Sistem PPDB & Akademik Sekolah',
                    'slug' => 'sistem-ppdb-dan-akademik-sekolah',
                    'category' => 'Pengembangan Sistem',
                    'client_type' => 'Sekolah',
                    'description' => 'Platform penerimaan peserta didik baru, verifikasi berkas, pengolahan nilai, dan rekap administrasi sekolah.',
                    'project_year' => 2026,
                    'sort_order' => 2,
                    'is_featured' => true,
                    'is_published' => true,
                ],
                [
                    'title' => 'Identitas Visual & Pedoman Merek',
                    'slug' => 'identitas-visual-dan-pedoman-merek',
                    'category' => 'Desain Grafis',
                    'client_type' => 'Organisasi',
                    'description' => 'Perancangan logo utama, sistem tipografi monokrom, serta buku panduan penerapan identitas pada media cetak & digital.',
                    'project_year' => 2026,
                    'sort_order' => 3,
                    'is_featured' => false,
                    'is_published' => true,
                ],
                [
                    'title' => 'Seri Kemasan Kopi Artisan Aksara',
                    'slug' => 'seri-kemasan-kopi-artisan-aksara',
                    'category' => 'Percetakan',
                    'client_type' => 'UMKM',
                    'description' => 'Desain struktur kemasan standing pouch dan produksi cetak label matte tahan lembap untuk lini kopi sangrai lokal.',
                    'project_year' => 2026,
                    'sort_order' => 4,
                    'is_featured' => false,
                    'is_published' => false,
                ],
            ];

            foreach ($portfolios as $item) {
                PortfolioItem::create($item);
            }
        }

        if (DigitalProduct::query()->count() === 0) {
            $products = [
                [
                    'code' => 'DIG-001',
                    'name' => 'Template Proposal Bisnis & Penawaran Studio',
                    'slug' => 'template-proposal-bisnis-penawaran-studio',
                    'category' => 'Dokumen Bisnis',
                    'format_label' => 'Format Figma & PDF',
                    'description' => 'Paket tata letak proposal proyek dan rincian anggaran siap pakai untuk studio kreatif, konsultan IT, dan agensi.',
                    'price_amount' => 149000,
                    'price_label' => null,
                    'currency' => 'IDR',
                    'sort_order' => 1,
                    'is_published' => true,
                    'features' => [
                        '24 halaman tata letak modular siap sunting',
                        'Tabel rincian biaya dan termin pembayaran',
                        'Panduan tipografi dan grid editorial',
                    ],
                    'link' => [
                        'label' => 'Beli di Lynk.id',
                        'platform' => 'lynk.id',
                        'url' => 'https://lynk.id/raffawstudio/proposal-kit',
                    ],
                ],
                [
                    'code' => 'DIG-002',
                    'name' => 'Kit Identitas Merek Minimalis — Vol. 02',
                    'slug' => 'kit-identitas-merek-minimalis-vol-02',
                    'category' => 'Kit Desain',
                    'format_label' => 'Format AI, EPS & Brand Guide',
                    'description' => 'Kerangka sistem identitas visual untuk UMKM dan rintisan bisnis meliputi logo grid, kartu nama, dan pedoman merek.',
                    'price_amount' => 229000,
                    'price_label' => null,
                    'currency' => 'IDR',
                    'sort_order' => 2,
                    'is_published' => true,
                    'features' => [
                        '12 kerangka logo geometris berbasis grid',
                        'Template brand guidelines 18 halaman',
                        'Mockup kartu nama & kop surat siap cetak',
                    ],
                    'link' => [
                        'label' => 'Beli di Lynk.id',
                        'platform' => 'lynk.id',
                        'url' => 'https://lynk.id/raffawstudio/brand-kit-v2',
                    ],
                ],
                [
                    'code' => 'DIG-003',
                    'name' => 'Checklist Audit Pra-Cetak & Kemasan UMKM',
                    'slug' => 'checklist-audit-pra-cetak-kemasan-umkm',
                    'category' => 'Panduan Produksi',
                    'format_label' => 'Format PDF & Spreadsheet',
                    'description' => 'Daftar periksa teknis CMYK, bleed, resolusi, dan spesifikasi bahan sebelum mengirim file ke percetakan.',
                    'price_amount' => 79000,
                    'price_label' => null,
                    'currency' => 'IDR',
                    'sort_order' => 3,
                    'is_published' => true,
                    'features' => [
                        '35 poin pemeriksaan file pra-cetak',
                        'Kalkulator estimasi ukuran bleed & lipatan',
                        'Panduan pemilihan jenis kertas & laminasi',
                    ],
                    'link' => [
                        'label' => 'Beli di Lynk.id',
                        'platform' => 'lynk.id',
                        'url' => 'https://lynk.id/raffawstudio/prepress-checklist',
                    ],
                ],
            ];

            foreach ($products as $productData) {
                $features = $productData['features'];
                $link = $productData['link'];
                unset($productData['features'], $productData['link']);

                $product = DigitalProduct::create($productData);

                foreach ($features as $index => $featureText) {
                    DigitalProductFeature::create([
                        'digital_product_id' => $product->id,
                        'feature_text' => $featureText,
                        'sort_order' => $index + 1,
                    ]);
                }

                DigitalProductLink::create([
                    'digital_product_id' => $product->id,
                    'label' => $link['label'],
                    'platform' => $link['platform'],
                    'url' => $link['url'],
                    'is_primary' => true,
                    'is_active' => true,
                ]);
            }
        }
    }
}