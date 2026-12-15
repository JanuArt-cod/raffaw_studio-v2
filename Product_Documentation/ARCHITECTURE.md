# Architecture — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Baseline implementasi  
> **Tanggal:** 12 Desember 2026  
> **Acuan:** `PRD.md`, `SCOPE.md`, `DECISIONS.md`, `ERD.md`, `IMPLEMENTATION-DEFAULTS.md`, `UIUX-GUIDELINES.md`

## 1. Tujuan

Dokumen ini menetapkan baseline teknis agar AI Developer dapat mulai bekerja tanpa kembali meminta Owner memilih ulang teknologi yang telah diputuskan.

## 2. Keputusan Teknologi Owner

| Lapisan | Teknologi/ketentuan | Status |
|---|---|---|
| Bahasa backend | PHP | DISEPAKATI |
| Backend framework | Laravel | DISEPAKATI |
| Frontend framework | Vue.js (gunakan Vue 3 sebagai baseline bila tidak ada versi existing yang harus dipertahankan) | DISEPAKATI / baseline versi |
| Dashboard Admin | Progressive Web App (PWA) | DISEPAKATI |
| UI | Empat HTML layout yang sudah tersedia | SUMBER DESAIN TERSEDIA |
| Warna | Hitam, putih, dan grayscale saja | DISEPAKATI |

Detail integrasi Laravel–Vue dan package pendukung tidak boleh menjadi alasan untuk berhenti dan bertanya kepada Owner. Gunakan default pada `IMPLEMENTATION-DEFAULTS.md`; jika repository sudah memiliki integrasi yang berjalan, pertahankan pola existing yang kompatibel.

## 3. Bentuk Arsitektur

Gunakan **Modular Monolith**: satu aplikasi Laravel, satu database utama, satu lapisan business logic, dan modul domain terpisah. Hindari microservices untuk MVP.

Baseline integrasi frontend adalah **Laravel + Inertia.js + Vue 3** kecuali audit repository menunjukkan project sudah memakai pola Laravel–Vue lain yang berjalan baik. Jangan membuat frontend dan backend menjadi dua repository terpisah tanpa kebutuhan nyata.

Public dan Admin dapat mempunyai layout, halaman, dan pola navigasi yang berbeda, tetapi tidak boleh menggandakan validasi, autentikasi, permission, atau aturan bisnis.

## 4. Empat Layout UI

| ID | Layout | Sumber | Output implementasi |
|---|---|---|---|
| LAY-01 | Public Desktop | HTML desain yang disediakan Owner | Vue layout/page khusus desktop |
| LAY-02 | Public Mobile | HTML desain yang disediakan Owner | Vue layout/page khusus mobile |
| LAY-03 | Admin Desktop | HTML desain yang disediakan Owner | Vue layout/page khusus desktop |
| LAY-04 | Admin Mobile (PWA) | HTML desain yang disediakan Owner | Vue layout/page khusus mobile dalam dashboard PWA |

Empat HTML tersebut sudah ada. AI Developer wajib menemukan dan memeriksa file HTML, CSS, JavaScript, font, ikon, gambar, dan aset relatifnya sebelum melakukan implementasi UI.

### 4.1 Aturan konversi HTML ke Vue

1. Pertahankan file sumber HTML dan aset aslinya sebagai referensi; jangan menimpa atau menghapusnya.
2. Audit struktur, ukuran viewport, navigasi, komponen, dan pola interaksi masing-masing HTML.
3. Pindahkan markup dan styling ke struktur komponen/layout Vue yang dapat dipelihara.
4. Jangan menggunakan iframe atau `v-html` sebagai jalan pintas untuk seluruh halaman final.
5. Jangan mengubah desain menjadi template generik atau menyatukan empat layout menjadi satu responsive layout.
6. Komponen boleh digunakan bersama hanya jika memang sama secara visual dan perilaku; layout utama tetap empat komponen/layout terpisah.
7. Pertahankan warna hitam, putih, dan grayscale sebagaimana referensi.
8. Jika HTML Stitch mengandung interaksi demo, identifikasi dan implementasikan ulang sebagai interaksi Vue yang terhubung ke backend ketika fiturnya tersedia.
9. Jangan menganggap konten demo sebagai data bisnis resmi. Gunakan placeholder/seed data yang ditandai dengan jelas.

### 4.2 Struktur komponen yang disarankan

Nama dan lokasi akhir menyesuaikan konvensi repository, tetapi pisahkan empat layout secara eksplisit, misalnya:

```text
resources/js/
├── layouts/
│   ├── public/PublicDesktopLayout.vue
│   ├── public/PublicMobileLayout.vue
│   ├── admin/AdminDesktopLayout.vue
│   └── admin/AdminMobileLayout.vue
├── pages/
│   ├── public/
│   └── admin/
├── components/
└── composables/
```

Jangan menggandakan business logic pada file layout. Layout bertanggung jawab pada presentasi dan navigasi.

## 5. Routing dan Pemilihan Layout

- Gunakan Laravel routing sebagai sumber route server dan proteksi akses.
- Kelompokkan route publik dan route Admin secara jelas; prefix Admin default `/admin` kecuali repository sudah memiliki konvensi yang setara.
- Route Admin wajib melalui autentikasi dan authorization.
- Gunakan satu route/page intent dengan pemilihan layout presentasi sesuai viewport/perangkat; jangan membuat duplikasi endpoint bisnis hanya untuk desktop/mobile.
- Gunakan ukuran breakpoint berdasarkan inspeksi empat HTML. Jika HTML tidak memberi petunjuk, gunakan breakpoint awal yang wajar dan catat di `IMPLEMENTATION-DEFAULTS.md`; jangan menunda coding untuk bertanya.
- Ukuran tablet atau viewport antara boleh menggunakan layout terdekat dengan penyesuaian CSS minor, tetapi tidak boleh menghapus keberadaan empat layout utama.

## 6. PWA Admin

Admin merupakan PWA installable. PWA scope diarahkan ke area Admin agar website publik tidak ikut menjadi aplikasi PWA kecuali kebutuhan teknis mengharuskan konfigurasi yang aman.

Baseline MVP:

- Web App Manifest dengan nama aplikasi, ikon, tema monochrome, start URL Admin, dan display standalone.
- Service Worker untuk installability dan cache aset statis aplikasi.
- Cache-first hanya untuk aset statis versioned; strategi navigasi/API mengikuti kebutuhan autentikasi dan keamanan.
- Jangan cache halaman/data privat, respons autentikasi, data pelanggan, inquiry, quotation, order, atau pembayaran sebagai cache publik.
- Penggunaan data operasional memerlukan koneksi internet.
- Tidak ada offline write queue, sinkronisasi transaksi offline, maupun push notification pada baseline MVP.
- Pastikan login, session, logout, update aplikasi, dan navigasi Admin bekerja saat dibuka dari home screen.

## 7. Modul Domain

| Modul | Tanggung jawab |
|---|---|
| Identity & Access | Login internal, akun, role, permission |
| Customer | Database pelanggan terpusat dan riwayat |
| Service Catalog | Kategori, layanan, harga, status publikasi |
| Dynamic Forms | Pertanyaan dan pilihan per layanan |
| Inquiry | Pengajuan satu layanan, jawaban, nomor referensi, status, riwayat |
| Portfolio | Karya dan media portofolio |
| Digital Products | Katalog, fitur, paket/tautan eksternal |
| Quotation | Penawaran, item, kalkulasi, PDF, status |
| Order | Pesanan dari Inquiry langsung atau Quotation disetujui |
| Workflow | Versi workflow khusus per layanan dan riwayat tahap Order |
| Payment | Pencatatan pembayaran manual dan kalkulasi sisa tagihan |
| Site Content | Profil, kontak, konten publik dasar dan pengaturan situs |
| Audit & Activity | Jejak aktivitas penting |

## 8. Integrasi Eksternal

| Kanal | Baseline MVP |
|---|---|
| WhatsApp | Tautan/komunikasi manual, tanpa integrasi API wajib |
| Email | Pelanggan dapat mengirim file ke email resmi; tidak ada notifikasi inquiry otomatis |
| Google Drive | URL disimpan pada Inquiry jika field diaktifkan untuk layanan tersebut |
| Lynk.id/marketplace | Tautan keluar per produk/paket; tidak ada checkout internal |

## 9. Data dan Integritas

- Simpan snapshot label, tipe, dan pilihan field pada jawaban Inquiry agar perubahan Form Builder tidak mengubah riwayat.
- Simpan snapshot deskripsi, kuantitas, dan harga pada item Quotation.
- Simpan snapshot/version workflow yang melekat pada Order ketika dibuat.
- Order wajib memiliki Inquiry sumber; Quotation menjadi relasi opsional untuk Order yang melalui penawaran.
- Order renewal baru menyimpan referensi ke Order sebelumnya; Order lama tidak diubah.
- Penolakan overpayment harus dilakukan di backend dalam transaksi database.
- Gunakan foreign key, unique constraint, dan transaction sesuai kebutuhan integritas.

## 10. Autentikasi dan Authorization

- Gunakan autentikasi session Laravel untuk pengguna internal sebagai default.
- Tidak ada akun/login pelanggan pada MVP.
- Role dan permission disimpan secara data-driven; Super Admin adalah Owner dan memiliki akses penuh.
- Pemeriksaan permission wajib dilakukan di backend/policy/middleware; menyembunyikan tombol di frontend bukan proteksi.
- Lindungi Super Admin utama dari penghapusan atau penurunan hak akses oleh pengguna lain.

## 11. Database, PDF, dan Media

Gunakan default di `IMPLEMENTATION-DEFAULTS.md` agar coding tidak tertunda. Jika repository memiliki konfigurasi database atau dependency valid, pertahankan selama kompatibel. Jangan membuat migration destructive. ERD masih konseptual; detail yang tidak menghalangi fondasi aplikasi boleh dilengkapi secara bertahap sebelum modul terkait dibuat.

## 12. Nonfunctional Requirements

- Security: validasi server, authorization, CSRF, rate limiting pada form publik, sanitasi output, perlindungan tautan eksternal.
- Accessibility: label form, fokus keyboard, kontras monochrome, ukuran target sentuh memadai.
- Maintainability: modular, konsisten dengan konvensi Laravel/Vue, test untuk aturan bisnis.
- Performance: optimasi gambar/aset dan pemuatan halaman; target metrik dapat dicatat saat deployment.
- SEO: metadata halaman publik dan struktur heading yang benar; ikuti kemampuan rendering yang dipilih.
- PWA safety: jangan menyimpan data privat pada cache publik.

## 13. Aturan Keputusan Teknis

AI Developer tidak boleh berhenti meminta Owner memilih package, cara routing, struktur folder, atau detail teknis minor. Pilih opsi stabil dan kompatibel sesuai `IMPLEMENTATION-DEFAULTS.md`, catat nama package/versi/alasan dalam `PROGRESS.md`, dan lanjutkan.

Owner hanya perlu diminta keputusan bila terdapat risiko destructive, kredensial/secret, deployment production, biaya eksternal, atau konflik yang tidak dapat diselesaikan dari dokumentasi maupun repository.
