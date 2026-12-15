<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ServiceWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        if (Service::query()->count() === 0) {
            $this->call(ServiceCatalogSeeder::class);
        }

        $definitionsByCode = [
            'SYS-01' => [
                [
                    'version' => 1,
                    'version_label' => 'v1.0',
                    'change_summary' => 'Versi awal alur kerja pengembangan web 3 tahap',
                    'is_active' => false,
                    'published_at' => Carbon::create(2025, 1, 10, 9, 0, 0),
                    'stages' => [
                        ['name' => 'Analisis & Perancangan Sistem', 'description' => 'Spesifikasi kebutuhan dan struktur database', 'estimated_days' => 4],
                        ['name' => 'Pengembangan Aplikasi', 'description' => 'Implementasi fitur utama dan integrasi', 'estimated_days' => 12],
                        ['name' => 'Deployment & Serah Terima', 'description' => 'Peluncuran aplikasi dan panduan admin', 'estimated_days' => 2],
                    ],
                ],
                [
                    'version' => 2,
                    'version_label' => 'v2.0',
                    'change_summary' => 'Penambahan tahap Perancangan Wireframe Monokrom',
                    'is_active' => false,
                    'published_at' => Carbon::create(2026, 8, 15, 10, 30, 0),
                    'stages' => [
                        ['name' => 'Analisis Kebutuhan & Arsitektur Sistem', 'description' => 'Persetujuan spesifikasi awal', 'estimated_days' => 3],
                        ['name' => 'Perancangan Wireframe & Antarmuka UI/UX', 'description' => 'Pratinjau desain interaktif', 'estimated_days' => 5],
                        ['name' => 'Pengembangan Fitur Inti & Basis Data', 'description' => 'Integrasi modul dan API', 'estimated_days' => 10],
                        ['name' => 'Deployment Produksi & Serah Terima', 'description' => 'Pengujian akhir & dokumentasi', 'estimated_days' => 3],
                    ],
                ],
                [
                    'version' => 3,
                    'version_label' => 'v2.1',
                    'change_summary' => 'Pemisahan tahap Uji Coba UAT dari tahap Deployment',
                    'is_active' => true,
                    'published_at' => Carbon::create(2026, 12, 1, 14, 0, 0),
                    'stages' => [
                        ['name' => 'Analisis Kebutuhan & Arsitektur Sistem', 'description' => 'Persetujuan spesifikasi awal', 'estimated_days' => 3],
                        ['name' => 'Perancangan Wireframe & Antarmuka UI/UX', 'description' => 'Pratinjau desain interaktif', 'estimated_days' => 5],
                        ['name' => 'Pengembangan Fitur Inti & Basis Data', 'description' => 'Integrasi modul dan API', 'estimated_days' => 10],
                        ['name' => 'Uji Coba UAT & Penyempurnaan', 'description' => 'Pengujian klien & revisi', 'estimated_days' => 4],
                        ['name' => 'Deployment Produksi & Serah Terima', 'description' => 'Peluncuran & dokumentasi', 'estimated_days' => 2],
                    ],
                ],
            ],
            'SYS-02' => [
                [
                    'version' => 1,
                    'version_label' => 'v1.0',
                    'change_summary' => 'Alur kerja implementasi portal akademik & PPDB sekolah',
                    'is_active' => true,
                    'published_at' => Carbon::create(2026, 11, 20, 10, 0, 0),
                    'stages' => [
                        ['name' => 'Pendataan Kurikulum & Struktur Akademik', 'description' => 'Validasi format rapor, kelas, dan alur PPDB', 'estimated_days' => 3],
                        ['name' => 'Konfigurasi Modul & Hak Akses Sekolah', 'description' => 'Penyiapan akun operator, guru, dan panitia', 'estimated_days' => 4],
                        ['name' => 'Migrasi Data Awal & Simulasi PPDB', 'description' => 'Uji coba alur pendaftaran dan penilaian', 'estimated_days' => 3],
                        ['name' => 'Pelatihan Operator & Go-Live', 'description' => 'Pendampingan penggunaan dan aktivasi domain', 'estimated_days' => 2],
                    ],
                ],
            ],
            'DES-01' => [
                [
                    'version' => 1,
                    'version_label' => 'v1.0',
                    'change_summary' => 'Alur kerja perancangan identitas visual & pedoman merek',
                    'is_active' => true,
                    'published_at' => Carbon::create(2026, 11, 15, 9, 30, 0),
                    'stages' => [
                        ['name' => 'Riset Merek & Moodboard Arahan Visual', 'description' => 'Eksplorasi referensi tipografi dan karakter merek', 'estimated_days' => 2],
                        ['name' => 'Eksplorasi Konsep Logo Utama', 'description' => 'Penyusunan 2–3 alternatif konsep identitas', 'estimated_days' => 4],
                        ['name' => 'Revisi & Finalisasi Sistem Visual', 'description' => 'Penyempurnaan logo, palet, dan aplikasi media', 'estimated_days' => 3],
                        ['name' => 'Penyusunan Brand Guidelines & Master File', 'description' => 'Serah terima file vektor dan buku pedoman PDF', 'estimated_days' => 2],
                    ],
                ],
            ],
            'PRT-02' => [
                [
                    'version' => 1,
                    'version_label' => 'v1.0',
                    'change_summary' => 'Alur produksi cetak kemasan & label produk',
                    'is_active' => true,
                    'published_at' => Carbon::create(2026, 11, 10, 11, 0, 0),
                    'stages' => [
                        ['name' => 'Pemeriksaan File Siap Cetak (Pre-Press)', 'description' => 'Pengecekan ukuran bleed, resolusi, dan garis potong', 'estimated_days' => 1],
                        ['name' => 'Cetak Proofing & Konfirmasi Warna', 'description' => 'Persetujuan sampel cetak sebelum produksi massal', 'estimated_days' => 1],
                        ['name' => 'Produksi Cetak & Finishing Laminasi', 'description' => 'Proses cetak, laminasi, dan die-cut kemasan', 'estimated_days' => 3],
                        ['name' => 'Quality Control & Pengemasan Kirim', 'description' => 'Penyortiran hasil cetak dan serah terima kurir', 'estimated_days' => 1],
                    ],
                ],
            ],
            'PRT-04' => [
                [
                    'version' => 1,
                    'version_label' => 'v1.0',
                    'change_summary' => 'Alur produksi cetak kalender meja tahunan',
                    'is_active' => true,
                    'published_at' => Carbon::create(2026, 11, 5, 13, 0, 0),
                    'stages' => [
                        ['name' => 'Verifikasi Layout & Tanggal Libur Nasional', 'description' => 'Pengecekan final file desain kalender', 'estimated_days' => 1],
                        ['name' => 'Cetak Lembar Isi & Dudukan Hardboard', 'description' => 'Produksi cetak dan pelapisan dudukan meja', 'estimated_days' => 3],
                        ['name' => 'Jilid Spiral & Pengemasan', 'description' => 'Pemasangan ring spiral dan pemeriksaan akhir', 'estimated_days' => 2],
                    ],
                ],
            ],
        ];

        foreach ($definitionsByCode as $serviceCode => $versions) {
            $service = Service::where('code', $serviceCode)->first();
            if (! $service || $service->workflows()->count() > 0) {
                continue;
            }

            foreach ($versions as $versionData) {
                $workflow = WorkflowDefinition::create([
                    'service_id' => $service->id,
                    'name' => $service->name,
                    'version' => $versionData['version'],
                    'version_label' => $versionData['version_label'],
                    'change_summary' => $versionData['change_summary'],
                    'is_active' => $versionData['is_active'],
                    'published_at' => $versionData['published_at'],
                ]);

                $totalStages = count($versionData['stages']);
                foreach ($versionData['stages'] as $index => $stageData) {
                    WorkflowStage::create([
                        'workflow_id' => $workflow->id,
                        'name' => $stageData['name'],
                        'description' => $stageData['description'] ?? null,
                        'estimated_days' => $stageData['estimated_days'] ?? null,
                        'sort_order' => $index + 1,
                        'is_start' => $index === 0,
                        'is_final' => $index === ($totalStages - 1),
                    ]);
                }
            }
        }
    }
}