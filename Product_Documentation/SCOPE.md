# Product Scope — Raffaw Studio

> **Versi:** 0.7  
> **Status:** MVP implementation baseline  
> **Acuan:** PRD.md dan DECISIONS.md

## 1. Tujuan Scope

Dokumen ini membatasi apa yang akan dibangun pada Minimum Viable Product (MVP) Raffaw Studio. Tujuannya adalah meluncurkan platform yang sudah dapat memperkenalkan bisnis, menerima permintaan layanan, dan membantu Owner mengelola proses layanan dasar tanpa membangun sistem yang terlalu besar.

## 2. Prinsip Penentuan Prioritas

- Prioritaskan alur inti bisnis dari pengunjung menjadi permintaan layanan, lalu menjadi penawaran dan pesanan.
- Sediakan fleksibilitas konfigurasi untuk hal operasional yang sudah disepakati: role/permission, harga, pertanyaan formulir, dan workflow.
- Jangan membangun otomasi yang belum dibutuhkan.
- Penjualan produk digital diarahkan ke platform eksternal; jangan membangun checkout internal untuk MVP.
- Detail visual mengikuti empat HTML hasil Google Stitch yang telah tersedia; implementasikan sebagai komponen Vue dengan mempertahankan desain.

## 3. Ruang Lingkup MVP

### 3.1 Website Publik

| Modul | Cakupan MVP | Status |
|---|---|---|
| Beranda | Memperkenalkan Raffaw Studio, lini bisnis, dan mengarahkan pengunjung ke layanan, portofolio, produk, atau kontak. | Arah disepakati; konten final TBD |
| Profil/About | Menampilkan informasi profil dan gambaran bisnis. | Arah disepakati; isi TBD |
| Katalog layanan | Menampilkan kategori dan detail layanan yang ditawarkan. | Arah disepakati; daftar layanan rinci TBD |
| Detail layanan | Menampilkan deskripsi, informasi harga sesuai tipe harga, dan tombol pengajuan. | Arah disepakati |
| Portofolio | Menampilkan contoh pekerjaan/proyek untuk membantu membangun kepercayaan. | Arah disepakati; kategori dan konten TBD |
| Katalog produk digital | Menampilkan produk siap pakai, fitur, informasi, harga/paket bila tersedia, dan tombol pembelian eksternal. | DISEPAKATI |
| Kontak | Menampilkan kanal komunikasi seperti WhatsApp dan email. | Arah disepakati; detail kontak TBD |
| Formulir permintaan | Formulir dinamis berdasarkan satu jenis layanan yang dipilih; data disimpan dan menghasilkan nomor referensi. | DISEPAKATI |
| Konfirmasi pengajuan | Menampilkan bahwa permintaan berhasil dikirim beserta nomor referensi. | DISEPAKATI |

**Catatan:** halaman FAQ, artikel/blog, testimoni, dan fitur konten pemasaran tambahan belum dipastikan sebagai bagian MVP. Jangan memasukkannya sebagai kebutuhan wajib sebelum disetujui.

### 3.2 Dashboard Internal

| Modul | Cakupan MVP | Status |
|---|---|---|
| Login internal | Autentikasi bagi Owner dan staf. | Dibutuhkan; metode autentikasi TBD |
| Dashboard | Dashboard internal berbasis PWA dengan dua layout UI terpisah: Admin Desktop dan Admin Mobile. Admin Mobile installable pada smartphone; Admin Desktop memiliki susunan antarmuka desktop tersendiri. Menampilkan ringkasan dan daftar permintaan baru. | DISEPAKATI |
| User management | Mengelola akun internal. | Kebutuhan dasar disepakati; rincian TBD |
| Role & permission | Super Admin (Owner) memiliki akses penuh; role dan permission dapat ditambah/diatur melalui dashboard. | DISEPAKATI |
| Customer management | Satu database pelanggan terpusat dengan riwayat permintaan dan pesanan. | DISEPAKATI |
| Service management | Mengelola kategori/layanan, deskripsi, status tampil, dan tipe harga. | Arah disepakati; rincian atribut TBD |
| Pricing management | Mendukung harga tetap, harga mulai dari, dan harga konsultasi; harga dapat disembunyikan bila diperlukan. | DISEPAKATI |
| Dynamic form builder | Mengatur pertanyaan tambahan per layanan dengan tipe isian dasar. | DISEPAKATI |
| Inquiry management | Melihat detail permintaan dan mengelola status: Baru, Ditinjau, Dihubungi, Menunggu Pelanggan, Menjadi Pesanan, dan Ditutup. | DISEPAKATI; aturan transisi TBD |
| Portfolio management | Mengelola item portofolio dan materi visualnya. | Arah disepakati; rincian TBD |
| Digital product management | Mengelola katalog produk, informasi, harga, status, dan tautan eksternal per produk. | DISEPAKATI pada tingkat konsep |
| Quotation management | Membuat penawaran sederhana, menghitung total, mengelola status, dan menghasilkan PDF. | DISEPAKATI |
| Order management | Admin dapat membuat Order langsung dari Inquiry atau mengonversi Quotation yang disetujui; setiap Order wajib mencatat sumber asalnya melalui Inquiry atau Quotation. | DISEPAKATI |
| Workflow management | Setiap layanan memiliki workflow khusus dan berversi. Order lama tetap menggunakan versi workflow saat dibuat. | DISEPAKATI |
| Payment recording | Mencatat DP, cicilan, pelunasan secara manual; pembayaran yang melebihi sisa tagihan ditolak. | DISEPAKATI |

#### 3.3 Empat Layout UI

MVP memiliki empat layout yang dirancang dan diimplementasikan sebagai layout UI terpisah:

| Area | Layout | Tujuan |
|---|---|---|
| Dashboard Admin | Admin Desktop | Pengelolaan operasional melalui desktop/laptop dengan susunan navigasi dan komponen desktop tersendiri. |
| Dashboard Admin | Admin Mobile | Pengelolaan operasional melalui smartphone; menjadi target utama PWA installable. |
| Website Publik | Public Desktop | Pengalaman pengunjung melalui desktop/laptop dengan susunan halaman desktop tersendiri. |
| Website Publik | Public Mobile | Pengalaman pengunjung melalui smartphone dengan susunan halaman mobile tersendiri. |

Ketentuan:
- Keempat layout bukan satu layout responsif yang sama. Empat desain sudah tersedia dalam HTML hasil Google Stitch; gunakan file tersebut sebagai sumber implementasi dan jangan merancang ulang.
- Empat layout menggunakan backend, database, modul bisnis, konten, dan aturan bisnis yang sama. Tidak boleh menggandakan proses bisnis hanya karena presentasinya berbeda.
- Perbedaan dapat mencakup struktur navigasi, hierarki informasi, susunan komponen, dan pola interaksi yang sesuai dengan perangkat.
- Dashboard Admin tetap berupa PWA. Admin Mobile harus dapat dipasang pada smartphone; Admin Desktop tetap tersedia melalui browser desktop.
- Website publik memiliki layout desktop dan mobile tersendiri, tetapi tidak diwajibkan menjadi PWA pada MVP.
- Breakpoint dan mekanisme pemilihan layout ditentukan dari inspeksi HTML; jika tidak dinyatakan, gunakan default teknis pada IMPLEMENTATION-DEFAULTS.md dan lanjutkan.

#### 3.4 PWA Dashboard Internal

- Dashboard internal menggunakan Progressive Web App (PWA) dan dapat dipasang pada smartphone yang mendukung instalasi PWA.
- Admin Mobile merupakan layout utama untuk penggunaan harian Owner dan staf melalui smartphone.
- Admin Desktop merupakan layout terpisah untuk penggunaan dashboard melalui desktop/laptop.
- MVP berfokus pada pengalaman PWA yang installable dan online; dukungan offline untuk data operasional, sinkronisasi, dan push notification belum diputuskan.

#### 3.5 Pengelolaan Pengiriman File

- Website tidak menerima upload file langsung ke server pada MVP.
- Kolom tautan Google Drive khusus dapat diaktifkan atau dinonaktifkan untuk setiap layanan.
- Pelanggan juga dapat mengirim file melalui email resmi Raffaw Studio.
- Tidak ada upload file ke server website. Alamat email resmi dan aturan akses Google Drive masih perlu ditetapkan.

### 3.6 HTML UI References dan Teknologi

- Backend menggunakan Laravel (PHP).
- Frontend menggunakan Vue.js.
- Admin dashboard adalah PWA.
- Empat layout desain sudah tersedia sebagai HTML: Public Desktop, Public Mobile, Admin Desktop, Admin Mobile.
- HTML dan asetnya menjadi referensi implementasi Vue; jangan membuat ulang desain dari nol.
- Detail teknis yang belum diputuskan menggunakan `IMPLEMENTATION-DEFAULTS.md` dan tidak boleh menghambat coding.

## 4. Fitur yang Tidak Termasuk MVP

Berdasarkan keputusan saat ini, hal-hal berikut tidak dibangun pada versi pertama:

1. Akun/login pelanggan.
2. Pelacakan status mandiri menggunakan nomor referensi.
3. Upload dan penyimpanan file pelanggan pada server website.
4. Notifikasi email otomatis untuk permintaan baru.
5. Payment gateway atau integrasi pembayaran otomatis.
6. Checkout internal untuk produk digital yang dijual melalui Lynk.id/marketplace eksternal.
7. Integrasi otomatis dengan rekening atau sistem perbankan.
8. Sistem akuntansi penuh.
9. Otomatisasi aktivasi lisensi produk digital.
10. Aplikasi mobile native terpisah; dashboard internal menggunakan PWA.
11. Live chat real-time.
12. Portal pelanggan.

Fitur tambahan lain seperti blog, customer support ticket, invoice lanjutan, analitik mendalam, dan langganan otomatis belum diprioritaskan dan perlu keputusan tersendiri.

## 5. Aturan Fleksibilitas Konfigurasi

MVP perlu menyediakan pengaturan dashboard untuk hal-hal berikut:

- Membuat dan mengatur role serta permission untuk modul dan aksi yang memang tersedia.
- Mengatur tipe harga dan nilai harga pada layanan/produk.
- Menambah, mengubah, mengurutkan, dan menonaktifkan pertanyaan formulir.
- Menentukan pertanyaan wajib/opsional dan pilihan jawaban.
- Mengatur workflow khusus untuk setiap layanan; setiap perubahan yang diterbitkan membuat versi baru.
- Mengatur apakah kolom tautan Google Drive ditampilkan pada formulir setiap layanan.
- Mengatur tautan pembelian eksternal setiap produk digital.

Fleksibel tanpa coding berlaku untuk **konfigurasi dari kemampuan yang telah dibangun**. Penambahan modul, tipe komponen, aturan bisnis, atau kemampuan baru yang belum disediakan tetap memerlukan perubahan kode dan pengujian.

## 6. Definisi Selesai MVP

MVP dapat dipertimbangkan siap digunakan ketika setidaknya:

- Pengunjung dapat memahami bisnis dan menemukan layanan/produk yang relevan.
- Pengunjung dapat mengirim permintaan untuk satu jenis layanan melalui formulir yang sesuai.
- Permintaan tersimpan, memiliki nomor referensi, dan muncul di dashboard.
- Admin dapat melihat dan menindaklanjuti permintaan melalui dashboard PWA yang installable dan mobile-first.
- Status Inquiry dapat diperbarui menggunakan daftar status yang disepakati.
- Admin dapat mengelola profil pelanggan secara terpusat.
- Admin dapat membuat quotation sederhana dan menghasilkan PDF.
- Admin dapat membuat Order langsung dari Inquiry atau mengonversi Quotation yang telah disetujui.
- Setiap Order wajib memiliki referensi Inquiry sumber; referensi Quotation bersifat opsional.
- Admin dapat mengelola pesanan dengan workflow khusus layanan dan versi workflow yang melekat pada Order.
- Admin dapat mencatat pembayaran manual dan melihat sisa pembayaran; sistem menolak pembayaran yang melebihi sisa tagihan.
- Untuk layanan berulang, Admin dapat mencatat periode layanan dan membuat Order baru untuk setiap perpanjangan dengan referensi ke Order sebelumnya.
- Produk digital memiliki halaman katalog dan tautan pembelian eksternal yang dapat dikelola.
- Super Admin dapat mengelola akun, role, dan permission sesuai kemampuan sistem.
- Pengujian dasar untuk validasi, akses, dan alur penting telah dilakukan.

## 7. Aturan Tambahan MVP yang Telah Disepakati

- Data dasar pelanggan: nama pelanggan/PIC, nomor WhatsApp, dan jenis pelanggan wajib; email dan alamat opsional; nama instansi/perusahaan wajib untuk pelanggan institusi.
- Saat ada kandidat duplikasi berdasarkan WhatsApp/email, Admin yang memilih menghubungkan Inquiry ke pelanggan lama atau membuat profil baru. Sistem tidak menggabungkan otomatis.
- Setiap perpanjangan layanan berulang dibuat sebagai Order baru dan memiliki referensi ke Order periode sebelumnya.
- Masa layanan dapat mencatat tanggal mulai, tanggal berakhir, dan tanggal perpanjangan berikutnya. Tidak ada penagihan atau perpanjangan otomatis.
- Jika layanan tidak menggunakan tautan Google Drive, field tersebut dapat disembunyikan dari formulir melalui konfigurasi layanan.
- Status Inquiry MVP adalah Baru, Ditinjau, Dihubungi, Menunggu Pelanggan, Menjadi Pesanan, dan Ditutup. Aturan transisinya perlu dirinci.
- Dashboard internal adalah PWA dengan layout Admin Desktop dan Admin Mobile yang dirancang terpisah; Admin Mobile installable pada smartphone.
- Website publik memiliki layout Public Desktop dan Public Mobile yang dirancang terpisah; website publik bukan PWA pada MVP.
- Keempat layout menggunakan backend dan aturan bisnis yang sama. Offline data dan push notification belum diputuskan untuk MVP.

## 8. Di Luar Keputusan Scope Saat Ini

Item berikut membutuhkan pembahasan lanjutan sebelum dianggap sebagai persyaratan:

- Apakah konten beranda, profil, FAQ, dan kontak seluruhnya harus dapat diedit melalui CMS.
- Apakah testimoni dan blog diperlukan pada rilis pertama.
- Aturan transisi status Inquiry, alasan penutupan Inquiry, serta status Quotation, Order, dan Payment.
- Apakah quotation membutuhkan diskon, masa berlaku, pajak, atau tanda tangan.
- Detail format dan identitas visual PDF quotation.
- Apakah produk digital membutuhkan lebih dari satu tautan/paket pembelian.
- Aturan harga paket, diskon/pajak, dan atribut layanan lebih lanjut.


## 9. Technology dan Aturan Implementasi

- Backend menggunakan PHP + Laravel.
- Frontend menggunakan Vue.js.
- Dashboard Admin berbasis PWA.
- Empat layout HTML telah tersedia dan wajib digunakan sebagai sumber implementasi.
- Gunakan satu backend, satu database, dan satu business logic.
- Default integrasi, database, autentikasi, PDF, storage, dan PWA mengikuti `IMPLEMENTATION-DEFAULTS.md`.
- Gemini tidak boleh mengulang pertanyaan dokumentasi. Detail nonkritis yang belum rinci diselesaikan menggunakan implementation defaults.
- Task coding pertama adalah fondasi Laravel + Vue, empat layout, dan PWA Admin; lihat `GEMINI-START-PROMPT.md`.
