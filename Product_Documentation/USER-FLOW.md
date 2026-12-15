# User Flow — Raffaw Studio

> **Versi:** 0.5  
> **Status:** Baseline implementasi berdasarkan keputusan produk v0.7

## 1. Aktor Sistem

| Aktor | Peran |
|---|---|
| Pengunjung | Mengakses website publik dan mencari informasi. |
| Calon pelanggan | Memilih satu layanan dan mengirim formulir permintaan. |
| Pelanggan | Berkomunikasi dengan Admin; tidak memiliki akun website pada MVP. |
| Admin/Staf | Menangani permintaan dan pekerjaan sesuai permission. |
| Super Admin/Owner | Memiliki akses penuh dan mengatur sistem. |

## 2. Alur Menjelajahi Website

1. Pengunjung membuka website Raffaw Studio.
2. Pengunjung mengenal profil dan lini bisnis.
3. Pengunjung dapat membuka halaman layanan, portofolio, atau katalog produk digital.
4. Jika membutuhkan layanan, pengunjung membuka detail layanan.
5. Jika tertarik pada produk digital, pengunjung membuka detail produk dan dapat diarahkan ke platform pembelian eksternal.

## 3. Alur Pengajuan Layanan

1. Calon pelanggan memilih **satu jenis layanan**.
2. Sistem menampilkan formulir layanan yang sesuai.
3. Formulir menampilkan informasi dasar pelanggan dan pertanyaan tambahan yang dikonfigurasi untuk layanan tersebut.
4. Calon pelanggan mengisi data yang diwajibkan.
5. Jika layanan mengaktifkan kolom Google Drive, calon pelanggan dapat mengisi tautan tersebut. Petunjuk pengiriman file melalui email juga tersedia.
6. Calon pelanggan mengirim formulir.
7. Sistem memvalidasi isian.
8. Jika valid, sistem menyimpan permintaan. Sistem mencari kandidat pelanggan berdasarkan WhatsApp/email, tetapi tidak menggabungkan otomatis. Admin mengonfirmasi apakah Inquiry ditautkan ke profil lama atau dibuatkan profil baru.
9. Sistem membuat nomor referensi dan menampilkan konfirmasi berhasil.
10. Permintaan baru terlihat pada dashboard Admin.
11. Pelanggan melanjutkan komunikasi melalui WhatsApp atau email.

**Batasan:** nomor referensi pada MVP berfungsi sebagai bukti pengajuan, bukan akses untuk melihat status. Pelanggan tidak memiliki akun dan tidak dapat melakukan pelacakan mandiri.

## 4. Alur Penanganan Permintaan oleh Admin

1. Admin login ke dashboard.
2. Admin melihat daftar permintaan baru.
3. Admin membuka detail permintaan, termasuk informasi pelanggan, jenis layanan, jawaban formulir, dan tautan Google Drive bila tersedia.
4. Admin menghubungi pelanggan melalui kanal komunikasi yang tersedia.
5. Admin memperbarui status Inquiry dengan salah satu status yang disepakati: **Baru**, **Ditinjau**, **Dihubungi**, **Menunggu Pelanggan**, **Menjadi Pesanan**, atau **Ditutup**. Status Menjadi Pesanan digunakan setelah Order dibuat dari Inquiry atau dari Quotation yang terkait. Aturan transisi yang sah, kemungkinan lompatan status, dan alasan penutupan masih perlu dirinci.
6. Jika permintaan membutuhkan penawaran, Admin membuat quotation.

## 5. Alur Penggunaan Dashboard Admin melalui PWA

1. Owner atau staf membuka PWA Raffaw Studio dari ikon aplikasi di home screen smartphone atau melalui browser.
2. Pengguna melakukan login internal.
3. Dashboard menampilkan ringkasan dan permintaan baru sesuai permission pengguna.
4. Pengguna membuka modul yang diperlukan, seperti Inquiry, pelanggan, Order, workflow, atau pembayaran.
5. Pengguna melakukan tindakan melalui antarmuka mobile-first.
6. Sistem memvalidasi dan mengotorisasi setiap tindakan di server.

PWA Admin berorientasi online pada MVP. Offline data, sinkronisasi perubahan, dan push notification tidak termasuk baseline; lihat IMPLEMENTATION-DEFAULTS.md.

## 6. Alur Quotation

1. Admin membuka permintaan pelanggan.
2. Jika diperlukan, Admin membuat quotation untuk kebutuhan tersebut. Untuk pekerjaan yang tidak memerlukan quotation, Admin dapat membuat Order langsung dari Inquiry.
3. Admin mengisi rincian pekerjaan, kuantitas bila relevan, harga, dan catatan.
4. Sistem membuat nomor quotation dan menghitung total berdasarkan item yang dimasukkan.
5. Admin menyimpan quotation dan menghasilkan PDF.
6. Admin mengirim PDF kepada pelanggan melalui kanal komunikasi yang disepakati, misalnya WhatsApp atau email.
7. Pelanggan membahas atau menyetujui/menolak penawaran di luar sistem pada MVP.
8. Admin memperbarui status quotation berdasarkan konfirmasi pelanggan.
9. Jika pelanggan menyetujui, Admin melakukan tindakan **Konversi ke Pesanan**. Satu Quotation yang disetujui dapat menjadi sumber Order sesuai aturan konversi yang akan difinalisasi.

Rincian status dan aturan quotation masih perlu difinalisasi. Sistem tidak melakukan persetujuan otomatis atas nama pelanggan.

## 7. Alur Pesanan dan Pengerjaan

1. Admin membuat Order langsung dari Inquiry atau mengonversi Quotation yang telah disetujui menjadi Order.
2. Setiap Order wajib memiliki Inquiry sumber. `quotation_id` diisi bila Order berasal dari Quotation yang sudah disetujui; Quotation dibuat dari Inquiry.
3. Order menggunakan versi workflow khusus untuk layanan tersebut yang aktif saat Order dibuat. Perubahan workflow yang diterbitkan kemudian hanya berlaku untuk Order baru.
4. Admin/staf yang memiliki permission memperbarui tahap pengerjaan.
5. Riwayat perubahan status perlu tersedia untuk membantu penelusuran operasional; detail audit log masih TBD.
6. Setelah seluruh tahapan pekerjaan selesai, Admin menandai pesanan selesai.
7. Informasi perkembangan disampaikan kepada pelanggan melalui WhatsApp/email, bukan melalui portal pelacakan pelanggan.
8. Untuk layanan berulang, Order dapat mencatat tanggal mulai, tanggal berakhir, dan tanggal perpanjangan berikutnya. Setiap perpanjangan dibuat sebagai Order baru yang merujuk Order sebelumnya.

Contoh kategori workflow:

- Percetakan: konfirmasi spesifikasi, proses produksi, pemeriksaan, siap diserahkan, selesai.
- Desain grafis: brief, proses desain, review, revisi, persetujuan, finalisasi.
- Pengembangan sistem: konsultasi, analisis, kesepakatan, pengembangan, pengujian, serah terima.

Contoh di atas hanya ilustrasi. Tahapan resmi setiap layanan akan disusun dan dikonfigurasi kemudian.

## 8. Alur Pencatatan Pembayaran

1. Admin membuka pesanan.
2. Admin mencatat pembayaran yang telah diterima.
3. Admin mengisi tanggal, nominal, metode, dan jenis pembayaran (misalnya DP, cicilan, pelunasan).
4. Sistem menghitung total pembayaran yang tercatat.
5. Sistem menghitung sisa pembayaran berdasarkan nilai pesanan.
6. Sistem menolak nominal pembayaran yang melebihi sisa tagihan.
7. Sistem menampilkan status pembayaran: Belum Dibayar, Dibayar Sebagian, atau Lunas.

Pembayaran dilakukan di luar website. Admin hanya mencatat pembayaran setelah memverifikasi penerimaan uang. Integrasi rekening/payment gateway tidak termasuk MVP.

## 9. Alur Pembelian Produk Digital

1. Pengunjung membuka katalog produk digital.
2. Pengunjung membuka detail produk.
3. Pengunjung membaca deskripsi, fitur, harga/paket yang tersedia, dan informasi relevan.
4. Pengunjung menekan tombol pembelian.
5. Website membuka tautan eksternal yang dikonfigurasi untuk produk tersebut (misalnya Lynk.id atau marketplace lain).
6. Transaksi berlanjut pada platform eksternal.

Website Raffaw Studio tidak membuat pesanan internal atau mencatat pembayaran eksternal secara otomatis pada MVP.

## 10. Alur Pengelolaan Role

1. Super Admin/Owner login.
2. Super Admin membuka pengaturan pengguna dan role.
3. Super Admin membuat role baru atau memilih role yang sudah ada.
4. Super Admin menentukan permission berdasarkan modul dan tindakan yang memang disediakan aplikasi.
5. Super Admin menetapkan role kepada akun staf.
6. Pengguna mendapatkan akses sesuai permission.

Super Admin memiliki akses penuh. Penghapusan atau penurunan hak akses Super Admin utama harus dilindungi. Mekanisme perlindungan teknisnya perlu dirinci pada desain teknis.

## 11. Alur yang Belum Ditentukan

- Aturan transisi status Inquiry dan alasan penutupan; daftar status Inquiry telah disepakati.
- Status final quotation, order, dan pembayaran beserta transisinya.
- Quotation tanpa Inquiry tidak digunakan pada baseline implementasi.
- Aturan pembatalan, revisi, pengembalian dana, dan pekerjaan tambahan.
- Peran staf yang dapat mengubah status atau mencatat pembayaran.
- Cara menyimpan dan mengakses bukti pembayaran (bila diperlukan).
- Detail status, penanggung jawab, tenggat, dan aturan perpindahan tahapan workflow.


## 7. Teknologi dan Layout UI

Empat layout UI tersedia dalam HTML dan diimplementasikan dengan Vue.js: Public Desktop, Public Mobile, Admin Desktop, dan Admin Mobile. Area Admin menggunakan PWA. Empat layout tetap memakai flow, data, dan business logic yang sama.
