# Product Decisions — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Catatan keputusan yang telah disepakati  
> **Pemilik keputusan:** Owner Raffaw Studio  
> **Tanggal pembaruan:** 12 Desember 2026

Gunakan dokumen ini sebagai sumber ringkas untuk keputusan produk. Perubahan keputusan harus dicatat, bukan dilakukan diam-diam oleh AI Developer.

| ID | Area | Keputusan | Status |
|---|---|---|---|
| DEC-001 | Jenis proyek | Raffaw Studio adalah proyek baru (new product). | DISEPAKATI |
| DEC-002 | Target pasar | Individu, UMKM, sekolah/institusi pendidikan, perusahaan, dan organisasi. | DISEPAKATI |
| DEC-003 | Positioning | Creative & Digital Solutions Studio. | DISEPAKATI |
| DEC-004 | Value proposition | One Stop Creative & Digital Solutions. | DISEPAKATI |
| DEC-005 | Tujuan website | Satu website terpadu: company profile, layanan, portofolio, katalog produk digital, dan pengajuan layanan. | DISEPAKATI |
| DEC-006 | Lini bisnis | Jasa percetakan, desain grafis, pengelolaan/pengembangan sistem, dan produk digital siap pakai. | DISEPAKATI |
| DEC-007 | Model bisnis | Kombinasi custom services, ready-to-use products, dan recurring services. | DISEPAKATI |
| DEC-008 | Jalur order layanan | Form website, data disimpan dan tampil di dashboard, komunikasi dilanjutkan melalui WhatsApp/email. | DISEPAKATI |
| DEC-009 | Nomor referensi | Setiap pengajuan yang berhasil mendapat nomor referensi. | DISEPAKATI |
| DEC-010 | Akun pelanggan | Tidak ada akun pelanggan pada MVP. | DISEPAKATI |
| DEC-011 | Pelacakan mandiri | Tidak ada pelacakan status mandiri menggunakan nomor referensi pada MVP. | DISEPAKATI |
| DEC-012 | File pelanggan | Tidak ada upload file ke server. Gunakan tautan Google Drive atau pengiriman email. | DISEPAKATI |
| DEC-013 | Notifikasi | Permintaan baru cukup tampil pada dashboard Admin; notifikasi email otomatis belum diperlukan. | DISEPAKATI |
| DEC-014 | Jenis pengajuan | Satu pengajuan hanya untuk satu jenis layanan. | DISEPAKATI |
| DEC-015 | Formulir layanan | Formulir dinamis sesuai layanan; pertanyaan tambahan dapat diatur melalui dashboard. | DISEPAKATI |
| DEC-016 | Tipe pertanyaan | Teks pendek, teks panjang, angka, dropdown, pilihan satu jawaban, pilihan beberapa jawaban, dan tanggal. | DISEPAKATI |
| DEC-017 | Database pelanggan | Satu database pelanggan terpusat untuk seluruh lini layanan. | DISEPAKATI |
| DEC-018 | Tipe harga | Harga tetap, harga mulai dari, dan harga konsultasi; harga dapat disembunyikan bila diperlukan. | DISEPAKATI |
| DEC-019 | Workflow | Workflow dapat berbeda berdasarkan jenis layanan dan dikonfigurasi melalui dashboard. | DISEPAKATI |
| DEC-020 | Quotation | Quotation sederhana masuk MVP, termasuk nomor penawaran, rincian, perhitungan total, status, dan PDF. | DISEPAKATI |
| DEC-021 | Konversi quotation | Quotation yang telah disetujui pelanggan dapat dikonversi Admin menjadi Order; jalur ini bukan satu-satunya cara membuat Order. | DISEPAKATI |
| DEC-022 | Customer access | Pelanggan berinteraksi tanpa akun; status disampaikan Admin melalui kanal komunikasi. | DISEPAKATI |
| DEC-023 | Pembayaran layanan | Pembayaran dicatat manual di dashboard, termasuk DP, cicilan, dan pelunasan. | DISEPAKATI |
| DEC-024 | Penjualan produk digital | Tombol pembelian mengarahkan ke Lynk.id atau marketplace eksternal yang ditentukan per produk. | DISEPAKATI |
| DEC-025 | Checkout produk digital | Tidak ada checkout internal atau pencatatan transaksi eksternal otomatis pada MVP. | DISEPAKATI |
| DEC-026 | Role utama | Super Admin adalah Owner dan memiliki akses penuh. | DISEPAKATI |
| DEC-027 | Role tambahan | Role dan permission dapat ditambah/diatur melalui dashboard untuk modul dan aksi yang sudah tersedia. | DISEPAKATI |
| DEC-028 | Sumber desain UI | Empat desain layout UI telah tersedia dalam bentuk file HTML hasil Google Stitch dan menjadi sumber referensi visual/struktur untuk implementasi Vue.js. AI Developer tidak boleh membuat ulang desain dari nol. | DISEPAKATI |
| DEC-029 | Identitas visual | Identitas UI menggunakan palet hitam, putih, dan grayscale saja. Detail visual yang sudah tercermin pada empat HTML referensi harus dipertahankan saat implementasi. | DISEPAKATI |
| DEC-030 | Sumber Order | Admin dapat membuat Order langsung dari Inquiry atau mengonversi Quotation yang telah disetujui pelanggan menjadi Order. Setiap Order wajib mencatat Inquiry sumber; quotation bersifat opsional untuk Order yang berasal dari penawaran disetujui. Default implementasi MVP: Quotation dibuat dari Inquiry, tidak dibuat secara standalone; lihat IMPLEMENTATION-DEFAULTS.md. | DISEPAKATI |
| DEC-031 | Workflow per layanan | Setiap layanan memiliki workflow khusus sendiri; workflow tidak menggunakan template bersama lintas layanan pada MVP. | DISEPAKATI |
| DEC-032 | Workflow versioning | Setiap perubahan workflow yang diterbitkan membuat versi baru. Order lama tetap menggunakan versi saat Order dibuat; Order baru menggunakan versi terbaru. | DISEPAKATI |
| DEC-033 | Pembayaran berlebih | Sistem menolak pencatatan pembayaran yang melebihi sisa tagihan. Pengelolaan kelebihan bayar/refund tidak termasuk MVP. | DISEPAKATI |
| DEC-034 | Data masa layanan | Order untuk layanan berulang dapat mencatat tanggal mulai, tanggal berakhir, dan tanggal perpanjangan berikutnya. Tidak ada tagihan/perpanjangan otomatis. | DISEPAKATI |
| DEC-035 | Perpanjangan layanan | Setiap perpanjangan layanan dibuat sebagai Order baru; Order periode sebelumnya tetap menjadi riwayat. | DISEPAKATI |
| DEC-036 | Relasi perpanjangan | Order perpanjangan menyimpan referensi ke Order periode sebelumnya agar riwayat dapat ditelusuri. | DISEPAKATI |
| DEC-037 | Identifikasi pelanggan | Sistem mencari kandidat pelanggan berdasarkan nomor WhatsApp dan email, tetapi Admin harus mengonfirmasi apakah Inquiry ditautkan ke profil lama atau profil baru. | DISEPAKATI |
| DEC-038 | Data dasar pelanggan | Nama pelanggan/PIC, nomor WhatsApp, dan jenis pelanggan wajib; email dan alamat opsional; nama instansi/perusahaan wajib untuk pelanggan institusi. | DISEPAKATI |
| DEC-039 | Tautan Google Drive | Kolom tautan Google Drive khusus dapat diaktifkan/nonaktifkan per layanan. Petunjuk pengiriman melalui email tetap tersedia. Tidak ada upload file ke server. | DISEPAKATI |
| DEC-040 | Status Inquiry | Status Inquiry MVP: Baru, Ditinjau, Dihubungi, Menunggu Pelanggan, Menjadi Pesanan, dan Ditutup. Aturan transisi antarstatus dan alasan penutupan masih perlu dirinci. | DISEPAKATI |
| DEC-041 | Dashboard Admin PWA | Dashboard internal untuk Super Admin dan staf harus berbasis PWA dan installable pada smartphone. Admin Desktop dan Admin Mobile adalah layout terpisah dalam aplikasi Admin yang sama. Website publik memiliki dua layout terpisah dan bukan PWA pada MVP. Dukungan offline penuh dan push notification tidak termasuk baseline MVP. | DISEPAKATI |
| DEC-042 | Empat layout terpisah | Sistem memiliki empat layout UI yang dirancang terpisah: Admin Desktop, Admin Mobile, Public Desktop, dan Public Mobile. Setiap pasangan desktop/mobile bukan satu layout responsif yang sama; struktur navigasi dan penyajian dapat berbeda sesuai konteks perangkat. Konten dan aturan bisnis tetap menggunakan modul/backend yang sama. Admin tetap berbasis PWA; layout Admin Mobile menjadi pengalaman utama untuk penggunaan smartphone. Website publik tidak diwajibkan menjadi PWA. | DISEPAKATI |


| DEC-043 | Backend | Backend menggunakan PHP dengan framework Laravel. | DISEPAKATI |
| DEC-044 | Frontend | Frontend menggunakan Vue.js. Versi mayor mengikuti versi stabil yang kompatibel dengan Laravel dan dependency pada saat setup. | DISEPAKATI |
| DEC-045 | Sumber UI empat layout | Desain Admin Desktop, Admin Mobile, Public Desktop, dan Public Mobile sudah tersedia sebagai HTML. HTML dan aset terkait menjadi acuan utama; implementasi dipindahkan/diadaptasi ke komponen Vue tanpa mengubah desain secara sepihak. | DISEPAKATI |
| DEC-046 | Mode kerja Gemini | Gemini difokuskan sebagai AI Developer. Gemini tidak boleh mengulang discovery atau mengajukan pertanyaan dokumentasi berulang; gunakan default implementasi, catat asumsi, dan lanjut coding kecuali ada blocker nyata atau tindakan berisiko. | DISEPAKATI |
| DEC-047 | PWA Admin | Dashboard internal/Admin adalah PWA. PWA mendukung instalasi dan penggunaan online; data privat tidak boleh dicache sebagai aset publik. Offline penuh dan push notification belum termasuk baseline MVP. | DISEPAKATI |
| DEC-048 | Palet visual | Empat layout menggunakan identitas hitam, putih, dan grayscale; jangan menambahkan warna kromatik tanpa keputusan baru Owner. | DISEPAKATI |

| DEC-049 | Ritme implementasi Gemini | Gemini harus bekerja bertahap dalam batch kecil. Setiap batch memiliki satu tujuan teknis utama, target umum 3–5 file aplikasi terkait, maksimal 1–3 perintah terminal, test/verifikasi, pembaruan PROGRESS.md, dan checkpoint sebelum batch berikutnya. Pekerjaan panjang harus dipecah agar respons tidak terpotong atau memicu error. Gemini tidak boleh menggabungkan banyak modul/layout dalam satu batch. | DISEPAKATI |

## Catatan Interpretasi Penting

1. **Fleksibel tanpa coding tidak berarti aplikasi dapat menciptakan kemampuan baru tanpa pengembangan.** Role, permission, pertanyaan, harga, dan tahapan workflow dapat dikonfigurasi selama komponen dasarnya telah dibangun.
2. **Nomor referensi bukan fitur tracking.** Pelanggan tidak dapat memasukkan nomor tersebut untuk melihat status.
3. **Transaksi produk digital eksternal bukan pesanan internal website.** Website hanya menampilkan katalog dan mengarahkan pembelian.
4. **Pencatatan pembayaran hanya untuk pesanan layanan yang dikelola internal.** Admin mencatat uang yang sudah diterima dan diverifikasi.
5. **Contoh workflow bukan keputusan status final.** Tahapan resmi akan ditentukan saat perincian modul.
6. **Empat HTML hasil Google Stitch adalah sumber desain.** Pertahankan file sumber dan adaptasikan ke komponen Vue; jangan membuat ulang desain dari nol.

## Format Menambah Keputusan

Tambahkan baris baru dengan ID berikutnya, area, keputusan yang jelas, status, dan tanggal bila diperlukan. Jika keputusan lama diubah, catat alasan dan tanggal perubahan pada bagian riwayat perubahan.

## Riwayat Perubahan

| Versi | Tanggal | Keterangan |
|---|---|---|
| 0.1 | 10 Desember 2026 | Kompilasi keputusan discovery awal. |
| 0.3 | 11 Desember 2026 | Menambahkan keputusan Order langsung/dari Quotation, workflow khusus per layanan dan versioning, validasi pembayaran berlebih, masa layanan dan renewal Order, deduplikasi pelanggan oleh Admin, field pelanggan, serta pengaturan tautan Drive per layanan. |
| 0.4 | 11 Desember 2026 | Menetapkan status Inquiry MVP dan kewajiban dashboard internal berbasis PWA mobile-first untuk operasional harian melalui smartphone. |
| 0.5 | 11 Desember 2026 | Menetapkan empat layout UI terpisah: Admin Desktop, Admin Mobile, Public Desktop, dan Public Mobile. |
| 0.6 | 12 Desember 2026 | Menetapkan Laravel + PHP, Vue.js, empat HTML desain sebagai sumber implementasi, PWA Admin, palet hitam-putih, serta mode kerja Gemini tanpa pertanyaan berulang. |
| 0.7 | 12 Desember 2026 | Menambahkan keputusan ritme kerja Gemini secara incremental dalam batch kecil, dengan verifikasi dan checkpoint per bagian. |
