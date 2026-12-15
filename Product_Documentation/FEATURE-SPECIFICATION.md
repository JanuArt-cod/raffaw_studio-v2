# Feature Specification — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Baseline MVP; detail minor mengikuti IMPLEMENTATION-DEFAULTS.md

Dokumen ini memecah kebutuhan produk menjadi kebutuhan fungsional awal. Setiap ID dapat digunakan sebagai referensi saat menyusun tiket pengembangan dan pengujian.

## 1. Website Publik

### PUB-01 — Beranda
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Website menampilkan pengenalan Raffaw Studio dan jalur menuju layanan, portofolio, produk digital, dan kontak.

**Kriteria penerimaan awal:**
- Pengunjung dapat memahami jenis bisnis Raffaw Studio.
- Navigasi menuju layanan, portofolio, produk digital, dan kontak tersedia.
- Konten dan identitas visual final mengikuti keputusan Owner.

### PUB-02 — Katalog dan Detail Layanan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Pengunjung dapat melihat daftar layanan dan membuka detail layanan.

**Kriteria penerimaan awal:**
- Layanan dikelompokkan berdasarkan kategori yang ditetapkan.
- Detail layanan menampilkan deskripsi dan informasi harga sesuai tipe harga.
- Tersedia tindakan untuk mengajukan layanan.
- Layanan yang tidak aktif/ditampilkan dapat dikendalikan oleh Admin sesuai permission.

### PUB-03 — Portofolio
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Website menampilkan contoh hasil pekerjaan.

**Kriteria penerimaan awal:**
- Pengunjung dapat melihat daftar item portofolio.
- Item portofolio dapat menampilkan judul, deskripsi, kategori, dan media yang tersedia.
- Admin yang berwenang dapat mengelola item portofolio.
- Struktur detail atribut dan galeri TBD.

### PUB-04 — Katalog Produk Digital
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Website menampilkan produk digital siap pakai beserta informasi dan tautan pembeliannya.

**Kriteria penerimaan awal:**
- Produk menampilkan nama, deskripsi, fitur, dan informasi harga bila tersedia.
- Produk dapat memiliki tautan pembelian eksternal.
- Tombol pembelian membuka tautan yang dikonfigurasi untuk produk terkait.
- Website tidak menjalankan checkout internal untuk produk tersebut.

### PUB-05 — Kontak dan Konsultasi
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Website menyediakan informasi kontak dan jalur komunikasi.

**Kriteria penerimaan awal:**
- Informasi WhatsApp dan email yang telah dikonfirmasi Owner ditampilkan.
- Pengunjung dapat membuka kanal komunikasi tersebut.
- Detail alamat, jam operasional, dan akun sosial TBD.

## 2. Formulir Pengajuan Layanan

### INQ-01 — Pengajuan Satu Layanan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Satu pengajuan hanya terkait dengan satu jenis layanan.

**Kriteria penerimaan awal:**
- Pelanggan memilih satu jenis layanan sebelum mengisi formulir.
- Setiap layanan menampilkan konfigurasi pertanyaan yang sesuai.
- Pengajuan untuk layanan lain dilakukan melalui pengajuan terpisah.

### INQ-02 — Informasi Dasar Pelanggan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Formulir mengumpulkan informasi dasar pelanggan.

**Data dan kriteria penerimaan:**
- Nama pelanggan/PIC: wajib.
- Nomor WhatsApp: wajib.
- Jenis pelanggan: wajib; pilihan Individu, UMKM, Sekolah/Institusi Pendidikan, Perusahaan, atau Organisasi.
- Email: opsional.
- Alamat: opsional.
- Nama instansi/perusahaan: wajib untuk pelanggan institusi.
- Deskripsi kebutuhan dan pertanyaan tambahan mengikuti konfigurasi layanan.

### INQ-03 — Form Builder Dinamis
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin dapat mengatur pertanyaan tambahan per layanan tanpa mengubah kode selama tipe pertanyaannya sudah didukung.

**Tipe field yang disepakati:**
- Teks pendek.
- Teks panjang.
- Angka.
- Dropdown.
- Pilihan satu jawaban.
- Pilihan beberapa jawaban.
- Tanggal.

**Kriteria penerimaan awal:**
- Admin dapat menambah dan mengubah pertanyaan.
- Admin dapat menentukan label, tipe field, pilihan jawaban bila relevan, dan wajib/opsional.
- Admin dapat menentukan urutan pertanyaan.
- Pertanyaan dapat dinonaktifkan atau dihapus sesuai aturan data yang akan dirancang.
- Sistem menampilkan formulir sesuai layanan yang dipilih.

### INQ-04 — Tautan Google Drive / Pengiriman Email
**Prioritas:** Should-have untuk MVP  
**Kebutuhan:** Pelanggan dapat memberikan tautan Google Drive bila file pendukung diperlukan; website juga memberi petunjuk pengiriman melalui email.

**Kriteria penerimaan:**
- Tidak ada upload file langsung ke server.
- Kolom tautan Google Drive khusus dapat diaktifkan/nonaktifkan per layanan.
- Jika kolom diaktifkan, pelanggan dapat mengisi tautan Google Drive pada Inquiry.
- Jika kolom dinonaktifkan, field tidak ditampilkan pada formulir layanan tersebut.
- Petunjuk pengiriman file melalui email tetap ditampilkan sesuai konfigurasi konten.
- Validasi URL dan aturan akses Drive perlu dirinci pada desain teknis.

### INQ-05 — Simpan Pengajuan dan Nomor Referensi
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Sistem menyimpan pengajuan yang valid dan menampilkan nomor referensi.

**Kriteria penerimaan awal:**
- Sistem memvalidasi field wajib.
- Pengajuan valid disimpan di database.
- Setiap pengajuan mendapat nomor referensi unik.
- Pelanggan melihat konfirmasi setelah pengajuan berhasil.
- Pengajuan muncul di dashboard Admin.
- Nomor referensi bukan token untuk pelacakan status pelanggan.

### INQ-06 — Tampilan Permintaan Baru di Dashboard
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin dapat melihat permintaan baru dari dashboard.

**Kriteria penerimaan awal:**
- Dashboard menampilkan indikator atau daftar permintaan baru.
- Admin dapat membuka detail permintaan.
- Admin dapat memperbarui status Inquiry menggunakan status: Baru, Ditinjau, Dihubungi, Menunggu Pelanggan, Menjadi Pesanan, dan Ditutup.
- Status Menjadi Pesanan digunakan ketika Inquiry telah dikonversi menjadi Order atau Order langsung dibuat dari Inquiry.
- Sistem menyimpan riwayat perubahan status untuk penelusuran; aturan transisi dan alasan penutupan TBD.
- Tidak ada notifikasi email otomatis pada MVP.

## 3. Dashboard PWA dan Pengalaman Mobile Internal

### PWA-01 — Dashboard Admin sebagai Progressive Web App
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Dashboard internal untuk Super Admin dan staf harus dapat dipasang dan digunakan melalui smartphone sebagai PWA.

**Kriteria penerimaan awal:**
- Dashboard menyediakan Web App Manifest dan metadata aplikasi yang diperlukan untuk instalasi.
- Dashboard menyediakan Service Worker untuk kebutuhan dasar PWA dan pengelolaan cache aset aplikasi.
- Pengguna pada perangkat/browser yang mendukung dapat memasang dashboard ke home screen dan membukanya sebagai pengalaman aplikasi.
- Antarmuka dashboard dirancang mobile-first dan nyaman digunakan untuk operasional harian melalui smartphone.
- Navigasi, tombol, formulir, tabel/daftar, dialog, dan tindakan penting dapat digunakan dengan sentuhan pada layar kecil.
- Dashboard memiliki dua layout terpisah: Admin Mobile untuk smartphone dan Admin Desktop untuk desktop/laptop. Keduanya bukan satu layout responsif yang sama.
- Admin Mobile menjadi target instalasi PWA pada smartphone; Admin Desktop tetap tersedia melalui browser desktop.
- Kedua layout memakai autentikasi, data, permission, dan business logic yang sama.
- Semua data dan tindakan operasional tetap melalui autentikasi dan otorisasi server.
- PWA pada MVP berorientasi online. Dukungan offline untuk data operasional, sinkronisasi perubahan offline, dan push notification belum menjadi persyaratan yang disepakati.
- Data privat/dashboard yang memerlukan autentikasi tidak boleh dimasukkan ke cache publik Service Worker secara sembarangan. Kebijakan cache final harus ditinjau pada desain teknis.

### LAY-01 — Empat Layout UI Terpisah
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Produk harus menyediakan empat layout yang dirancang terpisah: Admin Desktop, Admin Mobile, Public Desktop, dan Public Mobile.

**Kriteria penerimaan awal:**
- Admin Desktop dan Admin Mobile memiliki rancangan struktur layout, navigasi, dan susunan komponen tersendiri.
- Public Desktop dan Public Mobile memiliki rancangan struktur layout, navigasi, dan susunan komponen tersendiri.
- Tampilan desktop/mobile tidak boleh diimplementasikan sebagai satu layout yang hanya diperkecil atau diperbesar.
- Keempat layout menggunakan backend, database, konten, business logic, validasi, autentikasi, dan permission yang sama sesuai area akses.
- Admin Mobile dapat dipasang sebagai PWA pada smartphone; Admin Desktop dapat diakses melalui browser desktop.
- Website publik tidak diwajibkan menjadi PWA pada MVP.
- Breakpoint dan mekanisme pemilihan layout ditentukan dengan menginspeksi empat HTML. Jika tidak eksplisit, gunakan IMPLEMENTATION-DEFAULTS.md; jangan menunda coding.

## 4. Customer Management

### CUS-01 — Database Pelanggan Terpusat
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Semua pelanggan berada dalam satu database meskipun menggunakan layanan yang berbeda.

**Kriteria penerimaan:**
- Data pelanggan dapat dikaitkan dengan beberapa Inquiry dan Order.
- Profil pelanggan menampilkan informasi dasar dan riwayat terkait.
- Sistem mencari kandidat pelanggan berdasarkan nomor WhatsApp dan email.
- Sistem tidak menggabungkan data secara otomatis.
- Admin memilih untuk menghubungkan Inquiry ke pelanggan lama atau membuat profil pelanggan baru.
- Tidak ada akun login pelanggan pada MVP.

## 5. Service dan Pricing Management

### SVC-01 — Pengelolaan Layanan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin berwenang dapat mengelola layanan yang tampil pada website.

**Kriteria penerimaan awal:**
- Admin dapat menambah, melihat, mengubah, dan menonaktifkan layanan sesuai permission.
- Layanan memiliki kategori dan deskripsi.
- Atribut detail layanan TBD.

### SVC-02 — Tipe Harga Fleksibel
**Prioritas:** Must-have untuk MVP  
**Jenis harga yang disepakati:**
- Harga tetap.
- Harga mulai dari.
- Harga berdasarkan konsultasi.

**Kriteria penerimaan awal:**
- Setiap layanan dapat memakai tipe harga yang sesuai.
- Admin dapat mengubah tipe dan nilai harga.
- Harga dapat disembunyikan bila diperlukan.
- Aturan paket, diskon, pajak, dan riwayat perubahan harga TBD.

## 6. Portfolio dan Digital Product Management

### POR-01 — Pengelolaan Portofolio
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin yang berwenang dapat mengelola portofolio yang tampil pada website.

**Kriteria penerimaan awal:**
- Admin dapat mengelola data utama item portofolio.
- Konten yang aktif dapat dilihat pengunjung.
- Detail media, ukuran file, kategori, dan pengurutan TBD.

### DGP-01 — Pengelolaan Produk Digital
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin mengelola informasi produk digital dan tujuan tautan pembelian.

**Kriteria penerimaan awal:**
- Produk dapat memiliki nama, deskripsi, fitur, informasi harga, dan status tampil.
- Setiap produk dapat memiliki tautan eksternal yang dikelola Admin.
- Tombol pembelian menggunakan tautan produk yang sesuai.
- Transaksi eksternal tidak otomatis menjadi pesanan internal.

## 7. Quotation Management

### QTN-01 — Membuat Penawaran
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin dapat membuat quotation berdasarkan permintaan pelanggan.

**Kriteria penerimaan awal:**
- Quotation terhubung dengan pelanggan dan, bila berasal dari pengajuan, dengan inquiry terkait.
- Quotation memiliki nomor unik.
- Admin dapat mengisi rincian pekerjaan, kuantitas bila diperlukan, harga, dan catatan.
- Sistem menghitung total secara otomatis.
- Field tambahan seperti diskon, pajak, masa berlaku, dan termin TBD.

### QTN-02 — PDF dan Status Penawaran
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin dapat menghasilkan PDF dan memperbarui status quotation.

**Kriteria penerimaan awal:**
- Quotation dapat dilihat dan diunduh dalam PDF.
- Admin dapat memperbarui status berdasarkan hasil komunikasi dengan pelanggan.
- Pelanggan menerima quotation melalui kanal eksternal seperti WhatsApp/email.
- Daftar status final dan desain PDF TBD.

### QTN-03 — Konversi Quotation ke Pesanan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin dapat membuat Order langsung dari Inquiry atau mengonversi Quotation yang telah disetujui pelanggan menjadi Order.

**Kriteria penerimaan awal:**
- Order dapat dibuat langsung dari Inquiry oleh Admin yang memiliki permission.
- Quotation hanya dapat dikonversi setelah status persetujuannya dicatat oleh Admin berdasarkan konfirmasi pelanggan.
- Setiap Order wajib mencatat sumber asal: Inquiry langsung atau Quotation yang telah disetujui.
- `inquiry_id` dan `quotation_id` disimpan sesuai jalur asal; setiap Order wajib memiliki inquiry_id; quotation_id opsional. Quotation pada baseline wajib berasal dari Inquiry.
- Quotation dibuat dari Inquiry pada baseline MVP.
- Data pelanggan, layanan, dan rincian kesepakatan dibawa ke Order.
- Sistem mencegah satu Quotation dikonversi menjadi beberapa Order tanpa aturan yang disetujui.
- Detail revisi quotation dan jumlah order per Inquiry masih perlu difinalisasi.

## 8. Order dan Workflow Management

### ORD-01 — Pengelolaan Pesanan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin/staf mengelola pesanan layanan hingga selesai.

**Kriteria penerimaan awal:**
- Pesanan memiliki identitas dan nomor yang unik.
- Pesanan terkait dengan satu pelanggan dan satu jenis layanan.
- Sumber Order harus tercatat melalui Inquiry langsung atau Quotation yang telah disetujui; hubungan Inquiry juga dipertahankan bila Quotation berasal dari Inquiry.
- Order dapat dibuat langsung dari Inquiry atau berasal dari Quotation yang disetujui.
- Untuk layanan berulang, Order dapat menyimpan tanggal mulai, tanggal berakhir, dan tanggal perpanjangan berikutnya.
- Order perpanjangan merupakan Order baru dan menyimpan referensi ke Order sebelumnya.
- Status akhir dan rincian field pesanan selain yang telah disepakati masih TBD.

### WFL-01 — Workflow per Jenis Layanan
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Workflow dapat berbeda per jenis layanan dan dapat dikonfigurasi melalui dashboard.

**Kriteria penerimaan awal:**
- Super Admin dapat membuat atau mengatur workflow khusus untuk setiap layanan.
- Workflow tidak menggunakan template bersama lintas layanan pada MVP.
- Tahapan memiliki nama dan urutan.
- Setiap perubahan workflow yang diterbitkan menghasilkan versi baru.
- Order menyimpan referensi ke versi workflow yang berlaku saat Order dibuat.
- Order lama tetap menggunakan versi workflow lama; Order baru menggunakan versi terbaru.
- Admin/staf dengan permission dapat memperbarui tahap pesanan sesuai aturan.
- Contoh workflow percetakan, desain, dan pengembangan sistem menjadi ilustrasi, bukan daftar tahap final.
- Aturan perubahan tahap, pembatalan, dan penyelesaian masih TBD.

### ORD-02 — Masa Layanan dan Perpanjangan
**Prioritas:** Must-have untuk Order layanan berulang yang relevan

**Kebutuhan:** Order dapat menyimpan periode layanan dan membentuk riwayat perpanjangan.

**Kriteria penerimaan awal:**
- Order dapat memiliki tanggal mulai, tanggal berakhir, dan tanggal perpanjangan berikutnya.
- Field masa layanan digunakan untuk layanan berulang seperti hosting atau maintenance sesuai konfigurasi layanan.
- Setiap perpanjangan dibuat sebagai Order baru.
- Order baru menyimpan referensi ke Order periode sebelumnya.
- Order periode sebelumnya tidak diubah untuk memperpanjang masa layanan.
- Tidak ada penagihan otomatis, perpanjangan otomatis, atau subscription automation pada MVP.

## 9. Payment Recording

### PAY-01 — Pencatatan Pembayaran Manual
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Admin mencatat pembayaran yang telah diterima dari pelanggan.

**Kriteria penerimaan awal:**
- Pembayaran dicatat pada pesanan.
- Data awal mencakup tanggal, nominal, metode, jenis (DP/cicilan/pelunasan), dan catatan.
- Sistem menghitung total pembayaran tercatat dan sisa pembayaran.
- Sistem menolak pembayaran dengan nominal lebih besar dari sisa tagihan saat pembayaran dicatat.
- Tidak ada saldo kelebihan bayar atau refund pada MVP.
- Status dapat ditampilkan sebagai Belum Dibayar, Dibayar Sebagian, atau Lunas.
- Pembayaran harus diverifikasi secara manual oleh Admin.
- Bukti pembayaran, edit/hapus transaksi, refund, dan audit trail TBD.

## 10. User, Role, dan Permission

### IAM-01 — Super Admin Owner
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Owner bertindak sebagai Super Admin dan memiliki akses penuh.

**Kriteria penerimaan awal:**
- Super Admin memiliki akses penuh pada seluruh modul yang tersedia.
- Admin lain tidak dapat menghapus atau mengambil alih akun Super Admin utama.
- Mekanisme teknis perlindungan akun ditentukan pada tahap arsitektur.

### IAM-02 — Role dan Permission Dinamis
**Prioritas:** Must-have untuk MVP  
**Kebutuhan:** Super Admin dapat menambahkan role dan mengatur permission melalui dashboard tanpa mengubah kode untuk kombinasi modul/aksi yang sudah tersedia.

**Kriteria penerimaan awal:**
- Super Admin dapat membuat, mengubah, dan mengelola role.
- Permission diatur berdasarkan modul dan tindakan yang disediakan aplikasi.
- Akun internal dapat diberikan role.
- Penambahan modul atau jenis permission baru di luar kemampuan sistem tetap memerlukan pengembangan kode.
- Aturan penghapusan role yang sedang digunakan dan multi-role per pengguna TBD.

## 11. Kebutuhan Nonfungsional (Awal)

Belum difinalisasi; berikut area yang harus dianalisis pada tahap teknis:

- Keamanan autentikasi dan otorisasi.
- Validasi dan sanitasi input formulir.
- Perlindungan data pelanggan.
- Backup dan pemulihan data.
- Logging aktivitas penting.
- Kinerja website publik dan dashboard.
- Public Desktop dan Public Mobile merupakan dua layout UI terpisah.
- Admin Desktop dan Admin Mobile merupakan dua layout UI terpisah; Admin Mobile installable sebagai PWA pada smartphone.
- Keempat layout berbagi backend dan business logic; bukan empat aplikasi terpisah.
- Aksesibilitas dasar.
- SEO dasar untuk halaman publik.
- Kebijakan privasi dan ketentuan penggunaan.

## 12. Catatan Prioritas

Prioritas Must-have di dokumen ini adalah rekomendasi awal agar MVP dapat menjalankan alur inti. Owner tetap meninjau prioritas final pada sesi scope sebelum pekerjaan pengembangan dimulai.


## 13. Teknologi dan UI Reference

- Backend adalah PHP + Laravel; frontend adalah Vue.js.
- Dashboard Admin wajib PWA.
- Empat layout memiliki sumber HTML terpisah: Public Desktop, Public Mobile, Admin Desktop, Admin Mobile.
- HTML dan aset terkait harus diadaptasi menjadi komponen/layout Vue; bukan dibuat ulang dari awal.
- Gunakan `IMPLEMENTATION-DEFAULTS.md` untuk pilihan teknis/aturan minor yang belum dirinci.
- Gemini fokus mengimplementasikan spesifikasi dan tidak mengajukan pertanyaan dokumentasi berulang.
