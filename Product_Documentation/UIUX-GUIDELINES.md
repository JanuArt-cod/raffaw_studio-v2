# UI/UX Guidelines — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Empat sumber layout HTML tersedia menurut Owner; siap dianalisis dan diintegrasikan  
> **Design source:** HTML hasil Google Stitch  
> **Visual identity:** Black, white, grayscale only  
> **Tanggal:** 12 Desember 2026

## 1. Prinsip Utama

Google Stitch digunakan untuk menghasilkan desain UI. Empat layout desain Raffaw Studio **sudah tersedia dalam bentuk HTML**. HTML tersebut adalah sumber referensi visual dan struktur untuk implementasi, bukan alasan untuk membuat desain ulang dari nol.

AI Developer wajib mencari, membaca, dan memetakan file HTML beserta seluruh aset terkait. Setelah itu, pindahkan/adaptasi tampilan ke komponen Vue dengan menjaga fidelitas desain.

## 2. Empat Layout Terpisah

| ID | Layout | Perangkat | PWA |
|---|---|---|---|
| LAY-01 | Public Desktop | Desktop/laptop | Tidak diwajibkan |
| LAY-02 | Public Mobile | Smartphone | Tidak diwajibkan |
| LAY-03 | Admin Desktop | Desktop/laptop | Area Admin yang sama; layout desktop khusus |
| LAY-04 | Admin Mobile | Smartphone | Ya, PWA installable |

Keempat layout bukan satu layout responsif yang sekadar mengecil. Struktur, navigasi, hierarki, dan interaksi dapat berbeda. Namun, data, backend, validasi, permission, serta business logic tetap satu.

## 3. Identitas Visual

- Gunakan hitam, putih, dan grayscale saja.
- Jangan menambahkan warna kromatik tanpa keputusan baru Owner.
- Prioritaskan kesetiaan terhadap warna, tipografi, spacing, border, radius, ikon, komposisi, gambar, dan hierarki yang tampak dalam HTML sumber.
- Jangan mengganti desain dengan template admin/agency generik.
- Jangan menambahkan gradient atau aksen warna yang tidak ada dalam referensi.

## 4. HTML Source Handoff

Sumber HTML dan aset dapat ditempatkan dengan struktur seperti berikut (nama aktual boleh berbeda):

```text
design-reference/
├── public-desktop/
│   ├── index.html
│   └── assets/
├── public-mobile/
│   ├── index.html
│   └── assets/
├── admin-desktop/
│   ├── index.html
│   └── assets/
└── admin-mobile/
    ├── index.html
    └── assets/
```

Gemini harus menelusuri repository/workspace untuk menemukan file HTML dan aset, termasuk CSS, JavaScript, gambar, ikon, font, dan library lokal. Jangan menganggap contoh folder ini sebagai path wajib jika berkas ada di lokasi lain.

### Aturan penggunaan HTML

1. Jangan menghapus atau menimpa HTML sumber.
2. Jangan hanya membungkus seluruh HTML dengan iframe atau `v-html` untuk menghindari implementasi Vue.
3. Jangan menyalin script demo yang tidak aman atau tidak relevan tanpa pemeriksaan.
4. Konversi markup menjadi komponen Vue yang rapi dan maintainable.
5. Gunakan komponen bersama hanya untuk elemen yang memang memiliki tampilan/perilaku sama.
6. Pertahankan empat layout utama yang terpisah.
7. Pertahankan asset path atau salin aset ke lokasi aplikasi dengan pemetaan yang jelas.
8. Bila sebuah interaksi dalam HTML masih berupa demo, implementasikan sebagai interaksi nyata sesuai spesifikasi fitur ketika modul terkait dibuat.
9. Jangan menganggap nama, harga, testimoni, atau data dummy di HTML sebagai data bisnis resmi.
10. Sebelum mengubah detail visual, bandingkan hasil Vue dengan HTML sumber.

## 5. Pemetaan Layout ke Struktur Vue

Gunakan nama eksplisit atau padanannya sesuai konvensi project:

- `PublicDesktopLayout.vue`
- `PublicMobileLayout.vue`
- `AdminDesktopLayout.vue`
- `AdminMobileLayout.vue`

Page components dipisahkan dari layout. Business logic tidak boleh diletakkan berulang pada masing-masing layout. Pemilihan layout dilakukan berdasarkan viewport dengan mempertahankan satu route/data source. Breakpoint ditentukan dari ukuran/layout HTML; jika tidak tersedia, gunakan default teknis sementara dan catat.

## 6. PWA Admin

- Hanya area Admin yang menjadi PWA pada MVP.
- Admin Mobile adalah pengalaman installable utama untuk smartphone.
- Admin Desktop tetap tersedia pada browser desktop dalam aplikasi Admin yang sama.
- Manifest, ikon, start URL, scope, dan service worker harus menunjuk area Admin secara aman.
- Gunakan cache untuk aset statis aplikasi saja pada baseline MVP.
- Jangan cache data pelanggan, Inquiry, Quotation, Order, Payment, halaman privat, atau respons autentikasi sebagai cache publik.
- Offline editing, sinkronisasi offline, dan push notification belum termasuk baseline.

## 7. Daftar Screen yang Harus Dipetakan

Gunakan screen yang benar-benar terdapat dalam empat HTML sumber. Jika satu layout mempunyai beberapa halaman, inventarisasi setiap halaman. Cakupan produk yang perlu dipetakan meliputi:

### Public Desktop dan Public Mobile

- Beranda.
- Profil/About.
- Katalog layanan.
- Detail layanan.
- Formulir pengajuan dinamis.
- Konfirmasi pengajuan.
- Portofolio dan detail.
- Katalog produk digital dan detail.
- Kontak/konsultasi.

### Admin Desktop dan Admin Mobile

- Login.
- Dashboard.
- Inquiry list/detail/status.
- Customer list/detail.
- Service dan pricing management.
- Dynamic form builder.
- Portfolio management.
- Digital product management.
- Quotation list/create/detail/PDF.
- Order list/detail.
- Workflow management/progress.
- Payment recording/history.
- User, role, permission, settings.

Jika ada screen fungsional yang belum tergambar di HTML, buat implementasi tambahan dengan mengikuti komponen dan pola visual dari layout terkait. Jangan berhenti untuk bertanya; catat gap ke `PROGRESS.md` dan gunakan pola terdekat dari desain sumber.

## 8. Pemeriksaan Fidelitas Visual

Setiap halaman yang dikonversi ke Vue perlu diperiksa terhadap HTML sumber pada viewport yang sama:

- struktur dan proporsi layout;
- ukuran dan hierarchy typography;
- spacing dan alignment;
- warna monochrome;
- card, button, form, table, navigation;
- ikon dan gambar;
- perilaku menu dan interaksi dasar;
- tampilan pada viewport desktop/mobile yang sesuai.

## 9. Kriteria Penerimaan UI

- Keempat layout tersedia sebagai layout terpisah.
- Admin Mobile dapat dijalankan dalam PWA dan nyaman digunakan melalui smartphone.
- Public Mobile bukan hasil mengecilkan Public Desktop.
- Admin Mobile bukan hasil mengecilkan Admin Desktop.
- Visual hasil Vue konsisten dengan HTML sumber.
- Semua konten menggunakan Bahasa Indonesia kecuali nama teknologi/brand.
- Tidak ada data bisnis resmi yang direkayasa.
- Komponen interaktif yang ditampilkan memiliki perilaku yang sesuai; tidak ada tombol dekoratif tanpa aksi pada fitur yang telah diimplementasikan.
