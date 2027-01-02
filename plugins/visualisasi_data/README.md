# Visualisasi Data

Plugin SLiMS untuk melihat data perpustakaan dalam bentuk grafik, lengkap dengan insight singkat dan unduhan.

## Isi

Ada 10 tab: Ringkasan, Koleksi, Sirkulasi, Anggota, Pengunjung, Denda, Usulan & Digital, Stock Opname, Terbitan Berkala, dan Sistem.

Bentuk grafiknya: batang, garis, batang bertumpuk, scatterplot, histogram, boxplot, heatmap, kalender, dan treemap.

Unduhan:

- per grafik: PNG, SVG, CSV (pemisah `;`, desimal koma, siap dibuka di Excel berbahasa Indonesia)
- per tab atau seluruh tab: PDF

## Pasang

1. Salin folder ini ke `plugins/visualisasi_data/`.
2. Pastikan `.gitignore` memuat baris `!plugins/visualisasi_data/`. Tanpa baris itu folder ini tidak ikut ter-commit.
3. Kalau memakai Docker, bangun ulang image-nya: `docker compose up -d --build`.
4. Masuk sebagai admin, buka **Sistem > Plugins**, lalu aktifkan **Visualisasi Data**.
5. Menunya ada di **Pelaporan (Reporting) > Visualisasi Data**.

Tidak ada tabel baru dan tidak perlu internet: ECharts dan jsPDF sudah disertakan di `assets/vendor/`.

## Hak akses

Admin utama melihat semua tab. Petugas lain membutuhkan:

- hak baca modul Reporting,
- menu **Visualisasi Data** dicentang pada grup petugasnya,
- hak baca modul terkait untuk tiap tab (misalnya Sirkulasi butuh modul Circulation).

Setelah hak akses diubah, petugas perlu login ulang.

## Cara membaca angka

- Filter periode berlaku untuk data kejadian (pinjaman, kunjungan, denda, dan sebagainya). Angka berlabel "posisi saat ini" tidak ikut filter.
- Terbitan berkala dianggap terlambat jika belum diterima lebih dari 7 hari setelah jadwal. Ubah di `lib/sections/VisLainnya.php` kalau aturan sekolah berbeda.
- Stock opname hanya menampilkan rincian kegiatan terakhir, karena SLiMS hanya menyimpan rincian itu.
- Grafik yang bergantung pada tabel plugin lain (data awal dari Dashboard Perpustakaan, Read Counter, Usulan Buku) hanya muncul kalau tabelnya ada.
- Centang **Samarkan nama anggota** sebelum membagikan laporan ke luar perpustakaan.

## Lisensi pustaka

ECharts (Apache 2.0) dan jsPDF (MIT). Berkas lisensinya ada di `assets/vendor/`.
