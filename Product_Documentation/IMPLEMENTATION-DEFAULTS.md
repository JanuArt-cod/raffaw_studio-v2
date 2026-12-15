# Implementation Defaults — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Default kerja AI Developer; bukan perubahan keputusan bisnis Owner  
> **Tanggal:** 12 Desember 2026

Dokumen ini dibuat agar Gemini tidak terus meminta klarifikasi untuk detail teknis atau aturan operasional yang belum rinci. Gunakan default berikut dan lanjutkan pekerjaan. Jika repository yang tersedia sudah memiliki keputusan/konfigurasi yang valid, pertahankan yang ada.

## 1. Technology Baseline

| Area | Default implementasi | Aturan |
|---|---|---|
| Backend | PHP + Laravel | Keputusan Owner; jangan menawarkan framework backend lain |
| Frontend | Vue.js (Vue 3) | Keputusan Owner; pertahankan versi existing bila project sudah berjalan dan kompatibel |
| Integrasi Laravel–Vue | Inertia.js | Default paling sederhana untuk satu codebase Laravel + Vue; gunakan alternatif hanya bila repository existing menuntutnya |
| Build assets | Laravel Vite integration | Gunakan konfigurasi yang kompatibel dengan versi project |
| Arsitektur | Modular Monolith | Satu aplikasi dan satu business logic terpusat |
| Database | MySQL sebagai default awal | Pertahankan database yang sudah dikonfigurasi jika valid; konfigurasi melalui environment, jangan hardcode kredensial |
| Autentikasi | Laravel session authentication | Admin internal saja; tidak ada login pelanggan |
| RBAC | Role/permission berbasis database | Gunakan package Laravel yang terawat dan kompatibel jika tersedia; jika tidak, implementasi relasi role-permission yang sederhana dan diuji |
| PDF | Library PDF yang kompatibel dengan Laravel | Default untuk quotation sederhana: Dompdf atau alternatif setara yang kompatibel; AI memilih berdasarkan dukungan versi |
| Media | Laravel Filesystem | Local public storage untuk MVP; abstraksikan agar dapat dipindah ke object storage kelak |
| PWA | Manifest + service worker melalui integrasi Vite/Laravel yang terawat | Scope Admin; online-first; cache aset statis saja |
| Hosting | VPS Linux sebagai target default | Provider belum ditentukan; jangan melakukan deployment tanpa instruksi Owner |

### Aturan versi dependency

Gunakan versi stabil yang saling kompatibel pada saat project diinisialisasi. Periksa constraint Laravel, Vue, Inertia, PHP, Node, dan package sebelum memasang dependency. Jangan menggunakan versi tidak kompatibel hanya karena contoh tutorial. Kunci dependency melalui lockfile.

## 2. Strategi Layout dan Routing

- Route publik dan route Admin dikelompokkan terpisah.
- Prefix Admin default `/admin` kecuali project existing memiliki konvensi yang setara.
- Empat layout Vue harus eksplisit: Public Desktop, Public Mobile, Admin Desktop, Admin Mobile.
- URL dan sumber data tetap satu; layout dipilih berdasarkan viewport/perangkat.
- Breakpoint diturunkan dari pemeriksaan HTML sumber. Jika tidak tercantum, gunakan breakpoint awal 768px sebagai default sementara dan catat.
- Layout desktop/mobile dapat memakai komponen presentasi berbeda; business logic, validasi, authorization, dan endpoint tidak boleh diduplikasi.

## 3. Default PWA

- PWA hanya untuk Dashboard Admin.
- `start_url` mengarah ke halaman login/dashboard Admin sesuai status autentikasi.
- `scope` dibatasi ke area Admin jika struktur route memungkinkan.
- `display` menggunakan standalone.
- Cache hanya aset statis aplikasi yang aman dan berversi.
- Jangan cache halaman privat, response API sensitif, session, atau data pelanggan/transaksi.
- Baseline membutuhkan koneksi internet untuk membaca/menulis data operasional.
- Offline write/sync dan push notification tidak dibuat pada MVP.
- Pastikan manifest, service worker, ikon monochrome, install flow, update flow, login, dan logout diuji.

## 4. Default Aturan Operasional yang Belum Dirinci

Aturan berikut merupakan default implementasi sementara untuk menghindari pertanyaan berulang. Catat penerapannya; jangan mengubah keputusan yang sudah ada.

### 4.1 Inquiry

- Status: Baru, Ditinjau, Dihubungi, Menunggu Pelanggan, Menjadi Pesanan, Ditutup.
- Inquiry baru selalu masuk sebagai `Baru`.
- Perubahan status oleh Admin yang berwenang dicatat dalam history (aktor, status lama/baru, waktu, catatan opsional).
- Saat Order berhasil dibuat dari Inquiry atau hasil konversi Quotation, status Inquiry otomatis menjadi `Menjadi Pesanan`.
- `Menjadi Pesanan` dan `Ditutup` dianggap status akhir untuk alur normal. Jika perlu dibuka kembali, hanya Super Admin dapat melakukannya dengan alasan tercatat.
- Alasan penutupan boleh berupa catatan teks; tidak perlu master data alasan khusus pada MVP.

### 4.2 Quotation

- Status default: Draft, Dikirim, Disetujui, Ditolak, Kedaluwarsa, Dibatalkan.
- Quotation dibuat dari Inquiry; jangan membuat quotation tanpa inquiry pada baseline.
- Draft dapat diedit. Setelah dikirim, perubahan substansial dibuat sebagai revisi baru agar nilai yang telah dikirim tetap dapat ditelusuri.
- Field `valid_until` opsional dengan default masa berlaku 14 hari bila Owner belum memasukkan ketentuan lain.
- Diskon, pajak, tanda tangan digital, dan multi-termin tidak menjadi kewajiban baseline; jangan menambahnya kecuali dibutuhkan oleh UI/ref requirements yang sudah ada.
- PDF memuat identitas Raffaw Studio dari site settings, data pelanggan, nomor/tanggal quotation, rincian item, subtotal/total, masa berlaku bila ada, dan catatan.

### 4.3 Order

- Status default: Baru, Dikonfirmasi, Diproses, Selesai, Dibatalkan.
- Status umum Order tidak menggantikan workflow stage khusus layanan; keduanya harus dibedakan.
- Setiap Order wajib punya Inquiry sumber; `quotation_id` nullable/opsional.
- Order dibuat dari Inquiry atau dari Quotation berstatus Disetujui.
- Status Inquiry otomatis menjadi Menjadi Pesanan setelah Order berhasil dibuat.
- Order perpanjangan adalah Order baru dengan `previous_order_id` mengacu ke Order sebelumnya.

### 4.4 Pembayaran

- Jenis pembayaran: DP, Cicilan, Pelunasan.
- Metode pembayaran disimpan sebagai pilihan konfigurasi/teks yang dapat dikelola; nilai awal yang dapat digunakan: Transfer Bank, Tunai, QRIS, Lainnya.
- Bukti pembayaran file tidak wajib pada MVP; simpan nominal, tanggal, metode, jenis, dan catatan. Jangan unggah bukti ke server kecuali Owner memutuskan kemudian.
- Nominal harus lebih besar dari nol dan tidak boleh melebihi sisa tagihan.
- Pembayaran yang telah diverifikasi Admin dianggap tercatat; edit/hapus dibatasi permission dan wajib tercatat dalam audit log.
- Refund dan saldo lebih bayar tidak didukung.

### 4.5 Pelanggan

- Nama PIC, WhatsApp, dan jenis pelanggan wajib; email/alamat opsional; nama institusi wajib untuk pelanggan institusi.
- Normalisasi nomor telepon untuk pencarian kandidat; jangan auto-merge.
- Admin memilih hubungkan ke pelanggan lama atau buat pelanggan baru.
- Satu user kontak dapat mewakili institusi; jangan memaksa deduplikasi hanya dari nama.

### 4.6 Form dan Snapshot

- Pertanyaan form yang berubah tidak boleh mengubah jawaban Inquiry lama.
- Simpan snapshot label, tipe field, dan opsi yang relevan bersama jawaban saat submit.
- Field Google Drive khusus ditampilkan hanya jika layanan mengaktifkannya.
- URL Drive harus divalidasi dan hanya diterima dalam format HTTPS dari Google Drive/Docs yang wajar.

### 4.7 Workflow

- Setiap layanan mempunyai workflow sendiri.
- Workflow baru diterbitkan sebagai versi baru; Order existing menggunakan versi lama.
- Urutan tahap pada saat Order dibuat disalin/diikat sebagai snapshot Order.
- Perubahan tahapan tidak mengubah history Order yang berjalan.

### 4.8 Produk Digital

- Gunakan satu tautan pembelian utama per produk pada implementasi awal jika HTML/fitur tidak menunjukkan paket berbeda.
- Struktur data boleh disiapkan agar opsi/paket tambahan dapat ditambahkan kelak, tetapi jangan membangun checkout internal.

### 4.9 Site Content

- Kontak, profil singkat, logo, dan tautan sosial harus berasal dari pengaturan yang dapat diedit, bukan hardcode.
- Bila konten resmi belum tersedia, tampilkan placeholder yang jelas pada lingkungan development; jangan mempublikasikan placeholder sebagai konten final.

## 5. Default Keamanan dan Kualitas

- Backend Laravel menjadi sumber otorisasi final.
- Gunakan CSRF protection, validation, escaping, rate limiting formulir publik, dan validasi URL eksternal.
- Lindungi akun Super Admin utama.
- Catat perubahan penting pada role/permission, quotation, order, workflow, dan payment.
- Jangan log password, token, secret, atau data sensitif.
- Buat automated test untuk alur transaksi/authorization yang kritis.

## 6. Kapan AI Boleh Bertanya?

Jangan bertanya untuk detail yang dapat diputuskan dengan default di atas. Jangan membuat daftar open questions kepada Owner pada setiap task.

Hanya hentikan dan minta keputusan jika:
- tindakan akan menghapus/menimpa data atau file yang tidak dapat dipulihkan;
- tindakan menyentuh production/deployment atau kredensial rahasia;
- terdapat biaya eksternal atau pembelian layanan;
- ada dua instruksi Owner yang bertentangan dan tidak dapat diselesaikan dengan urutan prioritas dokumentasi;
- file penting tidak tersedia sehingga task yang diminta benar-benar tidak dapat dilakukan.

Untuk kondisi lain: pilih default paling aman, tulis asumsi ke `PROGRESS.md`, dan lanjutkan.


## 7. Default Ukuran dan Ritme Implementasi

- Satu batch berisi satu tujuan teknis yang jelas.
- Target umum maksimal 3–5 file aplikasi terkait per batch; bila melebihi, pecah pekerjaan.
- Maksimal 1–3 perintah terminal dalam satu batch.
- Kerjakan dan verifikasi perubahan sebelum memulai batch berikutnya.
- Jangan menggabungkan beberapa halaman, empat layout, konfigurasi PWA, dan business modules dalam satu tugas besar.
- Jika tidak ada akses tulis, berikan instruksi/kode per batch dengan path file yang jelas; jangan mengirim seluruh project sebagai satu dump.
- Setelah batch selesai, perbarui `PROGRESS.md`, tampilkan hasil test, dan sediakan instruksi `LANJUT` yang menyebut batch berikutnya.
- Jangan bertanya untuk detail kecil yang dapat diatasi melalui default dokumen ini.
