<?php

namespace Database\Seeders;

use App\Models\FormFieldOption;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceFormField;
use App\Models\ServicePricing;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'slug' => 'percetakan',
                'name' => 'Percetakan',
                'description' => 'Layanan produksi cetak dokumen, kemasan, banner, dan materi promosi fisik.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'desain-grafis',
                'name' => 'Desain Grafis',
                'description' => 'Perancangan identitas merek, materi promosi visual, dan tata letak publikasi.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'pengembangan-sistem',
                'name' => 'Pengelolaan & Pengembangan Sistem',
                'description' => 'Pengembangan aplikasi web, portal akademik, dan otomasi alur kerja.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'produk-digital',
                'name' => 'Produk Digital',
                'description' => 'Template siap pakai dan aset digital studio.',
                'sort_order' => 4,
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $categoryData) {
            $category = ServiceCategory::firstOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'description' => $categoryData['description'],
                    'sort_order' => $categoryData['sort_order'],
                    'is_active' => true,
                ]
            );
            $categoryMap[$categoryData['slug']] = $category;
        }

        $services = [
            [
                'code' => 'SYS-01',
                'category_slug' => 'pengembangan-sistem',
                'name' => 'Pengembangan Aplikasi Web Kustom',
                'slug' => 'pengembangan-aplikasi-web-kustom',
                'description' => 'Pembuatan aplikasi web terintegrasi untuk operasional bisnis, institusi, dan manajemen data.',
                'pricing_mode' => Service::PRICING_STARTING_FROM,
                'amount' => 8500000,
                'target_audiences' => ['Perusahaan', 'UMKM', 'Sekolah / Institusi'],
                'show_drive_link_field' => true,
                'sort_order' => 1,
                'is_active' => true,
                'fields' => [
                    [
                        'label' => 'Jenis Sistem yang Dibutuhkan',
                        'field_type' => ServiceFormField::TYPE_DROPDOWN,
                        'is_required' => true,
                        'options' => [
                            'Portal Web / CMS',
                            'Aplikasi Inventaris Cabang',
                            'Sistem Akademik / PPDB',
                            'Integrasi API Internal',
                        ],
                    ],
                    [
                        'label' => 'Estimasi Jumlah Pengguna Aktif',
                        'field_type' => ServiceFormField::TYPE_DROPDOWN,
                        'is_required' => true,
                        'options' => [
                            '1 – 10 Pengguna',
                            '11 – 50 Pengguna',
                            'Lebih dari 50 Pengguna',
                        ],
                    ],
                    [
                        'label' => 'Target Waktu Peluncuran',
                        'field_type' => ServiceFormField::TYPE_SHORT_TEXT,
                        'placeholder' => 'Contoh: Awal semester depan / 6 minggu',
                        'is_required' => true,
                        'options' => [],
                    ],
                    [
                        'label' => 'Referensi Sistem atau Catatan Teknis',
                        'field_type' => ServiceFormField::TYPE_LONG_TEXT,
                        'placeholder' => 'Jelaskan alur kerja saat ini atau fitur wajib...',
                        'is_required' => false,
                        'options' => [],
                    ],
                ],
            ],
            [
                'code' => 'SYS-02',
                'category_slug' => 'pengembangan-sistem',
                'name' => 'Portal Akademik & PPDB Sekolah',
                'slug' => 'portal-akademik-ppdb-sekolah',
                'description' => 'Sistem informasi sekolah, pendaftaran peserta didik baru, dan administrasi nilai.',
                'pricing_mode' => Service::PRICING_CONSULTATION,
                'amount' => null,
                'target_audiences' => ['Sekolah / Institusi'],
                'show_drive_link_field' => true,
                'sort_order' => 2,
                'is_active' => true,
                'fields' => [
                    [
                        'label' => 'Jenjang Satuan Pendidikan',
                        'field_type' => ServiceFormField::TYPE_SINGLE_CHOICE,
                        'is_required' => true,
                        'options' => ['SD / MI', 'SMP / MTs', 'SMA / SMK / MA', 'Perguruan Tinggi / Lembaga'],
                    ],
                    [
                        'label' => 'Perkiraan Jumlah Siswa / Pendaftar',
                        'field_type' => ServiceFormField::TYPE_NUMBER,
                        'placeholder' => 'Contoh: 450',
                        'is_required' => true,
                        'options' => [],
                    ],
                ],
            ],
            [
                'code' => 'DES-01',
                'category_slug' => 'desain-grafis',
                'name' => 'Identitas Visual & Pedoman Merek',
                'slug' => 'identitas-visual-pedoman-merek',
                'description' => 'Perancangan logo utama, sistem warna, tipografi, dan pedoman penggunaan merek.',
                'pricing_mode' => Service::PRICING_STARTING_FROM,
                'amount' => 3500000,
                'target_audiences' => ['Perusahaan', 'UMKM', 'Organisasi'],
                'show_drive_link_field' => true,
                'sort_order' => 3,
                'is_active' => true,
                'fields' => [
                    [
                        'label' => 'Nama Merek / Usaha',
                        'field_type' => ServiceFormField::TYPE_SHORT_TEXT,
                        'is_required' => true,
                        'options' => [],
                    ],
                    [
                        'label' => 'Kebutuhan Turunan Identitas',
                        'field_type' => ServiceFormField::TYPE_MULTIPLE_CHOICE,
                        'is_required' => true,
                        'options' => ['Logo Utama & Sekunder', 'Kartu Nama & Kop Surat', 'Template Media Sosial', 'Brand Guidelines PDF'],
                    ],
                ],
            ],
            [
                'code' => 'PRT-02',
                'category_slug' => 'percetakan',
                'name' => 'Cetak Kemasan & Label Produk',
                'slug' => 'cetak-kemasan-label-produk',
                'description' => 'Produksi cetak stiker label produk, dus kemasan, dan finishing laminasi.',
                'pricing_mode' => Service::PRICING_FIXED,
                'amount' => 1200000,
                'target_audiences' => ['UMKM', 'Perusahaan'],
                'show_drive_link_field' => true,
                'sort_order' => 4,
                'is_active' => true,
                'fields' => [
                    [
                        'label' => 'Jumlah Cetak (Pcs / Lembar)',
                        'field_type' => ServiceFormField::TYPE_NUMBER,
                        'is_required' => true,
                        'options' => [],
                    ],
                    [
                        'label' => 'Tanggal Target Pengiriman',
                        'field_type' => ServiceFormField::TYPE_DATE,
                        'is_required' => false,
                        'options' => [],
                    ],
                ],
            ],
            [
                'code' => 'PRT-04',
                'category_slug' => 'percetakan',
                'name' => 'Cetak Kalender Meja Tahunan',
                'slug' => 'cetak-kalender-meja-tahunan',
                'description' => 'Cetak kalender meja spiral hardboard untuk promosi akhir tahun institusi dan perusahaan.',
                'pricing_mode' => Service::PRICING_FIXED,
                'amount' => 950000,
                'target_audiences' => ['Perusahaan', 'Sekolah / Institusi', 'Organisasi'],
                'show_drive_link_field' => true,
                'sort_order' => 5,
                'is_active' => false,
                'fields' => [
                    [
                        'label' => 'Jumlah Eksemplar',
                        'field_type' => ServiceFormField::TYPE_NUMBER,
                        'is_required' => true,
                        'options' => [],
                    ],
                ],
            ],
        ];

        foreach ($services as $serviceData) {
            $category = $categoryMap[$serviceData['category_slug']];

            $service = Service::firstOrCreate(
                ['code' => $serviceData['code']],
                [
                    'category_id' => $category->id,
                    'name' => $serviceData['name'],
                    'slug' => $serviceData['slug'],
                    'description' => $serviceData['description'],
                    'pricing_mode' => $serviceData['pricing_mode'],
                    'target_audiences' => $serviceData['target_audiences'],
                    'show_drive_link_field' => $serviceData['show_drive_link_field'],
                    'sort_order' => $serviceData['sort_order'],
                    'is_active' => $serviceData['is_active'],
                ]
            );

            if ($service->pricings()->count() === 0) {
                ServicePricing::create([
                    'service_id' => $service->id,
                    'label' => 'Harga Utama',
                    'amount' => $serviceData['amount'],
                    'currency' => 'IDR',
                    'is_active' => true,
                    'sort_order' => 1,
                ]);
            }

            if ($service->formFields()->count() === 0) {
                foreach ($serviceData['fields'] as $fieldIndex => $fieldData) {
                    $field = ServiceFormField::create([
                        'service_id' => $service->id,
                        'label' => $fieldData['label'],
                        'field_type' => $fieldData['field_type'],
                        'placeholder' => $fieldData['placeholder'] ?? null,
                        'help_text' => $fieldData['help_text'] ?? null,
                        'is_required' => $fieldData['is_required'],
                        'sort_order' => $fieldIndex + 1,
                        'is_active' => true,
                    ]);

                    foreach ($fieldData['options'] as $optionIndex => $optionLabel) {
                        FormFieldOption::create([
                            'field_id' => $field->id,
                            'label' => $optionLabel,
                            'value' => Str::slug($optionLabel, '_'),
                            'sort_order' => $optionIndex + 1,
                        ]);
                    }
                }
            }
        }
    }
}