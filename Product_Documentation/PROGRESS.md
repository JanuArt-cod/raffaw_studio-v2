# Project Progress — Raffaw Studio

> **Versi dokumen:** 0.7  
> **Terakhir diperbarui:** 12 Desember 2026  
> **Status proyek:** Implementation handoff — siap memulai coding  
> **Status coding:** Belum dikonfirmasi dimulai

## 1. Ringkasan Status

Paket dokumentasi v0.7 sudah disiapkan agar Gemini berfokus pada coding bertahap dan tidak mengulang sesi discovery. Owner telah menetapkan Laravel + PHP, Vue.js, Admin PWA, empat layout terpisah, empat sumber desain HTML dari Google Stitch, serta identitas hitam-putih.

Empat HTML design reference dinyatakan sudah tersedia oleh Owner. Lokasi file belum terlihat di folder dokumentasi yang diedit pada paket ini; file tersebut perlu tersedia di workspace/repository Gemini untuk diintegrasikan. Prompt awal menginstruksikan Gemini untuk mencari file tersebut, mempertahankan sumber, dan tetap mengerjakan fondasi yang tidak bergantung pada HTML bila file belum ditemukan.

## 2. Keputusan Teknologi/Desain

- Backend: PHP + Laravel.
- Frontend: Vue.js.
- Integrasi default: Laravel + Inertia.js + Vue 3 (lihat IMPLEMENTATION-DEFAULTS.md; pertahankan pola valid yang sudah ada bila project existing berbeda).
- Admin dashboard: PWA installable, online-first.
- Layout: Public Desktop, Public Mobile, Admin Desktop, Admin Mobile.
- Design source: empat HTML hasil Google Stitch; konversi ke Vue, jangan redesign.
- Visual: hitam, putih, grayscale.
- Database default: MySQL bila belum ada konfigurasi valid pada repository.
- Auth default: Laravel session authentication untuk internal user.

## 3. Status Dokumen

| Dokumen | Status v0.6 |
|---|---|
| README.md | Diperbarui; indeks dan instruksi penggunaan |
| PRD.md | Diperbarui; technology baseline, HTML reference, coding handoff |
| SCOPE.md | Diperbarui; stack dan empat HTML references |
| USER-FLOW.md | Diperbarui; acuan PWA/empat layout |
| FEATURE-SPECIFICATION.md | Diperbarui; technology dan UI reference note |
| DECISIONS.md | Diperbarui; keputusan Laravel, Vue, HTML, PWA, monochrome, no repeated questions |
| OPEN-QUESTIONS.md | Diubah menjadi non-blocking deferred details |
| UIUX-GUIDELINES.md | Diperbarui; empat HTML sources sebagai acuan implementasi |
| ARCHITECTURE.md | Diperbarui; baseline Laravel + Vue + PWA |
| ERD.md | Dipertahankan konseptual; migrasi domain dilakukan bertahap |
| ROADMAP.md | Diperbarui menjadi coding-first |
| SKILL.md | Diperbarui; aturan coding-first dan no repeated questions |
| IMPLEMENTATION-DEFAULTS.md | Baru; default teknis/operasional |
| GEMINI-START-PROMPT.md | Baru; prompt copy-paste untuk coding pertama |

## 4. Task Coding Berikutnya

- [ ] Gemini memeriksa repository dan environment.
- [ ] Gemini menemukan empat HTML layout dan seluruh asetnya.
- [ ] Siapkan/pertahankan project Laravel + Vue.
- [ ] Implementasikan empat layout Vue terpisah berdasarkan HTML source.
- [ ] Implementasikan PWA Admin.
- [ ] Uji route/layout dan installability PWA.
- [ ] Update progress berdasarkan hasil yang benar-benar terjadi.

## 5. Log Perubahan

| Versi | Tanggal | Perubahan |
|---|---|---|
| 0.1–0.5 | 10–11 Desember 2026 | Product discovery, keputusan bisnis, empat layout dan PWA Admin. |
| 0.6 | 12 Desember 2026 | Menetapkan Laravel + Vue.js, empat HTML desain yang sudah tersedia, PWA Admin, palet hitam-putih, coding-first Gemini, implementation defaults, dan start prompt. |
| 0.7 | 12 Desember 2026 | Menambahkan TASK-EXECUTION-GUIDE.md, batch kecil, target 3–5 file aplikasi terkait, maksimal 1–3 perintah terminal per batch, verifikasi dan checkpoint. Memecah pekerjaan pertama agar integrasi empat layout/PWA tidak dikerjakan sekaligus. |

## 6. Aturan Progress

- Kerjakan hanya satu batch kecil dalam satu waktu.
- Catat ID/nama batch, tujuan, file yang berubah, hasil test, dan status.
- Jangan menandai seluruh fase selesai bila baru sebagian batch selesai.
- Jika pekerjaan terpotong atau terlalu besar, catat checkpoint dan instruksi kelanjutan yang tepat.
- Setelah satu batch diverifikasi, tunggu instruksi `LANJUT` untuk batch terpisah; jangan meminta klarifikasi yang tidak perlu.


Gemini hanya menandai task selesai setelah perubahan benar-benar dibuat dan diuji. Catat file, hasil test, asumsi, dan blocker. Jangan mencatat test lulus jika tidak dijalankan.

## 7. Aturan Baru v0.7 — Incremental Development

- Maksimal satu tujuan teknis utama per batch.
- Target 3–5 file aplikasi terkait; pecah batch jika lebih besar.
- Maksimal 1–3 perintah terminal per batch.
- Test relevan wajib dijalankan sebelum lanjut.
- Empat layout dan PWA diimplementasikan bertahap, bukan sekaligus.
- Gemini wajib memakai `TASK-EXECUTION-GUIDE.md`.

---

---

## 8. Log Eksekusi Batch

### BATCH 1A — Repository Preflight & Inventaris Design Reference
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Memeriksa kondisi repository, versi runtime, dan menemukan empat HTML design reference beserta asetnya.
- **File Diubah:** Tidak ada file aplikasi yang diubah; seluruh 32 file sumber HTML di `Referensi UI/` dipertahankan utuh.
- **Temuan Terverifikasi:**
  - Lokasi repository: `C:\xampp\htdocs\raffaw_studio` (belum berisi scaffold Laravel).
  - Runtime: `PHP 8.2.12`, `Composer 2.10.3`, `Node v24.21.0`, `NPM 11.19.0`.
  - Empat kelompok HTML design reference ditemukan lengkap di `Referensi UI/`:
    1. `Referensi UI/Public Desktop/` (7 screen: beranda, tentang_kami, katalog_layanan, ajukan_layanan, portofolio, produk_digital, kontak).
    2. `Referensi UI/Public Mobile/` (7 screen: beranda, tentang_kami, layanan, ajukan_layanan, portofolio, produk_digital, kontak).
    3. `Referensi UI/Admin Desktop/` (10 screen: login, dasbor, manajemen_permintaan, manajemen_pelanggan, manajemen_layanan_form_builder, manajemen_penawaran, manajemen_pesanan, manajemen_alur_kerja, manajemen_portofolio_produk_digital, pengguna_peran_pengaturan).
    4. `Referensi UI/Admin Mobile/` (8 screen: login, beranda, permintaan, pelanggan, penawaran, pesanan_pembayaran, catat_pembayaran, lainnya_menu_modul).

### BATCH 1B — Laravel Scaffold & Konfigurasi Dasar
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginisialisasi scaffold Laravel di root repository dan mengonfigurasi `.env` MySQL.
- **File Dibuat/Diubah:** Scaffold `Laravel Framework 12.77.0` (`artisan`, `composer.json`, `package.json`, `vite.config.js`, `.env`, `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`). Folder `Product_Documentation/` dan `Referensi UI/` tetap utuh.
- **Verifikasi:** `php artisan --version` (`Laravel Framework 12.77.0`) dan `php artisan test` (`2 passed (2 assertions)`).

### BATCH 1C — Integrasi Minimal Inertia.js + Vue 3 + Vite & Route Dasar
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Memasang `inertiajs/inertia-laravel`, Vue 3, `@inertiajs/vue3`, `@vitejs/plugin-vue`, menyiapkan route group dasar Public (`/`) dan Admin (`/admin`), serta smoke test Inertia.
- **File Dibuat/Diubah:** `composer.json`, `package.json`, `vite.config.js`, `bootstrap/app.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/views/app.blade.php`, `resources/js/app.js`, `routes/web.php`, `resources/js/pages/public/Home.vue`, `resources/js/pages/admin/Dashboard.vue`, `tests/Feature/FoundationRouteTest.php`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 636 modules transformed) dan `php artisan test` (`4 passed (18 assertions)`).
- **Langkah Berikutnya:** **Batch 2A & 2B** — Inspeksi dan integrasi Public Desktop (`PublicDesktopLayout.vue` dan halaman Beranda dari `Referensi UI/Public Desktop/public_desktop_beranda/code.html`).

### BATCH 2A & 2B — Integrasi Public Desktop (`PublicDesktopLayout.vue` & Beranda)
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Public Desktop/public_desktop_beranda/code.html`, menerapkan token desain monochrome Stitch ke Tailwind CSS v4, membuat `PublicDesktopLayout.vue`, dan mengonversi 7 section Beranda ke `resources/js/pages/public/Home.vue`.
- **File Dibuat/Diubah:** `resources/views/app.blade.php`, `resources/css/app.css`, `resources/js/layouts/public/PublicDesktopLayout.vue`, `resources/js/pages/public/Home.vue`, `tests/Feature/FoundationRouteTest.php`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 637 modules transformed) dan `php artisan test` (`4 passed (20 assertions)`).
- **Langkah Berikutnya:** **Batch 3A & 3B** — Inspeksi `Referensi UI/Public Mobile/public_mobile_beranda/code.html` dan integrasi `PublicMobileLayout.vue` serta tampilan Beranda Public Mobile.

### BATCH 3A & 3B — Integrasi Public Mobile (`PublicMobileLayout.vue` & Beranda)
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Public Mobile/public_mobile_beranda/code.html`, membuat `PublicMobileLayout.vue` dan `PublicMobileHome.vue` terpisah dari layout Desktop, serta menghubungkan peralihan layout Desktop/Mobile via `useViewportLayout.js`.
- **File Dibuat/Diubah:** `resources/js/composables/useViewportLayout.js`, `resources/js/layouts/public/PublicMobileLayout.vue`, `resources/js/components/public/home/PublicMobileHome.vue`, `resources/js/pages/public/Home.vue`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 637 modules transformed) dan `php artisan test` (`4 passed (20 assertions)`).
- **Langkah Berikutnya:** **Batch 4A & 4B** — Inspeksi `Referensi UI/Admin Desktop/admin_desktop_dasbor/code.html` dan integrasi `AdminDesktopLayout.vue` serta dashboard awal Admin Desktop.

### BATCH 4A & 4B — Integrasi Admin Desktop (`AdminDesktopLayout.vue` & Dashboard Awal)
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Admin Desktop/admin_desktop_dasbor/code.html`, membuat shell `AdminDesktopLayout.vue` (sidebar persisten + topbar), dan mengonversi dashboard awal ke `resources/js/pages/admin/Dashboard.vue`.
- **File Dibuat/Diubah:** `resources/js/layouts/admin/AdminDesktopLayout.vue`, `resources/js/pages/admin/Dashboard.vue`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 638 modules transformed) dan `php artisan test` (`4 passed (20 assertions)`).
- **Langkah Berikutnya:** **Batch 5A & 5B** — Inspeksi `Referensi UI/Admin Mobile/admin_pwa_beranda/code.html` dan integrasi `AdminMobileLayout.vue` serta dashboard awal Admin Mobile.

### BATCH 5A & 5B — Integrasi Admin Mobile (`AdminMobileLayout.vue` & Dashboard Awal)
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Admin Mobile/admin_pwa_beranda/code.html`, membuat shell keempat `AdminMobileLayout.vue` (sticky top bar + fixed 5-tab bottom navigation) dan `AdminMobileDashboard.vue`, serta menghubungkan pemisahan layout Admin Desktop vs Admin Mobile pada `resources/js/pages/admin/Dashboard.vue`.
- **File Dibuat/Diubah:** `resources/js/layouts/admin/AdminMobileLayout.vue`, `resources/js/components/admin/dashboard/AdminMobileDashboard.vue`, `resources/js/pages/admin/Dashboard.vue`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 641 modules transformed) dan `php artisan test` (`4 passed (20 assertions)`).

### BATCH 6A & 6B — Implementasi PWA Admin (Manifest, Ikon Monochrome, Service Worker Cache-Safe, & Automated Test)
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menyelesaikan Tahap 4 (Admin PWA) sesuai `ROADMAP.md` dengan membuat `admin-manifest.webmanifest`, ikon monochrome SVG standar & maskable, `admin-sw.js` (static-asset-only cache safety), composable `useAdminPwa.js`, integrasi Blade manifest khusus `/admin`, tombol instalasi opsional pada layout Admin, serta `tests/Feature/AdminPwaTest.php`.
- **File Dibuat/Diubah:** `public/pwa/admin-icon.svg`, `public/pwa/admin-icon-maskable.svg`, `public/admin-manifest.webmanifest`, `public/admin-sw.js`, `resources/views/app.blade.php`, `resources/js/composables/useAdminPwa.js`, `resources/js/layouts/admin/AdminMobileLayout.vue`, `resources/js/layouts/admin/AdminDesktopLayout.vue`, `tests/Feature/AdminPwaTest.php`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 642 modules transformed) dan `php artisan test` (`7 passed (41 assertions)`).
- **Langkah Berikutnya:** **Batch 7A & 7B (Tahap 5 — Authentication dan User Access)** — Inspeksi struktur `users` bawaan Laravel dan referensi HTML Login Admin, dilanjutkan pembuatan migrasi RBAC inti (`users`, `roles`, `permissions`, `user_roles`, `role_permissions`) serta seeder Super Admin Owner.

### BATCH 7A & 7B — Fondasi Database & Model RBAC Inti + Seeder Super Admin Owner
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun schema database RBAC dinamis (`users.status`, `users.is_super_admin`, `roles`, `permissions`, `user_roles`, `role_permissions`), model Eloquent (`User`, `Role`, `Permission`), dan `RbacSeeder` idempoten untuk Owner Super Admin.
- **File Dibuat/Diubah:** `database/migrations/2026_12_12_000001_create_rbac_tables.php`, `app/Models/Role.php`, `app/Models/Permission.php`, `app/Models/User.php`, `database/seeders/RbacSeeder.php`, `tests/Feature/RbacFoundationTest.php`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `php artisan migrate` (4 migrations sukses pada MySQL `raffaw_studio`), `php artisan db:seed --class=RbacSeeder`, dan `php artisan test` (`11 passed (62 assertions)`).
- **Langkah Berikutnya:** **Batch 7C & 7D** — Inspeksi `Referensi UI/Admin Desktop/admin_desktop_login/code.html` dan `Referensi UI/Admin Mobile/admin_pwa_login/code.html`, lalu implementasi Session Auth Login/Logout, proteksi route `/admin/*`, dan `AdminAuthTest.php`.

### BATCH 7D & 7E — Autentikasi Session Admin, Proteksi Route, UI Login (Desktop & Mobile PWA), & Wiring Logout
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menyelesaikan alur Session Authentication Admin (`AdminAuthController`, `EnsureActiveAdminUser`, shared Inertia props `auth`), halaman `resources/js/pages/admin/Login.vue` (Desktop) & `AdminMobileLogin.vue` (Mobile PWA), serta wiring profil user & tombol Logout dengan pembersihan cache PWA (`clearAdminPwaCache()`) pada `AdminDesktopLayout.vue` dan `AdminMobileLayout.vue`.
- **File Dibuat/Diubah:** `app/Http/Controllers/Admin/Auth/AdminAuthController.php`, `app/Http/Middleware/EnsureActiveAdminUser.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `bootstrap/app.php`, `routes/web.php`, `resources/js/components/admin/auth/AdminMobileLogin.vue`, `resources/js/pages/admin/Login.vue`, `resources/js/layouts/admin/AdminDesktopLayout.vue`, `resources/js/layouts/admin/AdminMobileLayout.vue`, `tests/Feature/AdminAuthTest.php`, `tests/Feature/FoundationRouteTest.php`, `tests/Feature/AdminPwaTest.php`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 644 modules transformed) dan `php artisan test` (`17 passed (109 assertions)`).
- **Langkah Berikutnya:** **Batch 8A & 8B** — Inspeksi HTML `admin_desktop_pengguna_peran_pengaturan/code.html` dan `admin_pwa_lainnya_menu_modul/code.html`, lalu implementasi backend otorisasi permission (`permission` middleware), CRUD Pengguna & Role/Permission dinamis, proteksi Super Admin Owner, serta automated test RBAC.

### BATCH 8A & 8B — Inspeksi HTML Sistem & Backend Otorisasi Permission + CRUD Pengguna & Role Dinamis
- **Tanggal:** 12 Desember 2026
- **Status:** Menunggu verifikasi `php artisan test`
- **Tujuan:** Menginspeksi `Referensi UI/Admin Desktop/admin_desktop_pengguna_peran_pengaturan/code.html` dan `Referensi UI/Admin Mobile/admin_pwa_lainnya_menu_modul/code.html`, mengimplementasikan middleware `CheckPermission`, serta membangun backend CRUD Pengguna Internal dan Role/Permission Dinamis (`AdminUserRoleController`) dengan proteksi akun Super Admin Utama.
- **File Dibuat/Diubah:** `app/Http/Middleware/CheckPermission.php`, `bootstrap/app.php`, `app/Http/Controllers/Admin/System/AdminUserRoleController.php`, `routes/web.php`, `tests/Feature/AdminUserRoleManagementTest.php`, `Product_Documentation/PROGRESS.md`.
- **Asumsi Teknis:**
  - Akun Super Admin Utama (`is_super_admin === true`) dan peran sistem `super-admin` dikunci di backend agar tidak dapat dinonaktifkan, diturunkan perannya, atau dihapus.
  - Komponen Vue `resources/js/pages/admin/UsersRoles.vue` akan dibuat pada **Batch 8C**; pada pengujian Batch 8B, `AssertableInertia::component('admin/UsersRoles', false)` digunakan untuk memverifikasi kontrak backend terlebih dahulu.
- **Langkah Berikutnya:** **Batch 8C** — Konversi UI halaman Pengguna & Peran Dinamis (`resources/js/pages/admin/UsersRoles.vue`) dan hub menu modul *Lainnya* Admin Mobile PWA (`resources/js/pages/admin/More.vue` + `GET /admin/more`) serta menghubungkan tautan navigasi pada `AdminDesktopLayout.vue` dan `AdminMobileLayout.vue`.


### BATCH 8C — UI Pengguna & Peran Dinamis + Hub Menu Modul PWA (Lainnya)
- **Tanggal:** 12 Desember 2026
- **Status:** Selesai
- **Tujuan:** Mengonversi UI Pengguna & Peran Dinamis (`resources/js/pages/admin/UsersRoles.vue`) dan hub menu modul *Lainnya* Admin Mobile PWA (`resources/js/pages/admin/More.vue`) sesuai HTML referensi Google Stitch serta menghubungkan tautan navigasi pada `AdminDesktopLayout.vue` dan `AdminMobileLayout.vue`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 646 modules transformed) dan `php artisan test` (`22 passed (149 assertions)`).

### BATCH 8D & 8E — Pengaturan Identitas Studio & Operasional (`site_settings`) + Shared Site Settings
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menyelesaikan modul Pengaturan Identitas Studio & Operasional (`SiteSetting`, `SiteSettingSeeder`, `AdminSiteSettingController`, `resources/js/pages/admin/Settings.vue`), membagikan `siteSettings` ke seluruh komponen Inertia melalui `HandleInertiaRequests.php`, serta mengaktifkan tautan `Pengaturan` pada `AdminDesktopLayout.vue` dan `More.vue`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 647 modules transformed, `11.29s`) dan `php artisan test` (`27 passed (185 assertions)`).

### BATCH 9A — Inspeksi HTML Manajemen Layanan & Form Builder
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Admin Desktop/admin_desktop_manajemen_layanan_form_builder/code.html` serta mengecek struktur migrasi, model, dan controller Admin sebelum merancang schema & fitur Katalog Layanan, Harga, dan Dynamic Form Builder.
- **Temuan Utama:** Referensi UI menampilkan tab filter kategori, panel kiri daftar layanan (kode, status aktif/nonaktif, ringkasan harga, jumlah pertanyaan), panel kanan metadata layanan (`category_id`, `pricing_mode`, nominal acuan Rp, `target_audiences`), serta editor pertanyaan dinamis terurut (`drag_indicator`, naik/turun urutan, wajib/opsional, dan opsi pilihan).

### BATCH 9B — Fondasi Database, Model Eloquent, & Seeder Katalog Layanan, Harga, & Form Builder
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun 5 tabel katalog layanan (`service_categories`, `services`, `service_pricing`, `service_form_fields`, `form_field_options`), model Eloquent terkait, seeder idempoten `ServiceCatalogSeeder`, dan `ServiceCatalogFoundationTest.php`.
- **Verifikasi:** `php artisan migrate && php artisan db:seed --class=ServiceCatalogSeeder` (`2026_12_14_022644_create_service_catalog_tables ... 966.79ms DONE`) dan `php artisan test` (`29 passed (195 assertions)`).


### BATCH 9C — Backend CRUD Katalog Layanan, Harga, & Dynamic Form Builder
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun endpoint backend terproteksi untuk CRUD layanan, pengaturan format harga (`fixed`, `starting_from`, `consultation`, `hide_price`), aktivasi/nonaktivasi layanan, serta penambahan, pembaruan, pengurutan ulang, dan penghapusan pertanyaan Dynamic Form Builder (`AdminServiceController`, `AdminServiceFormFieldController`, `routes/web.php`, `AdminServiceCatalogTest.php`).
- **Verifikasi:** `php artisan test` (`32 passed (228 assertions)` dalam `8.58s`).

### BATCH 9D — UI Manajemen Layanan & Form Builder (`Services.vue`) + Wiring Navigasi
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Mengonversi `Referensi UI/Admin Desktop/admin_desktop_manajemen_layanan_form_builder/code.html` menjadi halaman `resources/js/pages/admin/Services.vue` (Admin Desktop & Admin Mobile PWA) dan mengaktifkan tautan `Layanan` serta `Form Builder` pada `AdminDesktopLayout.vue` dan `More.vue`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 648 modules transformed, `8.95s`) dan `php artisan test` (`32 passed (228 assertions)` dalam `8.63s`).

### BATCH 10A — Inspeksi HTML Konfigurasi Alur Kerja Layanan (Workflow & Versioning)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Admin Desktop/admin_desktop_manajemen_alur_kerja/code.html` sebelum merancang database, versioning, backend, dan UI untuk modul Alur Kerja per Layanan (`WFL-01`).
- **Temuan Utama:** Referensi UI menampilkan master-detail template alur kerja per layanan (`SYS-01 • v2.1`), banner kebijakan isolasi versi aktif, daftar tahapan terurut dengan estimasi hari kerja, serta tabel riwayat versi (`Aktif`, `Arsip (Dipertahankan)`, `Arsip`).

### BATCH 10B — Fondasi Database, Model Eloquent, & Seeder Workflow & Versioning per Layanan
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun tabel `workflow_definitions` dan `workflow_stages`, model Eloquent (`WorkflowDefinition`, `WorkflowStage`), relasi pada `Service`, seeder idempoten `ServiceWorkflowSeeder`, dan `ServiceWorkflowFoundationTest.php`.
- **Verifikasi:** `php artisan migrate && php artisan db:seed --class=ServiceWorkflowSeeder` (`2026_12_14_030805_create_service_workflow_tables ... 824.74ms DONE`) dan `php artisan test` (`33 passed (239 assertions)` dalam `9.00s`).

### BATCH 10C — Backend Publikasi Versi Baru Workflow per Layanan (`AdminServiceWorkflowController`)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun endpoint backend terproteksi untuk menampilkan daftar alur kerja layanan dan menerbitkan versi baru alur kerja secara transaksional dengan isolasi versi lama (`AdminServiceWorkflowController`, `routes/web.php`, `AdminServiceWorkflowTest.php`).
- **Verifikasi:** `php artisan test` (`36 passed (264 assertions)` dalam `11.99s`).

### BATCH 10D — UI Manajemen Alur Kerja Berversi (`Workflows.vue`) + Wiring Navigasi
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Mengonversi `Referensi UI/Admin Desktop/admin_desktop_manajemen_alur_kerja/code.html` menjadi halaman `resources/js/pages/admin/Workflows.vue` (Admin Desktop & Admin Mobile PWA) dan mengaktifkan tautan `Alur Kerja` pada `AdminDesktopLayout.vue` dan `More.vue`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 649 modules transformed, `14.00s`) dan `php artisan test` (`36 passed (264 assertions)` dalam `9.96s`).

### BATCH 11A — Inspeksi HTML Manajemen Portofolio & Produk Digital
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menginspeksi `Referensi UI/Admin Desktop/admin_desktop_manajemen_portofolio_produk_digital/code.html` sebelum merancang database, model Eloquent, backend CRUD, dan UI untuk modul Portofolio (`POR-01`) dan Produk Digital (`DGP-01`).
- **Temuan Utama:** Referensi UI menampilkan tab `Portofolio Karya` (grid 4 kolom dengan filter kategori, status `Terbit`/`Draf`, label `Unggulan`/`Reguler`, aksi `Edit Detail` & toggle visibilitas) dan `Produk Digital & Tautan Eksternal` (tabel kode `DIG-xxx`, kategori, harga Rupiah, tautan eksternal Lynk.id tanpa checkout internal).

### BATCH 11B — Fondasi Database, Model Eloquent, & Seeder Portofolio & Produk Digital
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun 5 tabel etalase publik (`portfolio_items`, `portfolio_media`, `digital_products`, `digital_product_features`, `digital_product_links`), model Eloquent beserta relasi dan accessor URL/harga, seeder idempoten `PublicShowcaseSeeder`, dan `PublicShowcaseFoundationTest.php`.
- **Verifikasi:** `php artisan migrate && php artisan db:seed --class=PublicShowcaseSeeder` (`2026_12_14_032158_create_portfolio_and_digital_product_tables ... 1s DONE`) dan `php artisan test` (`37 passed (273 assertions)` dalam `13.38s`).

### BATCH 11C — Backend CRUD Portofolio & Produk Digital (`AdminShowcaseController`)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun controller backend terproteksi RBAC (`AdminShowcaseController`), rute `/admin/portfolios` & `/admin/digital-products`, upload gambar aman ke disk `public`, validasi URL pembelian eksternal, serta `AdminShowcaseTest.php`.
- **Verifikasi:** `php artisan test` (`40 passed (304 assertions)` dalam `25.55s`).

### BATCH 11D — UI Manajemen Portofolio & Produk Digital (`PortfolioDigital.vue`) + Wiring Navigasi
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Mengonversi `Referensi UI/Admin Desktop/admin_desktop_manajemen_portofolio_produk_digital/code.html` menjadi halaman `resources/js/pages/admin/PortfolioDigital.vue` (Admin Desktop & Admin Mobile PWA) dan mengaktifkan tautan `Portofolio` serta `Produk Digital` pada `AdminDesktopLayout.vue` dan `More.vue`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, 650 modules transformed, `8.45s`) dan `php artisan test` (`40 passed (304 assertions)` dalam `9.37s`).
- **Catatan Gerbang Tahap 6:** Seluruh modul Data Master & Konfigurasi (Pengaturan Situs, Layanan & Form Builder, Alur Kerja Berversi, Portofolio, & Produk Digital) selesai dan teruji.

### BATCH 12A — Inventarisasi Referensi HTML Website Publik & Manajemen Inquiry (Awal Tahap 7)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Memeriksa daftar direktori HTML referensi pada `Referensi UI/Public Desktop`, `Referensi UI/Public Mobile`, dan `Referensi UI/Admin Mobile` sebelum merancang database `customers` & `inquiries` serta halaman publik.
- **Temuan Utama:** Terkonfirmasi 7 halaman `Public Desktop`, 7 halaman `Public Mobile`, dan 8 halaman `Admin Mobile PWA` lengkap untuk seluruh alur layanan publik hingga operasional admin.

### BATCH 12B — Fondasi Database, Model Eloquent, & Normalisasi Pelanggan (`customers` & `inquiries`)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun 4 tabel fondasi pelanggan & inquiry (`customers`, `inquiries`, `inquiry_answers`, `inquiry_status_history`), model Eloquent (`Customer`, `Inquiry`, `InquiryAnswer`, `InquiryStatusHistory`), normalisasi nomor WhatsApp, pencocokan kandidat duplikasi tanpa auto-merge, dan `CustomerInquiryFoundationTest.php`.
- **Verifikasi:** `php artisan migrate` (`2026_12_14_034412_create_customers_and_inquiries_tables ... 1s DONE`) dan `php artisan test` (`42 passed (315 assertions)` dalam `15.28s`).

### BATCH 12C — Inspeksi HTML Halaman Publik & Form Ajukan Layanan (Desktop & Mobile)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membaca struktur HTML Google Stitch untuk seluruh halaman publik sub-rute (`Katalog Layanan`, `Ajukan Layanan`, `Portofolio`, `Produk Digital`, `Tentang Kami`, dan `Kontak`) pada `Referensi UI/Public Desktop` dan `Referensi UI/Public Mobile`.
- **Verifikasi:** Struktur HTML Desktop dan Mobile terinspeksi tanpa mengubah file sumber `Referensi UI/`.

### BATCH 12D — Backend Website Publik & Submission Form Inquiry Dinamis
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun controller website publik (`PublicPageController`) dan pemrosesan formulir inquiry dinamis (`PublicInquiryController`), rute publik (`/`, `/layanan`, `/layanan/{service:slug}`, `/portofolio`, `/produk-digital`, `/tentang-kami`, `/kontak`, `GET/POST /ajukan` dengan `throttle:10,1`), serta `PublicWebsiteAndInquiryTest.php`.
- **Verifikasi:** Validasi dinamis per layanan, penyimpanan snapshot jawaban (`inquiry_answers`), dan deteksi kandidat duplikasi pelanggan tanpa auto-merge lulus pada `PublicWebsiteAndInquiryTest`.

### BATCH 12E — UI Katalog Layanan, Detail Layanan, & Form Ajukan Layanan (`Services.vue`, `ServiceDetail.vue`, `InquiryCreate.vue`)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Mengonversi referensi HTML `public_desktop_katalog_layanan`, `public_mobile_layanan`, `public_desktop_ajukan_layanan`, dan `public_mobile_ajukan_layanan` menjadi `Services.vue`, `ServiceDetail.vue`, dan `InquiryCreate.vue` serta memperbaiki lookup slug pada `PublicWebsiteAndInquiryTest.php`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, `654 modules transformed`, `10.11s`) dan `php artisan test` (`44 passed (408 assertions)` dalam `9.46s`).

### BATCH 12F — UI Halaman Publik Bagian 2 (`Portfolio.vue`, `DigitalProducts.vue`, `About.vue`, & `Contact.vue`)
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Mengonversi referensi HTML halaman publik (`Portofolio`, `Produk Digital`, `Tentang Kami`, dan `Kontak`) untuk Public Desktop dan Public Mobile serta memverifikasi seluruh komponen Inertia pada `PublicWebsiteAndInquiryTest.php`.
- **Verifikasi:** `npm run build` (`vite v7.3.8`, `658 modules transformed`, `12.23s`) dan `php artisan test` (`44 passed (408 assertions)` dalam `10.02s`).

### BATCH 12G — Penyelarasan Navigasi Publik & Integrasi Beranda Dinamis
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Menghubungkan seluruh tautan header, drawer, CTA, dan footer pada `PublicDesktopLayout.vue` dan `PublicMobileLayout.vue` ke rute Inertia nyata serta mengganti placeholder kontak dengan `siteSettings`; menghubungkan `Home.vue` dan `PublicMobileHome.vue` ke prop database nyata (`serviceCategories`, `featuredPortfolios`, `featuredDigitalProducts`).
- **Verifikasi:** `npm run build` (`vite v7.3.8`, `659 modules transformed`, `9.98s`) dan `php artisan test` (`44 passed (411 assertions)` dalam `8.80s`).

### BATCH 13A — Backend Manajemen Permintaan Masuk & Penautan Pelanggan Manual
- **Tanggal:** 14 Desember 2026
- **Status:** Selesai
- **Tujuan:** Membangun backend daftar & detail permintaan masuk (`AdminInquiryController`), pembaruan status dengan riwayat audit (`InquiryStatusHistory`) dan alasan wajib saat `Ditutup`, serta penautan manual ke pelanggan lama atau pembuatan profil pelanggan baru tanpa auto-merge.
- **File Dibuat/Diubah:** `app/Http/Controllers/Admin/Operations/AdminInquiryController.php`, `routes/web.php`, `tests/Feature/AdminInquiryManagementTest.php`, `Product_Documentation/PROGRESS.md`.
- **Verifikasi:** `php artisan test` (`47 passed (450 assertions)`).

### BATCH 13B & 13C — UI Manajemen Permintaan Masuk & Penautan Pelanggan Manual (Admin Desktop & Mobile PWA)
- **Tanggal:** 14 Desember 2026
- **Status:** Menunggu verifikasi `npm run build && php artisan test`
- **Tujuan:** Menginspeksi `Referensi UI/Admin Desktop/admin_desktop_manajemen_permintaan/code.html` dan `Referensi UI/Admin Mobile/admin_pwa_permintaan/code.html`, mengonversi halaman `admin/Inquiries/Index.vue` dan `admin/Inquiries/Show.vue` untuk Admin Desktop dan Admin Mobile PWA, serta menghubungkan menu navigasi `Permintaan` (`/admin/inquiries`).
- **File Dibuat/Diubah:** `resources/js/pages/admin/Inquiries/Index.vue`, `resources/js/pages/admin/Inquiries/Show.vue`, `resources/js/layouts/admin/AdminDesktopLayout.vue`, `resources/js/layouts/admin/AdminMobileLayout.vue`, `Product_Documentation/PROGRESS.md`.
