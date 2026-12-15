# Entity Relationship Diagram (ERD) — Raffaw Studio

> **Versi:** 0.3 (conceptual / logical draft)  
> **Status:** USULAN — perlu validasi sebelum migration database  
> **Tanggal:** 12 Desember 2026  
> **Acuan:** `PRD.md`, `SCOPE.md`, `FEATURE-SPECIFICATION.md`, `DECISIONS.md`, `OPEN-QUESTIONS.md`

## 1. Tujuan

Dokumen ini mengidentifikasi entitas dan hubungan data yang dibutuhkan untuk MVP. ERD ini masih konseptual. Nama tabel, tipe data, indeks, constraint, soft delete, dan strategi migration dilengkapi per modul dengan menggunakan Laravel dan default pada IMPLEMENTATION-DEFAULTS.md.

**Jangan langsung membuat seluruh migration bisnis hanya dari dokumen ini.** Gunakan `IMPLEMENTATION-DEFAULTS.md` untuk default operasional. Fondasi aplikasi dapat dikoding terlebih dahulu; migration tiap domain dibuat ketika modul tersebut dikerjakan, dengan constraint dan snapshot yang diperlukan.

## 2. Prinsip Pemodelan

- Satu profil pelanggan terpusat dapat memiliki banyak inquiry dan order.
- Satu inquiry mewakili tepat satu layanan.
- Jawaban tambahan formulir disimpan terpisah dari definisi pertanyaannya.
- Quotation menyimpan snapshot rincian dan harga yang ditawarkan, agar perubahan harga layanan tidak mengubah penawaran lama.
- Order dibuat Admin langsung dari Inquiry atau dari Quotation yang telah disetujui. Setiap Order wajib memiliki Inquiry sumber; `quotation_id` bersifat opsional.
- Satu order dapat memiliki banyak catatan pembayaran.
- Setiap layanan memiliki workflow khusus. Perubahan workflow menghasilkan versi baru; setiap Order menyimpan referensi ke versi yang dipakai saat dibuat.
- RBAC menggunakan entitas role dan permission yang dapat dikelola.

## 3. ERD Konseptual

```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : assigned
    ROLES ||--o{ USER_ROLES : contains
    ROLES ||--o{ ROLE_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included

    SERVICE_CATEGORIES ||--o{ SERVICES : groups
    SERVICES ||--o{ SERVICE_PRICING : has
    SERVICES ||--o{ SERVICE_FORM_FIELDS : defines
    SERVICE_FORM_FIELDS ||--o{ FORM_FIELD_OPTIONS : offers

    CUSTOMERS ||--o{ INQUIRIES : submits
    SERVICES ||--o{ INQUIRIES : requested
    INQUIRIES ||--o{ INQUIRY_ANSWERS : contains
    SERVICE_FORM_FIELDS ||--o{ INQUIRY_ANSWERS : answered_by
    INQUIRIES ||--o{ INQUIRY_STATUS_HISTORY : tracks
    USERS ||--o{ INQUIRY_STATUS_HISTORY : changes

    CUSTOMERS ||--o{ QUOTATIONS : receives
    INQUIRIES ||--o{ QUOTATIONS : basis_for
    QUOTATIONS ||--o{ QUOTATION_ITEMS : includes
    INQUIRIES ||--o{ ORDERS : required_source
    QUOTATIONS o|--o| ORDERS : optional_conversion_source
    ORDERS ||--o{ ORDERS : renewal_chain
    CUSTOMERS ||--o{ ORDERS : owns
    SERVICES ||--o{ ORDERS : concerns

    SERVICES ||--o{ WORKFLOW_DEFINITIONS : uses
    WORKFLOW_DEFINITIONS ||--o{ WORKFLOW_STAGES : contains
    WORKFLOW_DEFINITIONS ||--o{ ORDERS : selected_for
    ORDERS ||--o{ ORDER_STAGE_HISTORY : progresses
    WORKFLOW_STAGES ||--o{ ORDER_STAGE_HISTORY : records
    USERS ||--o{ ORDER_STAGE_HISTORY : updates

    ORDERS ||--o{ ORDER_PAYMENTS : receives
    USERS ||--o{ ORDER_PAYMENTS : records

    PORTFOLIO_ITEMS ||--o{ PORTFOLIO_MEDIA : has
    DIGITAL_PRODUCTS ||--o{ DIGITAL_PRODUCT_FEATURES : describes
    DIGITAL_PRODUCTS ||--o{ DIGITAL_PRODUCT_LINKS : directs_to

    USERS ||--o{ AUDIT_LOGS : performs
```

> ERD ini memperlihatkan relasi konseptual. Hubungan opsional/mandatory, penghapusan data, dan beberapa kardinalitas masih harus divalidasi.

## 4. Katalog Entitas

### 4.1 Identitas dan Akses

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `users` | Akun Owner dan staf | id, name, email/username, password_hash, status, is_super_admin |
| `roles` | Role yang dapat dibuat/diubah melalui dashboard | id, name, slug, description, is_system_role |
| `permissions` | Daftar aksi yang tersedia di aplikasi | id, module, action, name |
| `user_roles` | Relasi pengguna dengan role | user_id, role_id |
| `role_permissions` | Relasi role dengan permission | role_id, permission_id |

**Catatan:** tabel pivot `user_roles` mendukung satu pengguna memiliki beberapa role. Apakah kebutuhan multi-role benar-benar diperlukan masih TBD. Untuk Super Admin, role sistem awal harus dilindungi dari penghapusan/perubahan berbahaya.

### 4.2 Katalog Layanan, Harga, dan Formulir

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `service_categories` | Kelompok layanan | id, name, slug, description, sort_order, is_active |
| `services` | Layanan individual | id, category_id, name, slug, description, pricing_mode, show_drive_link_field, is_active |
| `service_pricing` | Nilai atau paket harga layanan | id, service_id, label, amount, currency, is_active, sort_order |
| `service_form_fields` | Pertanyaan tambahan untuk satu layanan | id, service_id, label, field_type, is_required, sort_order, is_active |
| `form_field_options` | Pilihan untuk dropdown/radio/checkbox | id, field_id, label, value, sort_order |

`pricing_mode` mendukung `fixed`, `starting_from`, dan `consultation`. Apakah sebuah layanan boleh memiliki banyak paket harga belum diputuskan. Struktur `service_pricing` memberi ruang untuk paket jika memang diperlukan; jangan tampilkan paket yang belum dikonfigurasi.

Tipe `field_type` sesuai kesepakatan saat ini: `short_text`, `long_text`, `number`, `dropdown`, `single_choice`, `multiple_choice`, dan `date`.

### 4.3 Pelanggan dan Inquiry

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `customers` | Profil pelanggan terpusat | id, customer_type, name, organization_name, whatsapp, email, address, status |
| `inquiries` | Satu permintaan untuk satu layanan | id, reference_number, customer_id, service_id, status, message, drive_url, created_at |
| `inquiry_answers` | Jawaban pertanyaan dinamis | id, inquiry_id, field_id, answer_value |
| `inquiry_status_history` | Riwayat perubahan status permintaan | id, inquiry_id, old_status, new_status, note, changed_by, changed_at |

Sistem mencari kandidat pelanggan berdasarkan nomor WhatsApp dan email, tetapi tidak menggabungkan otomatis. Admin memilih untuk menautkan Inquiry ke pelanggan lama atau membuat profil baru.

Kolom `drive_url` merupakan atribut Inquiry opsional. Layanan memiliki konfigurasi `show_drive_link_field` untuk menampilkan atau menyembunyikan kolom tautan pada formulir. Petunjuk pengiriman melalui email tetap disediakan. Tidak ada binary file pelanggan yang disimpan pada server website di MVP.

### 4.4 Quotation dan Order

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `quotations` | Header penawaran harga | id, quotation_number, inquiry_id (required), customer_id, status, issued_at, valid_until, subtotal, total, notes |
| `quotation_items` | Rincian item pekerjaan/biaya | id, quotation_id, description, quantity, unit_price, line_total |
| `orders` | Pesanan yang berasal dari Inquiry langsung atau konversi Quotation | id, order_number, inquiry_id (required), quotation_id (nullable), customer_id, service_id, status, total_amount, workflow_definition_id, service_period_start, service_period_end, next_renewal_date, previous_order_id (nullable) |

Quotation sebaiknya menyimpan snapshot nama/deskripsi dan harga item, bukan hanya referensi ke harga layanan aktif. Dengan demikian, perubahan harga katalog tidak mengubah quotation yang pernah dikirim.

Setiap Order wajib mencatat `inquiry_id` karena semua Order berasal dari Inquiry. `quotation_id` opsional dan hanya diisi bila Order dibuat dari Quotation yang berstatus Disetujui. Quotation pada baseline juga wajib dibuat dari Inquiry. Satu Inquiry dapat memiliki Order langsung atau melalui Quotation sesuai aturan bisnis dan implementasi perlu mencegah konversi duplikat yang tidak disengaja. Aturan jumlah revisi Quotation dan jumlah Order yang dapat dihasilkan dari satu Inquiry masih perlu diputuskan.

### 4.5 Workflow

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `workflow_definitions` | Definisi alur pengerjaan untuk layanan | id, service_id, name, version, is_active |
| `workflow_stages` | Tahapan dalam alur | id, workflow_id, name, description, sort_order, is_start, is_final |
| `order_stage_history` | Riwayat perpindahan tahap order | id, order_id, stage_id, note, changed_by, changed_at |

Keputusan produk: setiap layanan memiliki workflow khusus dan tidak menggunakan template bersama lintas layanan pada MVP. Setiap perubahan workflow yang diterbitkan menghasilkan versi baru; jangan menimpa versi yang sedang digunakan Order. Setiap Order menyimpan `workflow_definition_id` yang menunjuk versi saat Order dibuat. Order lama tetap menggunakan versi tersebut; Order baru menggunakan versi terbaru.

### 4.6 Pembayaran

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `order_payments` | Catatan pembayaran manual | id, order_id, payment_date, amount, payment_method, payment_type, notes, recorded_by |

Satu Order dapat memiliki beberapa catatan pembayaran. Sistem menghitung jumlah pembayaran yang tercatat dan sisa tagihan berdasarkan total Order. Sistem harus menolak pencatatan pembayaran yang melebihi sisa tagihan. Refund, penghapusan pembayaran, dan penyimpanan bukti pembayaran belum diputuskan.

### 4.7 Konten Publik

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `portfolio_items` | Karya/proyek untuk ditampilkan | id, title, slug, category, description, project_year, is_featured, is_published |
| `portfolio_media` | Gambar/media portofolio | id, portfolio_item_id, storage_path, alt_text, sort_order |
| `digital_products` | Katalog produk digital | id, name, slug, description, price_label/amount, status, is_published |
| `digital_product_features` | Daftar fitur produk | id, digital_product_id, feature_text, sort_order |
| `digital_product_links` | Link pembelian eksternal | id, digital_product_id, label, platform, url, is_primary, is_active |

Apakah satu produk memiliki beberapa paket dan tautan pembelian masih TBD. Rancangan entitas dibuat agar kemungkinan tersebut dapat didukung tanpa mewajibkannya pada MVP.

### 4.8 Audit

| Entitas | Fungsi | Atribut konseptual utama |
|---|---|---|
| `audit_logs` | Jejak aktivitas penting | id, user_id, action, entity_type, entity_id, before_value, after_value, created_at |

Audit log direkomendasikan untuk perubahan role/permission, quotation, order, workflow, dan pembayaran. Cakupan, retensi, dan format data sebelum/sesudah belum diputuskan.

## 5. Aturan Integritas Data Awal

1. `reference_number`, `quotation_number`, dan `order_number` harus unik.
2. Satu inquiry hanya memiliki satu `service_id`.
3. Inquiry dan jawaban harus tetap terbaca walaupun definisi pertanyaan formulir diubah kemudian. Pertimbangkan menyimpan snapshot label/tipe pertanyaan pada jawaban.
4. Quotation yang sudah dikirim tidak boleh berubah diam-diam akibat perubahan harga katalog.
5. Order harus memiliki sumber yang dapat ditelusuri, yaitu Inquiry langsung atau Quotation yang telah disetujui. Setidaknya satu relasi sumber wajib tersedia.
6. Total pembayaran tidak boleh melebihi total tagihan. Validasi dilakukan terhadap sisa tagihan ketika pembayaran disimpan; implementasi perlu mencegah dua pencatatan bersamaan menyebabkan overpayment.
7. Penghapusan service/form field yang sudah dipakai inquiry perlu dibatasi; gunakan status nonaktif atau soft delete sesuai desain teknis.
8. Role Super Admin dan permission kritis tidak boleh hilang karena aksi Admin biasa.
9. URL eksternal produk harus divalidasi sebagai URL yang layak dan dibuka dengan perlindungan tautan eksternal.

## 6. Detail yang Dapat Dilengkapi saat Modul Dikerjakan

- Gunakan default satu role aktif utama per user untuk MVP; struktur relasi boleh tetap mendukung pengembangan lebih lanjut.
- Profil pelanggan digabung hanya melalui tindakan Admin yang tercatat; tidak ada auto-merge.
- Gunakan satu konfigurasi harga utama per layanan pada tampilan awal; model boleh mempertahankan tabel paket bila telah tersedia.
- Revisi quotation dibuat sebagai revisi baru setelah status Dikirim.
- Status mengikuti `IMPLEMENTATION-DEFAULTS.md`.
- Baseline pembayaran menyimpan nominal, tanggal, metode, jenis, dan catatan; upload bukti pembayaran tidak diwajibkan.
- Gunakan satu tautan pembelian utama per produk pada implementasi awal kecuali HTML/fitur existing menunjukkan paket.
- Gunakan site settings/CMS sederhana untuk profil dan kontak dasar.

### Catatan Perpanjangan Layanan

Untuk layanan berulang, `service_period_start`, `service_period_end`, dan `next_renewal_date` dapat diisi pada Order yang relevan. Setiap perpanjangan dibuat sebagai Order baru. `previous_order_id` merupakan self-reference nullable pada `orders` yang menunjuk Order periode sebelumnya. Order lama tidak diubah. Tidak ada penagihan atau perpanjangan otomatis pada MVP.

## 7. Langkah Berikutnya

Lengkapi physical ERD secara bertahap dengan menggunakan stack baseline dan implementation defaults:

1. Ubah ERD konseptual menjadi ERD fisik.
2. Tetapkan tipe data, nullability, unique/index, foreign key, dan strategi delete.
3. Tentukan snapshot historis untuk harga, pertanyaan, dan workflow.
4. Catat asumsi dan validasi melalui test.
5. Buat migration dan model per modul; minta keputusan Owner hanya bila ada tindakan destructive atau blocker nyata.


## 8. Aturan untuk AI Developer

ERD ini tidak boleh menjadi alasan untuk mengulang pertanyaan kepada Owner. Lengkapi detail fisik secara bertahap ketika modul terkait dikerjakan, gunakan default pada `IMPLEMENTATION-DEFAULTS.md`, dan catat asumsi. Jangan membuat migration destructive atau menghapus data existing.
