# Product & Development Roadmap — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Coding-first implementation plan  
> **Tanggal:** 12 Desember 2026

## 1. Prinsip

- Implementasi wajib dilakukan bertahap dalam micro-batches.
- Satu batch memiliki satu hasil spesifik dan dapat diuji.
- Target umum maksimal 3–5 file aplikasi terkait per batch; pecah jika lebih besar.
- Empat layout, PWA, dan modul bisnis tidak boleh dikerjakan sekaligus.
- Setelah setiap batch, jalankan verifikasi, catat `PROGRESS.md`, lalu berhenti pada checkpoint.
- Maksimal 1–3 perintah terminal diberikan dalam satu batch; lihat `TASK-EXECUTION-GUIDE.md`.

- Technology baseline sudah dipilih: PHP + Laravel, Vue.js, Admin PWA.
- Empat HTML design reference tersedia dan menjadi acuan implementasi.
- Gemini tidak mengulang discovery; detail minor diselesaikan melalui `IMPLEMENTATION-DEFAULTS.md`.
- Satu aplikasi modular, satu database, satu business logic.
- Empat layout dibangun terpisah, tidak disatukan menjadi satu responsive layout.
- Setiap fase dikerjakan, diuji, dan dicatat pada `PROGRESS.md`.

## 2. Tahap 1 — Repository dan Design Reference Inspection (Batch 1)

**Tujuan:** memahami project yang benar-benar tersedia dan memastikan minimal foundation siap tanpa merusak apa pun. Kerjakan hanya inventaris, pemeriksaan integrasi Laravel + Vue, route dasar, dan smoke test yang relevan.

Pekerjaan:
- Periksa apakah repository telah memiliki project Laravel.
- Identifikasi versi PHP/Laravel/Vue/Node dan pola integrasi existing.
- Temukan empat HTML: Public Desktop, Public Mobile, Admin Desktop, Admin Mobile.
- Temukan semua CSS, JS, font, ikon, gambar, dan asset relatif.
- Buat mapping halaman HTML ke modul dalam `FEATURE-SPECIFICATION.md`.
- Pertahankan HTML sumber dan seluruh asetnya.

**Gerbang selesai:** inventaris file dan mapping empat layout tercatat. Jangan mengajukan pertanyaan; jika referensi tidak tersedia pada workspace, lanjutkan bagian yang tidak bergantung pada HTML dan catat blocker.

## 3. Tahap 2 — Foundation Laravel + Vue

**Tujuan:** menyiapkan kerangka aplikasi yang dapat dikembangkan.

Pekerjaan dibagi menjadi batch: 
- Batch 1A: repository preflight dan inventaris environment/design reference.
- Batch 1B: pastikan Laravel + Vue terintegrasi, atau siapkan integrasi minimal jika belum ada.
- Batch 1C: route groups dan smoke test dasar.

Setiap sub-batch harus diuji dan dicatat secara terpisah. Jangan mengerjakan semua setup dalam satu respons bila terlalu panjang.

**Gerbang selesai:** aplikasi dapat dijalankan, route utama memuat Vue, dan tidak ada konfigurasi rahasia hardcoded.

## 4. Tahap 3 — Four Layout Integration

**Tujuan:** mengintegrasikan empat HTML design reference ke Vue.

Pekerjaan dibagi menjadi batch terpisah:
- Batch Public Desktop: satu halaman/kelompok komponen per batch.
- Batch Public Mobile: satu halaman/kelompok komponen per batch.
- Batch Admin Desktop: satu halaman/kelompok komponen per batch.
- Batch Admin Mobile: satu halaman/kelompok komponen per batch.

Jangan mengonversi semua HTML sekaligus. Pertahankan aset, typography, spacing, composition, navigation, dan visual monochrome. Bandingkan hasil Vue dengan HTML sumber pada setiap batch.

**Gerbang selesai:** empat layout dapat ditampilkan secara terpisah dan visualnya sesuai dengan sumber HTML pada viewport target.

## 5. Tahap 4 — Admin PWA

**Tujuan:** membuat dashboard dapat dipasang dan digunakan nyaman melalui smartphone.

Pekerjaan:
- Manifest, ikon monochrome, start URL, scope Admin, dan standalone display.
- Service Worker dan cache aset statis yang aman.
- Hindari caching data sensitif atau response autentikasi.
- Uji install, launch, login/logout, navigasi, update, dan desktop browser fallback.

**Gerbang selesai:** Admin PWA dapat diinstall dan seluruh operasi tetap online dengan aman.

## 6. Tahap 5 — Authentication dan User Access

Pekerjaan:
- Login internal berbasis session.
- Super Admin Owner.
- User management.
- Role dan permission dinamis.
- Backend authorization, middleware/policy, dan proteksi Super Admin.
- Test login, logout, forbidden access, dan permission per aksi.

**Gerbang selesai:** Owner dapat login sebagai Super Admin; pengguna staf hanya memperoleh akses sesuai permission.

## 7. Tahap 6 — Data Master dan Konfigurasi

Pekerjaan:
- Site settings dan konten dasar.
- Kategori dan layanan.
- Pricing management.
- Dynamic form builder.
- Konfigurasi field Google Drive per layanan.
- Workflow khusus per layanan dan versioning.
- Tautan produk digital eksternal.

**Gerbang selesai:** Admin dapat menyiapkan data operasional yang akan digunakan website dan transaksi.

## 8. Tahap 7 — Website Publik dan Inquiry

Pekerjaan:
- Halaman beranda, profil, layanan, detail layanan, portofolio, produk digital, kontak.
- Form inquiry dinamis.
- Validasi backend, rate limiting, nomor referensi, dan konfirmasi.
- Customer matching manual oleh Admin.
- Inquiry list/detail/status dalam Admin Desktop dan Admin Mobile.

**Gerbang selesai:** pengunjung dapat mengirim inquiry dan Admin dapat menanganinya.

## 9. Tahap 8 — Customer, Quotation, dan Order

Pekerjaan:
- Customer profile dan history.
- Quotation dari Inquiry, item, kalkulasi, status, PDF.
- Order langsung dari Inquiry.
- Konversi Quotation yang disetujui menjadi Order.
- Inquiry otomatis menjadi Menjadi Pesanan setelah Order berhasil dibuat.
- Order source dan snapshot harga/desc.
- Masa layanan dan Order renewal reference.

**Gerbang selesai:** alur Inquiry → Quotation (opsional) → Order berjalan dan historinya terjaga.

## 10. Tahap 9 — Workflow dan Pembayaran

Pekerjaan:
- Assign workflow version ke Order.
- Perpindahan tahap dan stage history.
- Pembayaran DP/cicilan/pelunasan.
- Kalkulasi total terbayar dan sisa tagihan.
- Tolak overpayment.
- Audit log perubahan penting.

**Gerbang selesai:** Order dan pembayaran dapat dikelola aman dan perhitungan tervalidasi.

## 11. Tahap 10 — QA, Hardening, dan Release

Pekerjaan:
- Automated tests dan manual acceptance tests.
- Uji empat layout pada ukuran layar target.
- Uji PWA Admin dan cache safety.
- Uji akses RBAC, form, transaksi, snapshot, workflow versioning, renewal, PDF.
- Optimasi aset, aksesibilitas, SEO dasar, keamanan, backup.
- Siapkan domain, hosting, deployment, dan monitoring setelah kredensial/target diberikan.

**Gerbang rilis:** kriteria MVP di `SCOPE.md` terpenuhi dan Owner dapat melakukan review akhir.

## 12. Kandidat Pasca-MVP

- Push notification PWA.
- Offline transaction queue dan sinkronisasi.
- Payment gateway.
- Portal pelanggan dan tracking.
- Auto-renewal/recurring billing.
- Akuntansi penuh, invoice lanjutan, dan analitik.
- Blog dan SEO lanjutan.
- Ticketing/support portal.

## 13. Aturan Kerja Gemini

Gemini harus mengikuti urutan roadmap tanpa meminta Owner memilih ulang setiap tahap. Jika ada detail yang belum jelas, gunakan `IMPLEMENTATION-DEFAULTS.md`, catat asumsi, dan lanjutkan. Hanya blocker keamanan, kehilangan data, biaya, credentials, atau production deployment yang membutuhkan arahan Owner.
