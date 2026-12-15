# Raffaw Studio — Product & Development Documentation

> **Paket dokumentasi:** v0.7  
> **Status:** Implementation handoff — siap digunakan sebagai konteks coding  
> **Jenis proyek:** New Product  
> **Tanggal pembaruan:** 12 Desember 2026

## Tentang Proyek

Raffaw Studio adalah **Creative & Digital Solutions Studio** dengan value proposition **One Stop Creative & Digital Solutions**. Platform menggabungkan website publik dan dashboard internal untuk empat lini bisnis: percetakan, desain grafis, pengelolaan/pengembangan sistem, serta produk digital siap pakai.

**Technology baseline yang sudah dipilih Owner:** PHP + Laravel untuk backend, Vue.js untuk frontend, dan dashboard Admin berbasis PWA. Produk memiliki empat layout UI terpisah: Admin Desktop, Admin Mobile, Public Desktop, dan Public Mobile. Keempat layout menggunakan satu backend, satu database, dan business logic yang sama.

**Empat desain UI sudah tersedia sebagai file HTML hasil Google Stitch.** File HTML tersebut merupakan referensi visual/struktur yang harus diperiksa dan diintegrasikan ke komponen Vue. Jangan membuat ulang desain dari nol dan jangan menganggap HTML tersebut sebagai aplikasi production tanpa pemeriksaan.

## Indeks Dokumen

| Dokumen | Tujuan |
|---|---|
| [PRD.md](PRD.md) | Visi, masalah, tujuan, target pengguna, model bisnis, dan gambaran produk. |
| [SCOPE.md](SCOPE.md) | Ruang lingkup MVP serta batasan versi pertama. |
| [USER-FLOW.md](USER-FLOW.md) | Alur pengunjung, pelanggan, Admin, dan Super Admin. |
| [FEATURE-SPECIFICATION.md](FEATURE-SPECIFICATION.md) | Kebutuhan fungsional dan kriteria penerimaan awal. |
| [DECISIONS.md](DECISIONS.md) | Keputusan yang sudah disepakati Owner. |
| [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md) | Hal yang belum rinci; bukan daftar pertanyaan untuk diajukan berulang oleh Gemini. |
| [UIUX-GUIDELINES.md](UIUX-GUIDELINES.md) | Aturan empat HTML layout sebagai acuan implementasi UI. |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Baseline arsitektur Laravel + Vue.js + PWA. |
| [ERD.md](ERD.md) | ERD konseptual dan panduan penyempurnaan database. |
| [ROADMAP.md](ROADMAP.md) | Urutan implementasi coding. |
| [SKILL.md](SKILL.md) | Aturan kerja AI Developer dan mode kerja tanpa pertanyaan berulang. |
| [PROGRESS.md](PROGRESS.md) | Status proyek dan log pengerjaan. |
| [IMPLEMENTATION-DEFAULTS.md](IMPLEMENTATION-DEFAULTS.md) | Default teknis dan aturan sementara untuk detail yang belum dirinci. |
| [GEMINI-START-PROMPT.md](GEMINI-START-PROMPT.md) | Prompt siap salin untuk memulai Gemini dari Batch 1 yang kecil dan terverifikasi. |
| [TASK-EXECUTION-GUIDE.md](TASK-EXECUTION-GUIDE.md) | Aturan pembagian pekerjaan menjadi batch kecil agar implementasi dan instruksi tidak terlalu panjang. |

## Sumber Acuan dan Prioritas

1. Instruksi terbaru Owner dalam percakapan/proyek.
2. `DECISIONS.md` untuk keputusan yang telah disetujui.
3. `SCOPE.md` dan `FEATURE-SPECIFICATION.md` untuk batas serta perilaku fitur.
4. `IMPLEMENTATION-DEFAULTS.md` untuk detail teknis/nonkritis yang belum dirinci.
5. `ARCHITECTURE.md` dan `ERD.md` untuk rancangan teknis.
6. `UIUX-GUIDELINES.md` dan empat HTML referensi untuk implementasi tampilan.

## Aturan untuk AI Developer

- Jangan mengulang Product Discovery, meminta Owner menjelaskan ulang dokumentasi, atau mengajukan daftar pertanyaan sebelum mulai coding.
- Baca dokumentasi, periksa repository, temukan empat HTML referensi, lalu mulai kerjakan task coding pada `GEMINI-START-PROMPT.md`.
- Jika detail minor belum tersedia, gunakan default pada `IMPLEMENTATION-DEFAULTS.md`, catat asumsi, dan lanjutkan.
- Jangan berhenti hanya karena ada item `TBD` yang tidak menghalangi task aktif.
- Pertanyaan hanya boleh diajukan jika ada blocker nyata yang membuat implementasi mustahil, berisiko kehilangan data, mengekspos rahasia, atau membutuhkan tindakan production/eksternal yang tidak dapat dibatalkan.
- Jangan mengubah keputusan bisnis, menambah fitur di luar MVP, atau merusak project yang sudah ada.
- Jangan mengklaim telah mengubah repository jika tidak memiliki akses tulis.

## Referensi HTML Empat Layout

Simpan empat sumber HTML dan seluruh aset relatifnya di repository, idealnya pada struktur berikut:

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

Nama folder/file boleh berbeda. Gemini wajib mencari HTML dan aset yang tersedia di repository/workspace, bukan menganggap contoh path di atas sebagai satu-satunya lokasi. File sumber harus dipertahankan sebagai referensi; jangan ditimpa saat proses konversi ke Vue.

## Mode Pengerjaan Bertahap

Gemini wajib mengerjakan satu batch kecil pada satu waktu. Target umum maksimal 3–5 file aplikasi terkait per batch, disertai test dan pembaruan progress. Jangan menggabungkan empat layout, PWA, dan modul bisnis dalam satu tugas besar. Berikan maksimal 1–3 perintah terminal per batch. Setelah batch selesai, berhenti pada checkpoint dan sediakan instruksi `LANJUT` yang konkret tanpa mengajukan pertanyaan discovery. Lihat `TASK-EXECUTION-GUIDE.md`.

## Status Awal v0.7

- Laravel + PHP: dipilih Owner.
- Vue.js: dipilih Owner.
- Admin dashboard PWA: wajib untuk MVP.
- Empat layout UI terpisah: disepakati.
- Empat desain UI HTML hasil Google Stitch: tersedia menurut Owner dan harus diberikan/diakses Gemini pada workspace coding.
- Integrasi Laravel–Vue, database, autentikasi, library PDF, dan hosting: default implementasi dijelaskan di `IMPLEMENTATION-DEFAULTS.md` agar tidak menjadi alasan menunda coding.
- Coding belum diverifikasi dimulai; task pertama adalah pemeriksaan repository dan minimal foundation Laravel + Vue. Empat layout dan PWA dikerjakan pada batch terpisah.
