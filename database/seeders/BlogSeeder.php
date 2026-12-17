<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\BlogPostPromotion;
use App\Models\DigitalProduct;
use App\Models\Permission;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $blogPermissions = [
            'view' => 'Melihat daftar dan detail artikel blog',
            'create' => 'Membuat artikel blog baru',
            'update' => 'Mengubah artikel blog dan slot iklan produk',
            'delete' => 'Menghapus artikel blog',
        ];

        foreach ($blogPermissions as $action => $description) {
            Permission::firstOrCreate(
                ['module' => 'blog', 'action' => $action],
                ['name' => $description]
            );
        }

        if (DigitalProduct::query()->count() === 0) {
            $this->call(PublicShowcaseSeeder::class);
        }

        if (Service::query()->count() === 0) {
            $this->call(ServiceCatalogSeeder::class);
        }

        if (BlogPost::query()->count() > 0) {
            return;
        }

        $owner = User::query()->where('is_super_admin', true)->first();

        $checklistProduct = DigitalProduct::query()->where('code', 'DIG-003')->first()
            ?? DigitalProduct::query()->published()->first();
        $brandKitProduct = DigitalProduct::query()->where('code', 'DIG-002')->first()
            ?? DigitalProduct::query()->published()->first();
        $proposalProduct = DigitalProduct::query()->where('code', 'DIG-001')->first()
            ?? DigitalProduct::query()->published()->first();

        $packagingService = Service::query()->where('code', 'PRT-02')->first()
            ?? Service::query()->where('is_active', true)->first();
        $brandingService = Service::query()->where('code', 'DES-01')->first()
            ?? Service::query()->where('is_active', true)->first();
        $webService = Service::query()->where('code', 'SYS-01')->first()
            ?? Service::query()->where('is_active', true)->first();

        $articles = [
            [
                'title' => '7 Kesalahan File Pra-Cetak Kemasan UMKM yang Bikin Biaya Produksi Membengkak',
                'slug' => 'kesalahan-file-pra-cetak-kemasan-umkm',
                'category' => 'Percetakan & Kemasan',
                'excerpt' => 'Pelajari cara menyiapkan garis bleed, profil warna CMYK, dan resolusi cetak agar kemasan produk UMKM Anda dicetak tajam tanpa biaya revisi ulang.',
                'meta_title' => '7 Kesalahan File Pra-Cetak Kemasan UMKM & Cara Mencegahnya',
                'meta_description' => 'Panduan teknis menyiapkan file desain kemasan siap cetak (CMYK, bleed, die-line, dan pemilihan kertas) untuk pelaku UMKM agar hemat biaya produksi.',
                'focus_keywords' => 'file pra cetak kemasan, cetak kemasan umkm, ukuran bleed kemasan, desain label produk',
                'is_featured' => true,
                'is_published' => true,
                'views_count' => 184,
                'published_at' => Carbon::now()->subDays(5),
                'content' => <<<'MD'
Banyak pelaku UMKM sudah berinvestasi pada desain kemasan yang menarik di layar ponsel, namun kecewa saat hasil cetakan keluar dengan warna kusam atau teks terpotong di bagian tepi lipatan. Masalah ini hampir selalu bersumber dari persiapan file pra-cetak (pre-press) yang terlewat sebelum naik mesin cetak.

## 1. Mengirim File Desain dalam Mode Warna RGB
Layar monitor dan ponsel memancarkan cahaya berbasis RGB, sedangkan mesin cetak offset maupun digital menggunakan tinta CMYK. Jika file dikirim dalam format RGB, sistem RIP mesin cetak akan mengonversinya secara otomatis dan sering menurunkan kecerahan warna kemasan secara drastis.

## 2. Tidak Menyertakan Area Bleed Minimal 3 mm
Pisau pemotong (die-cut) memiliki toleransi pergeseran mekanis sekitar 1 hingga 2 milimeter. Tanpa area bleed tambahan di luar garis potong utama, pinggiran kemasan berisiko menyisakan garis putih tipis yang mengurangi kesan profesional produk Anda.

## 3. Resolusi Gambar di Bawah 300 DPI
Foto produk atau ilustrasi yang diambil dari tangkapan layar media sosial umumnya hanya memiliki kepadatan 72 DPI. Saat dicetak pada stiker label atau kotak kemasan, detail gambar akan terlihat pecah dan bergerigi.

## 4. Teks Terlalu Dekat dengan Garis Lipatan (Creasing)
Pastikan seluruh informasi komposisi, nomor izin edar, dan tanggal kedaluwarsa berada minimal 4 mm di dalam garis aman (safe margin) agar tidak tertekuk tepat di lipatan karton.

## 5. Mengabaikan Pemilihan Jenis Kertas dan Laminasi
Kertas art carton tanpa laminasi mudah menyerap kelembapan saat produk disimpan di lemari pendingin. Menyesuaikan lapisan doff atau glossy sejak awal membantu menjaga daya tahan kemasan selama distribusi.
MD,
                'promotions' => [
                    [
                        'promotable_type' => BlogPostPromotion::TYPE_DIGITAL_PRODUCT,
                        'digital_product_id' => $checklistProduct?->id,
                        'service_id' => null,
                        'placement' => BlogPostPromotion::PLACEMENT_IN_ARTICLE,
                        'headline_override' => 'Cek Kesiapan File Cetak Anda Sebelum Masuk Mesin Produksi',
                        'cta_label_override' => 'Unduh Checklist Pra-Cetak',
                        'sort_order' => 1,
                    ],
                    [
                        'promotable_type' => BlogPostPromotion::TYPE_SERVICE,
                        'digital_product_id' => null,
                        'service_id' => $packagingService?->id,
                        'placement' => BlogPostPromotion::PLACEMENT_BOTTOM_CARD,
                        'headline_override' => 'Butuh Bantuan Desain & Produksi Cetak Kemasan Sekaligus?',
                        'cta_label_override' => 'Konsultasi Cetak Kemasan',
                        'sort_order' => 2,
                    ],
                ],
            ],
            [
                'title' => 'Mengapa Identitas Visual Minimalis Lebih Mudah Diingat Pelanggan di Era Digital',
                'slug' => 'identitas-visual-minimalis-untuk-bisnis',
                'category' => 'Desain Grafis & Branding',
                'excerpt' => 'Identitas merek yang bersih dengan tipografi tegas membantu bisnis tampil kredibel di layar ponsel maupun media cetak tanpa kehilangan karakter.',
                'meta_title' => 'Identitas Visual Minimalis: Strategi Branding Bisnis Modern',
                'meta_description' => 'Temukan alasan mengapa sistem logo geometris, tipografi terukur, dan pedoman merek konsisten meningkatkan kepercayaan calon pelanggan.',
                'focus_keywords' => 'identitas visual minimalis, jasa desain logo umkm, brand guidelines bisnis',
                'is_featured' => false,
                'is_published' => true,
                'views_count' => 142,
                'published_at' => Carbon::now()->subDays(3),
                'content' => <<<'MD'
Calon pelanggan rata-rata hanya membutuhkan waktu kurang dari tiga detik untuk menilai kredibilitas sebuah bisnis dari tampilan visualnya. Ketika logo terlalu rumit dengan banyak ornamen kecil, bentuknya akan kehilangan ketajaman saat diperkecil menjadi foto profil WhatsApp Business atau dicetak pada stempel kemasan.

## Kekuatan Kontras dan Struktur Grid
Pendekatan editorial minimalis memusatkan perhatian pada proporsi bentuk, keterbacaan tipografi, dan ruang kosong yang terukur. Hasilnya, nama merek tetap terbaca jelas dari jarak jauh maupun pada ukuran ikon 32 piksel.

## Konsistensi Lintas Media Cetak dan Digital
Sebuah merek tidak hanya hidup di media sosial, tetapi juga pada kartu nama, kop surat penawaran, seragam tim, dan kemasan pengiriman. Memiliki dokumen pedoman merek (brand guidelines) memastikan setiap desainer atau vendor percetakan menjaga standar visual yang sama.

## Langkah Praktis Merapikan Identitas Bisnis
- Evaluasi keterbacaan logo utama Anda dalam versi satu warna (hitam di atas putih).
- Tetapkan maksimal dua keluarga huruf utama untuk judul dan isi dokumen bisnis.
- Dokumentasikan ukuran minimum logo dan aturan jarak aman di sekelilingnya.
MD,
                'promotions' => [
                    [
                        'promotable_type' => BlogPostPromotion::TYPE_DIGITAL_PRODUCT,
                        'digital_product_id' => $brandKitProduct?->id,
                        'service_id' => null,
                        'placement' => BlogPostPromotion::PLACEMENT_IN_ARTICLE,
                        'headline_override' => 'Bangun Sistem Visual Bisnis Lebih Cepat dengan Kit Identitas Merek',
                        'cta_label_override' => 'Lihat Kit Identitas Merek',
                        'sort_order' => 1,
                    ],
                    [
                        'promotable_type' => BlogPostPromotion::TYPE_SERVICE,
                        'digital_product_id' => null,
                        'service_id' => $brandingService?->id,
                        'placement' => BlogPostPromotion::PLACEMENT_BOTTOM_CARD,
                        'headline_override' => 'Ingin Identitas Merek Dirancang Khusus Sesuai Karakter Usaha Anda?',
                        'cta_label_override' => 'Ajukan Desain Identitas Merek',
                        'sort_order' => 2,
                    ],
                ],
            ],
            [
                'title' => 'Kapan Bisnis dan Sekolah Perlu Beralih dari Spreadsheet Manual ke Sistem Web Terpadu',
                'slug' => 'kapan-bisnis-perlu-sistem-web-terpadu',
                'category' => 'Sistem & Website',
                'excerpt' => 'Tanda-tanda operasional Anda mulai kewalahan mengelola data di banyak file terpisah, serta langkah merencanakan sistem web yang efisien.',
                'meta_title' => 'Tanda Bisnis & Sekolah Perlu Beralih ke Sistem Web Terpadu',
                'meta_description' => 'Pelajari kapan spreadsheet manual mulai menghambat operasional dan bagaimana sistem informasi web terpadu merapikan alur kerja tim.',
                'focus_keywords' => 'jasa pembuatan sistem web, sistem informasi sekolah, digitalisasi operasional umkm',
                'is_featured' => false,
                'is_published' => true,
                'views_count' => 96,
                'published_at' => Carbon::now()->subDay(),
                'content' => <<<'MD'
Pada tahap awal merintis usaha atau mengelola administrasi lembaga, spreadsheet adalah alat yang sangat membantu. Namun seiring bertambahnya anggota tim, cabang, dan volume transaksi harian, file yang dikirim bolak-balik lewat pesan singkat sering menimbulkan versi data ganda.

## 1. Waktu Habis untuk Mencocokkan Laporan Harian
Jika admin Anda membutuhkan waktu berjam-jam setiap akhir pekan hanya untuk menggabungkan catatan pesanan, stok, dan status pembayaran dari beberapa file terpisah, itu sinyal kuat bahwa alur kerja membutuhkan pusat data tunggal.

## 2. Sulit Membatasi Hak Akses Data Sensitif
Pada dokumen manual, seluruh anggota tim sering melihat data yang sama tanpa pembatasan peran. Sistem berbasis web memungkinkan pengaturan hak akses terperinci antara operator lapangan, keuangan, dan pimpinan.

## 3. Menyusun Spesifikasi Sebelum Mengembangkan Aplikasi
Agar pengembangan sistem berjalan tepat sasaran, mulailah dengan memetakan alur kerja utama dari awal hingga akhir, daftar peran pengguna, serta format dokumen keluaran yang dibutuhkan setiap hari.
MD,
                'promotions' => [
                    [
                        'promotable_type' => BlogPostPromotion::TYPE_DIGITAL_PRODUCT,
                        'digital_product_id' => $proposalProduct?->id,
                        'service_id' => null,
                        'placement' => BlogPostPromotion::PLACEMENT_IN_ARTICLE,
                        'headline_override' => 'Susun Dokumen Kebutuhan & Penawaran Proyek Lebih Rapi',
                        'cta_label_override' => 'Dapatkan Template Proposal',
                        'sort_order' => 1,
                    ],
                    [
                        'promotable_type' => BlogPostPromotion::TYPE_SERVICE,
                        'digital_product_id' => null,
                        'service_id' => $webService?->id,
                        'placement' => BlogPostPromotion::PLACEMENT_BOTTOM_CARD,
                        'headline_override' => 'Diskusikan Kebutuhan Website & Sistem Informasi Organisasi Anda',
                        'cta_label_override' => 'Konsultasi Pengembangan Sistem',
                        'sort_order' => 2,
                    ],
                ],
            ],
        ];

        foreach ($articles as $articleData) {
            $promotions = $articleData['promotions'];
            unset($articleData['promotions']);

            $articleData['author_id'] = $owner?->id;
            $articleData['reading_time_minutes'] = BlogPost::estimateReadingTime($articleData['content']);

            $post = BlogPost::create($articleData);

            foreach ($promotions as $promo) {
                if (
                    $promo['promotable_type'] === BlogPostPromotion::TYPE_DIGITAL_PRODUCT &&
                    empty($promo['digital_product_id'])
                ) {
                    continue;
                }

                if (
                    $promo['promotable_type'] === BlogPostPromotion::TYPE_SERVICE &&
                    empty($promo['service_id'])
                ) {
                    continue;
                }

                BlogPostPromotion::create([
                    'blog_post_id' => $post->id,
                    ...$promo,
                ]);
            }
        }
    }
}