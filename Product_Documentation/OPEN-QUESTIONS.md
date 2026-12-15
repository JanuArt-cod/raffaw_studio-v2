# Open Questions & Deferred Details — Raffaw Studio

> **Versi:** 0.7  
> **Status:** Non-blocking register; bukan daftar pertanyaan untuk diajukan Gemini saat memulai coding  
> **Tanggal:** 12 Desember 2026

Dokumen ini menyimpan detail yang belum tersedia, bukan meminta Gemini menghentikan coding untuk bertanya. Gunakan `IMPLEMENTATION-DEFAULTS.md` dan placeholder yang aman. Gemini hanya boleh mengajukan pertanyaan jika ada blocker nyata sesuai `SKILL.md`.

## 1. Konten Bisnis (isi melalui Admin/placeholder)

- Nama legal/identitas resmi.
- Kontak resmi: WhatsApp, email, alamat, jam operasional, sosial.
- Deskripsi layanan dan harga final.
- Daftar portofolio dan gambar asli.
- Daftar produk digital, fitur, paket, dan tautan marketplace.
- Logo final/asset resmi jika belum termasuk dalam HTML.

Gunakan field settings dan placeholder development; jangan membuat data resmi.

## 2. Operasional yang Memakai Default

Detail berikut mengikuti `IMPLEMENTATION-DEFAULTS.md` tanpa perlu menunggu jawaban Owner:

- Status Quotation dan Order.
- Aturan perubahan Inquiry dan pencatatan history.
- Format nomor transaksi.
- Masa berlaku quotation.
- Metode pembayaran awal.
- Audit trail.
- Snapshot jawaban form, quotation item, dan workflow.
- Database default, autentikasi, RBAC, PDF generator, media storage, serta integrasi Laravel–Vue.

## 3. Teknis/Deployment yang Dapat Ditunda

- Provider VPS/domain.
- Production credentials dan konfigurasi DNS/email.
- Target performa numerik dan SLA.
- Push notification PWA.
- Offline data/transaction sync.
- Integrasi pihak ketiga yang tidak termasuk MVP.

Item di atas tidak boleh menghambat local development, UI integration, atau modul MVP yang tidak bergantung padanya. Jangan deploy production tanpa instruksi Owner.

## 4. Detail Desain

Empat HTML design references telah tersedia menurut Owner. Gemini harus mencari dan menggunakannya. Bila file tidak tampak di workspace saat memulai:

1. Cari di repository, folder `design-reference/`, `ui-reference/`, `stitch/`, dan upload yang tersedia.
2. Jika belum ditemukan, lanjutkan fondasi Laravel/Vue, route, dan PWA yang tidak bergantung pada desain.
3. Catat file yang belum tersedia di `PROGRESS.md`.
4. Jangan membuat desain baru dan jangan mengulang pertanyaan desain kepada Owner.

## 5. Riwayat

| Versi | Tanggal | Perubahan |
|---|---|---|
| 0.5 | 11 Desember 2026 | Daftar pertanyaan discovery dan teknis awal. |
| 0.6 | 12 Desember 2026 | Diubah menjadi daftar detail tertunda non-blocking; default teknis/operasional dipindahkan ke IMPLEMENTATION-DEFAULTS.md agar Gemini fokus coding. |
| 0.7 | 12 Desember 2026 | Menegaskan bahwa detail tertunda tidak menghambat batch aktif; pekerjaan Gemini dilakukan bertahap sesuai TASK-EXECUTION-GUIDE.md. |
