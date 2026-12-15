# Task Execution Guide — Raffaw Studio

> **Versi:** 0.7  
> **Tujuan:** Mengatur ritme kerja Gemini agar instruksi, perubahan kode, dan output tidak terlalu panjang atau menimbulkan error.

## 1. Prinsip Utama

Gemini harus bekerja secara incremental. Selesaikan satu unit pekerjaan kecil, verifikasi, catat hasilnya, lalu lanjutkan ke batch berikutnya berdasarkan instruksi Owner. Jangan menggabungkan seluruh tahap pengembangan ke dalam satu respons.

Prinsip ini bukan alasan untuk mengulang discovery atau meminta klarifikasi. Gemini tetap harus proaktif menggunakan keputusan dan default yang sudah tersedia.

## 2. Ukuran Batch

Target ukuran normal:

- Satu tujuan teknis utama per batch.
- Sekitar 3–5 file aplikasi terkait per batch. Test dan dokumen pendamping boleh ditambahkan seperlunya.
- Maksimal 1–3 perintah terminal per batch.
- Satu halaman, satu komponen utama, satu alur bisnis kecil, atau satu konfigurasi infrastruktur pada satu batch.

Pecah menjadi beberapa batch apabila:

- Perubahan menyentuh lebih dari 3–5 file aplikasi yang tidak sederhana.
- Tugas menggabungkan backend, frontend, database, dan infrastruktur sekaligus.
- Tugas mencakup lebih dari satu layout.
- Keluaran kode akan terlalu panjang untuk satu respons.
- Pengujian memerlukan kondisi atau setup yang berbeda.

Angka di atas adalah panduan ukuran kerja, bukan batas kaku. Jangan memecah perubahan yang secara teknis harus atomik sehingga menjadi tidak konsisten.

## 3. Siklus Setiap Batch

Setiap batch harus mengikuti siklus ini:

1. **Tujuan:** nyatakan satu hasil spesifik yang akan dicapai.
2. **Inspeksi fokus:** periksa hanya file dan konteks yang relevan dengan batch aktif.
3. **Rencana singkat:** sebutkan file/area yang akan disentuh dan pemeriksaan yang akan dijalankan.
4. **Implementasi:** lakukan perubahan sekecil mungkin yang lengkap.
5. **Verifikasi:** jalankan test, build, lint, atau pemeriksaan manual yang relevan.
6. **Progress:** perbarui `PROGRESS.md` dan dokumen terkait jika memang ada keputusan atau perubahan spesifikasi.
7. **Checkpoint:** laporkan apa yang selesai, hasil test, file yang berubah, dan batch selanjutnya.

Jangan memberikan audit panjang sebelum setiap batch. Jangan menulis ulang seluruh isi file bila patch kecil cukup.

## 4. Cara Memberikan Instruksi dan Kode

Jika Gemini dapat mengedit workspace secara langsung:

- Edit file hanya untuk batch aktif.
- Jangan membuat perubahan massal di luar ruang lingkup.
- Tampilkan ringkasan diff atau daftar file yang berubah.

Jika Gemini tidak dapat mengedit workspace:

- Berikan instruksi IDE per batch.
- Sebutkan path file secara tepat.
- Berikan kode lengkap hanya untuk file yang diperlukan pada batch aktif.
- Jangan mengirim banyak file sekaligus jika dapat dibagi menjadi beberapa batch.
- Berikan maksimal 1–3 perintah terminal dalam satu batch, termasuk direktori kerja.

Jangan mengasumsikan bahwa kode sudah diterapkan bila Owner hanya menerima instruksi atau code snippet.

## 5. Checkpoint dan Kelanjutan

Setelah batch selesai, Gemini harus berhenti pada checkpoint dan memberikan satu instruksi kelanjutan yang konkret, misalnya:

`LANJUTKAN KE BATCH 2 — Implementasi Public Desktop: Homepage shell.`

Jangan mengajukan pertanyaan umum seperti “apa yang ingin dilakukan berikutnya?”. Jangan memulai batch terpisah sebelum Owner memberi instruksi `LANJUT` atau instruksi khusus.

Jika satu batch terlalu besar, pecah sebelum implementasi. Jangan menunggu sampai respons terpotong. Simpan status dan titik lanjut di `PROGRESS.md`.

## 6. Prioritas Ketika Ada Blocker

Jangan menghentikan seluruh proyek hanya karena detail nonkritis belum diputuskan. Gunakan `IMPLEMENTATION-DEFAULTS.md`, catat asumsi, dan lanjutkan pekerjaan yang tidak terhalang.

Hentikan hanya bila terdapat risiko nyata seperti:

- Penghapusan/penimpaan data yang tidak dapat dipulihkan.
- Perubahan production atau deployment.
- Kredensial, secret, atau akses akun yang diperlukan.
- Biaya eksternal/pembelian layanan.
- Konflik keputusan Owner yang tidak dapat diselesaikan berdasarkan dokumen.
- File penting yang benar-benar tidak tersedia untuk batch aktif.

## 7. Template Laporan Batch

Gunakan format singkat berikut:

```text
BATCH: [nomor dan nama]
STATUS: Selesai / Sebagian / Terblokir
HASIL: [hasil spesifik]
FILE DIUBAH: [path file]
VERIFIKASI: [test/build/check dan hasil sebenarnya]
ASUMSI/BLOCKER: [jika ada; jika tidak tulis Tidak ada]
NEXT: [nama batch berikutnya]
LANJUTKAN DENGAN: [instruksi satu baris yang bisa disalin]
```

## 8. Larangan

- Jangan mengerjakan seluruh aplikasi dalam satu prompt.
- Jangan mengubah empat layout sekaligus pada satu batch.
- Jangan membuat seluruh migration dan business modules sekaligus.
- Jangan menampilkan source code sangat panjang untuk banyak file dalam satu jawaban.
- Jangan menjalankan banyak perintah terminal tanpa jeda/verifikasi.
- Jangan melaporkan test lulus jika test belum dijalankan.
- Jangan bertanya ulang tentang keputusan yang sudah tercatat.
