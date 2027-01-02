# Perpustakaan SMP Pusri · SLiMS 9 Bulian

**Paket uji lokal · layanan sekolah · 2 Januari 2027**

**58 butir TERUJI dan 1 TIDAK PERLU.** Butir 5.3 sudah sesuai di sumber. Pustakawan membuka halaman profil. Pintu masuk petugas tetap terpisah. Semua nomor, termasuk 7.10, mempunyai baris sendiri. Tabel di bagian akhir memuat lokasi kode dan tindakan pengujian.

**Batas uji terpenting.** Aplikasi berjalan di salinan lokal memakai PHP 8.4.27, MariaDB 11.8.9 dan Chromium 137. Docker, Apache dan PHP 8.3.13 sesuai Dockerfile belum dijalankan di lingkungan ini. Lakukan uji Docker di bawah sebelum menggunakan data sekolah.

Baca **Layanan sekolah** untuk versi ini dan bagian **Perbaikan lanjutan** untuk hasil tambahan R1 sampai R7. Perubahan tanggal 2 Januari mempertahankan 59 baris awal. Lokasi kode diperbarui menurut isi paket ini. Nomor contoh transaksi, hasil pengukuran dan urutan data pada tabel awal berasal dari uji 1 Januari. Pengujian ulang 2 Januari memakai salinan dengan tambahan transaksi fiktif sehingga hitungan contoh bisa berbeda.

## Layanan sekolah

**Isi paket saat ini** berjumlah 7.518 berkas. Paket acuan langsung berisi 7.499 berkas. Dari versi itu 18 berkas diperbarui dan 19 ditambahkan. Tidak ada jalur lama yang hilang. Tidak ada perubahan struktur database. Berkas konfigurasi produksi, data sekolah dan cadangan hasil uji tidak disertakan. Sepuluh tangkapan layar di `bukti-sekolah/` hanya menampilkan data simulasi.

Beranda baru tampil setelah login petugas pada tema admin default. **Dashboard Perpustakaan** yang sudah ada tetap tersedia melalui Pelaporan, bersama **Visualisasi Data**. Beranda baru tidak membutuhkan aktivasi plugin. Fitur usulan dan grafik lama memerlukan aktivasi plugin terkait. Ikuti pemasangan di bawah, lalu baca `PANDUAN-UJI.md` untuk menguji hak akses, scanner, pemindahan kelas dan prosedur pemulihan.

### Hasil pengembangan dan bukti uji lokal

1. **Beranda setelah masuk · TERUJI.** Pada browser, login admin, kepala dan petugas membuka ringkasan sesuai izin. Angka hari ini, daftar transaksi, jatuh tempo, jumlah judul, eksemplar, anggota, usulan dan grafik tujuh hari dibaca dari database. Uji pintasan tambah buku, tambah anggota, pengembalian kilat, usulan, kedua plugin laporan dan salinan database berhasil. `admin/admin_template/default/home.php:4`, `plugins/yspp_layanan/sekolah/Beranda.php:32`, `admin/admin_template/default/js/sekolah.js:5`.
2. **Panel responsif · TERUJI.** Buka sebelas halaman portal dan Beranda SLiMS di Chromium. Lebar dokumen 320, 390 dan 1280 px sama dengan lebar layar pada 36 kombinasi. Di tampilan sempit tombol Menu, Escape, pemilihan submenu serta kembali ke beranda berfungsi. Formulir tambah buku dan visualisasi diperiksa ulang di 320 px. `admin/admin_template/default/css/sekolah.css:12`, `admin/admin_template/default/index_template.inc.php:110`, `admin/admin_template/default/js/layanan.js:59`.
3. **Meja absensi · TERUJI.** Jalankan layar penuh, masukkan ID palsu lalu ID uji yang sah dan tekan Enter. ID palsu ditolak. Nama, tipe, waktu dan foto pengganti tampil pada data uji tanpa foto. Hasil hilang setelah lima detik. Foto asli dan pembaca fisik belum dicoba. `plugins/yspp_layanan/sekolah/Layanan.php:13`, `admin/admin_template/default/js/sekolah.js:30`.
4. **Jeda antarpemindaian · TERUJI.** Catat ID lewat Buku Tamu lalu ulangi dari panel. Hanya satu baris tercatat. Pada simulasi catatan berumur 16 menit, pencatatan baru diterima. Uji jeda 17 menit tersimpan, lalu dikembalikan ke 15 menit. Jika batas lama SLiMS lebih panjang dan aktif, batas itu dipertahankan. `lib/Visitor.php:114`, `lib/contents/visitor.inc.php:74`.
5. **Pemeriksaan data · TERUJI.** Dua belas pemeriksaan berjalan. Judul uji tanpa eksemplar terdeteksi. Kueri ID sempat gagal pada klausa HAVING, kemudian diperbaiki dan diuji lagi. Pemeriksaan tidak menghapus atau mengoreksi data otomatis. `plugins/yspp_layanan/sekolah/Kelola.php:95`.
6. **Kenaikan massal · TERUJI.** Pada kelompok tiga anggota contoh, dua naik kelas dan satu dikecualikan. Pratinjau berikutnya melewati anggota yang sudah naik. Bila data berubah sebelum konfirmasi, permintaan ditolak. Tahun ajaran diganti setiap 1 Juli. Riwayat kunjungan kelas 7 tetap terbaca setelah anggota menjadi kelas 8. `plugins/yspp_layanan/sekolah/Layanan.php:166`, `plugins/yspp_layanan/sekolah/Layanan.php:193`, `plugins/visualisasi_data/lib/sections/VisAnggota.php:138`.
7. **Arsip alumni · TERUJI.** Satu anggota tanpa tanggungan menjadi Alumni dengan penangguhan. Anggota dengan kewajiban barang tertinggal di kelas 9. Server menolak pinjaman alumni. Formulir peminjaman baru kini disembunyikan dan alasannya dijelaskan. Tab riwayat serta pengembalian tetap tersedia. `plugins/yspp_layanan/sekolah/Layanan.php:241`, `admin/modules/circulation/loan.php:165`.
8. **Keterlambatan per kelas · TERUJI.** Satu pinjaman fiktif yang terlambat dua hari terlihat setelah memilih kelas 8 dan tidak terlihat ketika kelas lain dipilih. Filter mengikuti kelas saat ini. Grafik riwayat peminjaman dan lama pinjam memakai tipe pada riwayat bila ada. `plugins/yspp_layanan/sekolah/Layanan.php:81`, `plugins/visualisasi_data/lib/sections/VisSirkulasi.php:209`.
9. **Hak akses · TERUJI.** Admin utama membuat dua grup yang tidak mengganti grup atau penugasan lama. Uji kedua kalinya tidak menggandakan grup. Kepala dapat membaca laporan dan menerima HTTP 403 untuk tiga jalur tulis yang dicoba. Petugas dapat meminjamkan buku dan mengimpor anggota tetapi akses pengaturan dan log portal ditolak. Permintaan absensi tanpa token ditolak. `plugins/yspp_layanan/sekolah/Kelola.php:19`, `plugins/yspp_layanan/sekolah/Portal.php:63`, `plugins/yspp_layanan/sekolah/Portal.php:180`.
10. **Riwayat aktivitas · TERUJI.** Pencarian ID alumni mengembalikan kelas asal, perpindahan dan waktu. Portal memakai `system_log` dengan batas tampilan 200 catatan terbaru yang cocok. Log dapat dihapus melalui pengelolaan sistem. `plugins/yspp_layanan/sekolah/Kelola.php:80`, `plugins/yspp_layanan/sekolah/Portal.php:110`.
11. **Pratinjau CSV · TERUJI.** Uji dengan file UTF-8, nol awal, ID berulang, ID yang sudah ada, tanggal tidak sah dan nilai L/P yang keliru. Berkas bermasalah tidak bisa disimpan. Empat anggota baru masuk tepat sekali. Pemakaian ulang konfirmasi ditolak. Impor bawaan buku dan eksemplar tetap tersedia. `plugins/yspp_layanan/sekolah/Kelola.php:144`, `plugins/yspp_layanan/sekolah/Kelola.php:168`.
12. **Surat bebas pustaka · TERUJI.** Pinjaman aktif, barang yang belum diterima dan saldo denda positif mencegah penerbitan. Saldo berubah setelah pratinjau juga memblokir unduhan. Sesudah diselesaikan, PDF satu halaman dibuka dan teks ID serta tempat tanda tangan diperiksa. Surat memerlukan verifikasi dan tanda tangan petugas. `plugins/yspp_layanan/sekolah/Layanan.php:109`, `plugins/yspp_layanan/sekolah/Layanan.php:98`.
13. **Kartu digital · TERUJI.** Login anggota dan buka Kartu digital saya. Identitas sesi serta barcode SVG Code 128 tampil di HP dan desktop. Cetak bawaan tetap ada. Simulasi keyboard berhasil. Keterbacaan optik dari layar ponsel di sekolah belum diuji. `plugins/yspp_layanan/sekolah/Kartu.php:17`, `lib/contents/member.inc.php:876`.
14. **Cadangan harian · TERUJI pada CLI lokal.** Panggilan `--due` sebelum jam menghasilkan nol arsip, sesudah jam menghasilkan satu arsip, dan pengulangan tidak menimpanya. Retensi menghapus contoh arsip lama tanpa menghapus nama lain. Pada uji terakhir, jumlah baris dan CHECKSUM TABLE EXTENDED untuk seluruh 63 tabel pada database baru cocok dengan sumber yang direkam tepat sebelum penyalinan. Sebanyak 99 berkas pendukung juga identik dan hash manifest cocok. Proses Compose dan penantian 24 jam di mesin sekolah belum diuji. `plugins/yspp_layanan/sekolah/backup.php:50`, `plugins/yspp_layanan/sekolah/backup.php:124`, `docker-compose.yml:27`.
15. **Hilang, perbaikan dan penggantian · TERUJI.** Buka Kondisi koleksi dan periksa contoh satu eksemplar MIS, nol R dan satu penggantian diterima. Status R berarti dalam perbaikan, sehingga buku rusak yang belum ditandai petugas tidak bisa diketahui oleh sistem. Catatan barang biasa diterima tanpa uang. Peringatan kewajiban hilang ketika debit dan kredit sudah seimbang dan tetap muncul untuk barang yang ditunggu. `plugins/yspp_layanan/sekolah/Layanan.php:51`, `admin/modules/circulation/circulation_action.php:626`.
16. **Konsistensi layanan dan uji ulang · TERUJI.** Pencarian, filter, keyboard, login, buku tamu, peminjaman, kedua cara pengembalian, tambah judul beserta eksemplar dan usulan dicoba lagi. Dua akun fiktif dengan tiga usulan aktif tidak mendapat formulir baru. Dua akun lain berhasil mengirim dan usulan terlihat oleh petugas. Peminjaman guru menghasilkan jatuh tempo 14 hari. Dua penyimpanan berbarengan atas satu kode hanya menghasilkan satu pinjaman aktif. PDF Visualisasi Data dari 390 dan 1280 px masing-masing terbaca 21 halaman. `admin/admin_template/default/css/sekolah.css:27`, `install/yspp-defaults.sql:16`, `admin/modules/circulation/circulation_action.php:61`. 

### Batas bukti dan keputusan

- Pengujian menggunakan data fiktif lokal dan jaringan loopback. Tidak ada data anggota sekolah atau inventaris operasional yang dibaca, dimigrasikan, diperbaiki atau disahkan. Perhitungan tidak mencakup validasi fisik buku. Skenario untuk lima siswa dan dua petugas ada di `PANDUAN-UJI.md`.
- Tidak ada tabel baru. Waktu Jakarta, batas buku dan jeda adalah nilai awal yang perlu disahkan sekolah. Sejumlah tabel memakai MyISAM. Kunci aplikasi, validasi ulang dan konfirmasi sekali pakai mengurangi benturan tetapi tidak menjamin pembatalan transaksi massal ketika mesin mati. Hindari impor atau penyuntingan manual bersamaan. Riwayat kelas bergantung pada log yang masih tersedia dan hanya menelusuri pemindahan melalui portal.
- Layar absensi menampilkan identitas untuk petugas yang sedang bertugas. Jangan meninggalkan sesi tanpa pengawasan. Kartu adalah alat identifikasi. Salinan operasional memuat data pribadi dan tidak dienkripsi oleh fitur ini. Lindungi akses dan simpan cadangan terpisah dari mesin utama.
- Docker, Apache PHP 8.3, perangkat pembaca fisik, pengukuran beban riil dan pengguna sekolah belum diuji. Pembacaan YAML Compose memeriksa struktur berkas saja. Tidak ada hosting, pengiriman WhatsApp atau SMTP, penyambungan cadangan cloud, dan penambahan koleksi e-book berlisensi.
- Sumber langsung memiliki SHA-256 `682185981e5261bd848a7e5e41cf141286672262730573cf3c9ebade8e921c2b`. Pemeriksaan paket mencakup CRC, ekstraksi ke direktori kosong, pencocokan byte setiap berkas, seluruh jalur sumber utama dan 17 berkas Visualisasi Data. Tidak ada berkas nol byte. Sintaks 60 berkas PHP, 8 JavaScript dan skrip awal diperiksa ulang. Tabel 59 butir di akhir mempunyai 181 rujukan kode yang dicocokkan ulang.

### Daftar perubahan terhadap paket 7.499 berkas

**Inti dan tema admin yang diperbarui atau ditambahkan** meliputi integrasi beranda, menu, informasi anggota, status pinjam serta kunjungan.

- `admin/admin_template/default/css/sekolah.css` (baru)
- `admin/admin_template/default/home.php` (baru)
- `admin/admin_template/default/index_template.inc.php`
- `admin/admin_template/default/js/layanan.js`
- `admin/admin_template/default/js/sekolah.js` (baru)
- `admin/modules/circulation/circulation_action.php`
- `admin/modules/circulation/loan.php`
- `lib/Visitor.php`
- `lib/contents/member.inc.php`
- `lib/contents/visitor.inc.php`

**Tema publik dan plugin**

- `plugins/visualisasi_data/lib/sections/VisAnggota.php`
- `plugins/visualisasi_data/lib/sections/VisSirkulasi.php`
- `plugins/yspp_layanan/sekolah/Beranda.php` (baru)
- `plugins/yspp_layanan/sekolah/Kartu.php` (baru)
- `plugins/yspp_layanan/sekolah/Kelola.php` (baru)
- `plugins/yspp_layanan/sekolah/Layanan.php` (baru)
- `plugins/yspp_layanan/sekolah/Portal.php` (baru)
- `plugins/yspp_layanan/sekolah/backup.php` (baru)
- `template/yspp/assets/css/layanan.css`

**Penyiapan dan dokumentasi**

- `.dockerignore`
- `.env.example`
- `.gitignore`
- `LAPORAN.md`
- `PANDUAN-UJI.md`
- `RENCANA.md`
- `docker-compose.yml`
- `install/yspp-defaults.sql`

**Bukti browser baru**

- `bukti-sekolah/absensi-390.png`
- `bukti-sekolah/alumni-320.png`
- `bukti-sekolah/beranda-1280.png`
- `bukti-sekolah/beranda-320.png`
- `bukti-sekolah/beranda-390.png`
- `bukti-sekolah/kartu-digital-390.png`
- `bukti-sekolah/kenaikan-390.png`
- `bukti-sekolah/kondisi-390.png`
- `bukti-sekolah/menu-390.png`
- `bukti-sekolah/terlambat-390.png`

## Menjalankan salinan uji

1. Ekstrak ZIP ke direktori baru. Masuk ke folder `YSPP-SMP-Pusri-develop` yang berisi `Dockerfile` dan `docker-compose.yml`. Gunakan Docker dengan Compose v2. Pakai volume baru khusus uji dan pastikan nama kontainer `slims` serta `db` belum dipakai. Compose bawaan mengatur kedua nama ini secara eksplisit.
2. Salin `.env.example` menjadi `.env`. Gunakan `cp .env.example .env` di Linux atau `Copy-Item .env.example .env` di PowerShell. Isi delapan nilai berikut. Ganti nilai DB_PASS dengan sandi acak yang unik sebelum menyalakan aplikasi.

```dotenv
HTTP_PORT=127.0.0.1:8881
DB_PORT=127.0.0.1:3307
APP_ENV=production
DB_USER=root
DB_PASS=GANTI_DENGAN_SANDI_ACAK_LOKAL
DB_NAME=senayan
YSPP_BACKUP_DAYS=30
YSPP_BACKUP_HOUR=2
```

Contoh ini membatasi akses ke komputer penguji. Compose menambahkan port internal 80 dan 3306. Pertahankan awalan 127.0.0.1 untuk salinan uji. Jadwal awal cadangan pukul 02.00 WIB dengan retensi 30 hari kalender. DB_USER mengikuti akun awal MariaDB dari Compose proyek. Gunakan akun database berizin terbatas jika nanti dipasang di lingkungan sekolah.

3. Jalankan dari folder tersebut. Pembangunan awal memerlukan akses ke citra Docker dan paket dependensi.

```sh
docker compose -p yspp-uji config --quiet
docker compose -p yspp-uji up -d --build
docker compose -p yspp-uji ps
docker compose -p yspp-uji logs slims
```

4. Buka [beranda lokal](http://127.0.0.1:8881/). Saat inisialisasi pertama, `entrypoint.sh` membuat akun admin siap login dengan sandi acak untuk akun `admin` bawaan. Lihat blok `SLIMS FIRST-TIME SETUP` di log lokal, login lewat **Masuk Petugas**, lalu segera ganti sandi. Log awal berisi sandi sementara, jadi simpan secara privat. File database dan lingkungan dibuat saat kontainer mulai.
5. **Aktifkan tiga plugin** melalui **Sistem → Plugin** dengan akun admin. Aktifkan **Usulan Buku**, **Dashboard Perpustakaan**, dan **Visualisasi Data**. Muat ulang panel. SLiMS menjalankan migrasi bawaan plugin saat diperlukan. Berkas di plugins/yspp_layanan dimuat langsung dari modul terkait dan tidak memerlukan aktivasi. Sebelum aktivasi Usulan Buku, pintasan Usulan Buku belum memiliki pengelola halaman. Untuk petugas biasa, atur hak modul dan akses menu di grup pengguna. Grafik mengikuti hak baca masing-masing modul.
6. Pastikan tema publik YSPP, tema admin default dan bahasa Indonesia. Pada volume baru, `install/yspp-defaults.sql` menyiapkan identitas, bahasa, tema, lokasi utama, tipe Sirkulasi, kelas dan guru tanpa menggandakan tipe yang sudah ada. Nama yang dipakai adalah Perpustakaan SMP Pusri. Halaman Sistem → Tema dan Konfigurasi Sistem dapat dipakai untuk memeriksa pengaturan lama. Skrip inisialisasi MariaDB tidak dijalankan ulang pada volume yang sudah berisi data.
7. Di Pengaturan sekolah buat tipe dan grup yang belum ada. Periksa izin lalu tetapkan pengguna sesuai PANDUAN-UJI.md. Buat dua anggota fiktif berstatus aktif lewat Keanggotaan. Pakai ID dan kata sandi khusus uji. Siapkan satu buku dengan dua eksemplar sirkulasi di lokasi yang sama. Tanggal kedaluwarsa harus mencakup hari pengujian. Identitas dan kredensial dari laboratorium tidak dikemas.
8. Untuk menghentikan uji, jalankan `docker compose -p yspp-uji down`. Perintah ini mempertahankan volume. Jangan mencampur volume database lama dengan volume files baru karena penanda inisialisasi akun terletak di volume files.

## Panduan per peran

- **Tamu** dapat mencari dari beranda, melihat jumlah eksemplar pada kartu, lalu membuka judul untuk melihat kode dan lokasi. Buku Tamu tersedia di menu dan pintasan. Pilih Anggota untuk memindai kartu atau Tamu untuk mengisi nama dan instansi.
- **Siswa dan guru** masuk melalui Akun Saya atau Pinjaman Saya. Kartu pinjaman aktif di HP menempatkan judul, kode, tanggal pinjam, serta jatuh tempo dalam satu kelompok. Memulai dari Usulkan Buku akan membawa anggota kembali ke formulir. Batas tiga usulan aktif bawaan plugin tetap berlaku.
- **Petugas** masuk melalui Masuk Petugas → Ringkasan hari ini → Peminjaman. Di HP, geser daftar modul di header jika perlu lalu pilih Menu untuk melihat submenu. Gunakan Bibliografi untuk pengelolaan koleksi dan persetujuan usulan, Keanggotaan untuk anggota, serta Pelaporan untuk Dashboard Perpustakaan dan Visualisasi Data.
- **Pengembalian** dari Pinjaman Saat Ini dicatat oleh SLiMS saat dikonfirmasi. Angka belum disimpan menghitung eksemplar di daftar peminjaman sementara. Pengembalian Kilat membaca tanggal aktual kembali dari rekaman pinjaman sesudah transaksi berhasil.

## Mengubah artikel Bantuan

Masuk sebagai petugas yang boleh menyunting konten. Buka Sistem → Konten, cari “Help On Usage” atau “Bantuan”, lalu pilih ikon sunting pada artikel dengan jalur `help`. Salin isi lama untuk cadangan. Ganti judul dan isi, pertahankan jalur `help`, simpan, lalu buka `index.php?p=help` di jendela tamu. Petugas dapat menyesuaikan contoh berikut dengan kebijakan sekolah.

> **Cara mencari dan meminjam buku**  
> Ketik judul di kolom pencarian. Untuk mencari lewat nama penulis, pilih Pengarang. Baca jumlah eksemplar yang tersedia dan buka judul untuk melihat lokasi. Bawa buku dan kartu anggota ke petugas agar pinjaman tercatat. Buka Akun Saya untuk melihat tanggal jatuh tempo. Jika bukunya belum ada, buka Usulkan Buku, masuk dengan ID anggota, lalu kirim judulnya. Keluar dari akun setelah memakai komputer bersama.

## Perbaikan lanjutan dan cara membuktikannya

**Revisi 2 Januari 2027.** Salinan pengujian sebelumnya memang dapat menyimpan dua pinjaman aktif untuk satu kode. Konflik ini diuji kembali dengan dua sesi dan dua proses PHP. Angka 58 TERUJI dan satu TIDAK PERLU hanya merujuk pada 59 butir awal. Pengujian tambahan berikut dicatat terpisah. Panduan instalasi, kueri pemeriksaan data dan langkah pemulihan dapat dibaca bersama `PANDUAN-UJI.md`.

### R1 · TERUJI · Penyimpanan bersamaan

Dua browser masuk ke dua proses PHP lokal yang menggunakan database yang sama. Formulir dikirim hampir bersamaan. Waktu permintaan tumpang tindih. MariaDB memuat satu pinjaman aktif dan satu baris riwayat untuk kode itu. Sesi kedua menampilkan peringatan dan mempertahankan antreannya. Pada uji kedua, antrean dua buku dengan satu konflik tidak menyimpan buku mana pun. Setelah kode yang bentrok dihapus, buku lain dapat disimpan.

Pemeriksaan diulang dalam kunci MariaDB per basis data. Tujuannya menjaga urutan operasi SLiMS pada tabel MyISAM tanpa menambah kolom atau indeks. Kunci ini berlaku di jalur aplikasi yang menggunakan mekanisme yang sama. Penulisan SQL langsung dan skrip dari luar tidak otomatis memakai kunci ini. Kegagalan perangkat di tengah penulisan masih memerlukan pencocokan riwayat dan cadangan. Sesi lama diminta membuka ulang transaksi jika tokennya sudah tidak berlaku.

Acuan kode `plugins/yspp_layanan/Transaksi.php:10`, `plugins/yspp_layanan/Transaksi.php:36`, `admin/modules/circulation/circulation_base_lib.inc.php:575`, `admin/modules/circulation/circulation_base_lib.inc.php:500`, `admin/modules/circulation/circulation_action.php:61`, `admin/modules/circulation/loan.php:222`.

### R2 · TERUJI · Bukti kembali, perpanjangan dan pemindaian

Dua baris aktif fiktif disiapkan sengaja untuk satu eksemplar. Pengembalian Kilat menolak dan menyisakan kedua baris. Pengembalian lewat anggota yang dipilih hanya menutup catatan yang sesuai serta menampilkan peringatan tentang catatan lain. Pengembalian Kilat kemudian berhasil untuk satu baris tersisa. Pemindaian ulang tidak membuat pengembalian baru. Pengujian dilakukan juga dengan urutan ketukan kode dan Enter seperti pemindai keyboard.

Perpanjangan yang sah memperbarui tanggal jatuh tempo dan jumlah perpanjangan di pinjaman serta riwayat. Keduanya tetap aktif tanpa tanggal kembali. Masa tambahan dihitung dari tanggal yang lebih akhir antara hari ini dan jatuh tempo lama, dibatasi kedaluwarsa anggota. Ini keputusan penerapan yang perlu dicocokkan dengan tata tertib sekolah. Pengembalian normal maupun kilat memeriksa pinjaman aktif sebelum mencatat denda atau menampilkan bukti.

Acuan kode `admin/modules/circulation/circulation_base_lib.inc.php:250`, `admin/modules/circulation/circulation_base_lib.inc.php:334`, `admin/modules/circulation/circulation_action.php:118`, `admin/modules/circulation/loan_list.php:189`.

### R3 · TERUJI · Penambahan judul dan eksemplar

Isian lokasi dikosongkan. Formulir menolak penyimpanan dan tidak menambah judul. Ketika dipilih lokasi dan tipe yang terdaftar, judul ditemukan di katalog. Pembuatan otomatis maupun penambahan eksemplar manual menyimpan lokasi dan tipe yang valid. Lokasi dipilih otomatis jika hanya ada satu pilihan. Tipe Sirkulasi disarankan jika tersedia dan tetap bisa diganti. Judul tanpa jumlah eksemplar tetap diizinkan. Untuk eksemplar lama tanpa lokasi atau tipe, lengkapi melalui pengelolaan eksemplar. Aplikasi tidak menebak rak maupun jenis buku lama.

Uji koleksi Reference menampilkan “Baca di tempat” di detail, tidak menghitung buku itu sebagai stok yang dapat dipinjam dan menolak penambahan ke antrean. Perlakuan ini juga diterapkan untuk nama Referensi. Jika aturan sekolah berbeda, tinjau keputusan ini sebelum migrasi.

Acuan kode `plugins/yspp_layanan/Validasi.php:18`, `admin/modules/bibliography/index.php:142`, `admin/modules/bibliography/item.php:78`, `admin/modules/circulation/circulation_base_lib.inc.php:157`, `template/yspp/biblio_list_template.php:215`, `template/yspp/parts/_home.php:42`, `lib/detail.inc.php:266`.

### R4 · TERUJI · Tipe anggota dan laporan

Uji basis data kosong mengimpor tiga berkas instalasi lalu menjalankan konfigurasi YSPP sekali lagi. Tidak ada tipe ganda. Ada 15 judul contoh, 10 eksemplar, nol anggota dan enam tipe termasuk Standard. Uji terbaru memverifikasi kelas 7, 8, dan 9 mendapat dua buku selama tujuh hari. Guru mendapat lima buku selama 14 hari. Alumni memiliki kuota nol. Tarif uang tipe sekolah baru nol. Standar uji ini belum disahkan sekolah. Tidak ada perubahan struktur tabel atau penggantian tipe anggota lama.

NIS fiktif berawalan nol tersimpan utuh. ID ganda dan tanggal lahir di masa depan ditolak. Dengan institusi SMP Uji dan tipe Kelas 8, tabel grafik peminjaman, partisipasi dan kunjungan menampilkan Kelas 8. Kunjungan tamu dipisahkan. Riwayat peminjaman mengikuti tipe pada waktu peminjaman bila tersedia, lalu memakai data anggota saat ini. Partisipasi dan kunjungan memakai tipe saat ini. Data periode lampau dapat berubah jika anggota pindah kelas.

Acuan kode `install/yspp-defaults.sql:13`, `admin/modules/membership/index.php:105`, `plugins/yspp_layanan/Validasi.php:53`, `plugins/visualisasi_data/lib/Kelas.php:8`, `plugins/visualisasi_data/lib/sections/VisSirkulasi.php:39`, `plugins/visualisasi_data/lib/sections/VisAnggota.php:54`, `plugins/visualisasi_data/lib/sections/VisLainnya.php:90`.

### R5 · TERUJI · Denda barang dan penggantian buku

Dicoba pencatatan dua buku tulis, penerimaan, pembatalan, penandaan buku hilang dan penyerahan buku pengganti. Kolom debit dan kredit seluruh catatan tersebut bernilai nol. Uji terpisah untuk fitur lama menerima debit dan kredit Rp500 tanpa mengubah catatan barang. Penerimaan pengganti buku menutup pinjaman terkait. Kode asli tetap berstatus MIS. Pengganti fisik harus didaftarkan dengan kode baru agar jumlah koleksi sesuai rak. Pembatalan tanda hilang memungkinkan pengembalian biasa. Kewajiban terbuka terlihat pada akun anggota yang sesuai dan tidak tampil di akun kedua. Tabel Visualisasi Data menampilkan status barang secara terpisah.

Kewajiban diputuskan oleh petugas, tanpa konversi otomatis hari keterlambatan menjadi barang. Fitur memakai tabel fines dan membutuhkan status MIS nonpinjam untuk kasus hilang. Saat pengganti diterima, tanggal penyelesaian dihitung sebagai pengembalian oleh statistik bawaan SLiMS. Jangan menghapus baris bernilai nol pada migrasi. Riwayat barang disimpan di sana.

Acuan kode `admin/modules/circulation/fines_list.php:144`, `plugins/yspp_layanan/barang.php:24`, `plugins/yspp_layanan/barang.php:80`, `lib/contents/member.inc.php:444`, `plugins/visualisasi_data/lib/sections/VisLainnya.php:106`.

### R6 · TERUJI · Kamera dan bahasa

Sebelumnya, formulir Tambah Anggota memerlukan lebar 422 dan 421 px di dua ukuran HP. Kini lebar halaman sama dengan layar 320, 390 atau 1280 px. Area kamera masing-masing 280, 350 dan 400 px. Kamera virtual Chromium menghasilkan foto 240 × 240, 160 × 240 dan 180 × 240. Tombol ulang membersihkan data foto. Pesan registrasi sistem dan pilihan berkas di formulir anggota diperiksa dalam bahasa Indonesia. Berkas JavaScript webcam diubah karena perhitungan area potong lama memakai piksel layar tanpa menyesuaikan skala kanvas. Bahasa seluruh layar ekstensi pihak ketiga belum diaudit.

Acuan kode `admin/admin_template/default/css/layanan.css:113`, `js/webcam.js:32`, `js/webcam.js:123`, `admin/modules/membership/index.php:651`, `admin/modules/system/index.php:90`.

### R7 · TERUJI · Cadangan, pengujian ulang dan pengemasan

Menu Sistem menghasilkan cadangan SQL dalam tar.gz. Cadangan dipulihkan ke basis data baru terisolasi dengan klien MariaDB. Jumlah baris dan hasil CHECKSUM TABLE EXTENDED cocok pada member, biblio, item, loan, loan_history, visitor_count, fines dan plugins. Tidak ada cadangan laboratorium di ZIP. Untuk cadangan manual, gambar dan dokumen perlu disalin terpisah. Pekerja terjadwal yang ditambahkan di atas juga menyertakan volume media.

Uji ulang meliputi pencarian dan keyboard, buku tamu, login dua peran, usulan, unduhan pinjaman, sirkulasi, formulir bibliografi serta menu plugin. PDF lengkap dari lebar 390 dan 1280 px masing-masing 21 halaman. Perender PDF membuka halaman 1, 9 dan 21. Pengujian instalasi Docker dengan Apache PHP 8.3, peranti fisik, data sekolah, aturan kelompok lengkap dan uji beban besar belum dilakukan. Status TERUJI di sini terbatas pada langkah rinci di atas.

Acuan `PANDUAN-UJI.md:14` dan `PANDUAN-UJI.md:65`. Bagian integritas di bawah membandingkan berkas dengan kedua arsip asli dan ZIP terdahulu.


### Perubahan dari versi 1 Januari

Dari 7.494 berkas pada paket pertama, 23 berkas berubah dan lima ditambahkan. Seluruh jalur sebelumnya tetap ada. Berkas yang diubah pada revisi ini mencakup dokumen berikut beserta modul, tema dan plugin yang terdaftar di bawah.

- `.gitignore`
- `LAPORAN.md`
- `RENCANA.md`
- `admin/admin_template/default/css/layanan.css`
- `admin/modules/bibliography/index.php`
- `admin/modules/bibliography/item.php`
- `admin/modules/circulation/circulation_action.php`
- `admin/modules/circulation/circulation_base_lib.inc.php`
- `admin/modules/circulation/fines_list.php`
- `admin/modules/circulation/index.php`
- `admin/modules/circulation/loan.php`
- `admin/modules/circulation/loan_list.php`
- `admin/modules/membership/index.php`
- `admin/modules/system/index.php`
- `install/yspp-defaults.sql`
- `js/webcam.js`
- `lib/contents/member.inc.php`
- `lib/detail.inc.php`
- `plugins/visualisasi_data/lib/sections/VisAnggota.php`
- `plugins/visualisasi_data/lib/sections/VisLainnya.php`
- `plugins/visualisasi_data/lib/sections/VisSirkulasi.php`
- `template/yspp/biblio_list_template.php`
- `template/yspp/parts/_home.php`

Lima berkas baru pada revisi ini

- `PANDUAN-UJI.md`
- `plugins/visualisasi_data/lib/Kelas.php`
- `plugins/yspp_layanan/Transaksi.php`
- `plugins/yspp_layanan/Validasi.php`
- `plugins/yspp_layanan/barang.php`

## Cakupan dan batas bukti

- Acuan lokal mencakup Peta Halaman YSPP SMP Pusri, Uji Alur Langkah 2, Sistem Desain Langkah 3, Audit UX Langkah 4, prototipe dan lembar uji sebelumnya. Rute dan kondisi diperiksa lagi pada sumber ZIP. Acuan tidak disalin ke folder aplikasi.
- **Sudah dicoba di browser** mencakup interaksi menggunakan Chromium headless melalui Playwright. Lebar layar 320 dan 390 px memakai emulasi sentuhan dengan tinggi 844 px, sementara 1280 px memakai tinggi 800 px. Fokus, nama kontrol, kotak elemen dan warna CSS diperiksa di DOM. Rasio menggunakan luminans relatif sRGB. Data transaksi dicocokkan dengan database fiktif. Pengujian web dibatasi ke loopback. Permintaan ke luar, termasuk pemeriksaan versi GitHub dan kutipan eksternal, diblokir.
- **Pemeriksaan kode dan berkas** meliputi nomor baris pada paket ini, pembacaan katalog gettext, pemeriksaan sintaks, konfigurasi, jalur plugin dan perbandingan ZIP. Di 7.7, elemen th dihasilkan setelah JavaScript berjalan dengan mempertahankan tautan urut. Pada 7.10, pengujian mencakup penemuan artikel dan ketersediaan panduan. Isi artikel tidak ditimpa.
- **Keputusan desain** mempertahankan susunan panel desktop 225 px dan ruang kerja 1.055 px pada layar 1.280 px. Warna, font, nama kontrol dan fokus berubah sesuai permintaan. Tidak ada klaim kesamaan setiap piksel dengan tampilan lama. Perkiraan kemudahan bagi pengguna awam masih perlu dibuktikan oleh siswa dan petugas.
- **Belum diuji** mencakup perangkat fisik, Safari, pembaca layar, pemindai barcode fisik, kondisi layanan ramai, semua kombinasi hak grup dan IP, denda terlambat, reservasi bersamaan, serta pembaruan dari database operasional. Pada pengujian awal digunakan admin lokal. Pada pengujian portal digunakan pula dua grup sekolah dan dua sesi browser mandiri untuk menguji penyimpanan bersamaan. Kajian ini tidak menyatakan kepatuhan WCAG penuh atau audit keamanan seluruh kode warisan. Tidak ada pengujian dengan pengguna asli.
- Pemeriksaan ulang dilakukan oleh pelaksana yang sama. Bagian 2 dari instruksi merupakan prosedur penilaian independen untuk sesi terpisah.

## Pemeriksaan utama dan keputusan teknis

1. **Dua menu galat 500.** Keduanya memanggil do_checkIP sebelum memuat pustakanya. Halaman plugin kini memuat pemeriksaan IP dan sesi serta memeriksa hak modul dan menu. Izin tulis dan validasi CSRF bawaan tetap diterapkan.
2. **Pencarian.** Pada mesin fuzzy, pilihan filter semula tercentang tetapi judul tanpa PDF atau audio tetap muncul. Penyaringan kandidat sekarang berlangsung sebelum paginasi. Data dengan dan tanpa indeks diuji. Judul tanpa tahun tidak disisihkan hanya karena rentang tahun bawaan. Hitungan ketersediaan mengecualikan pinjaman aktif serta eksemplar berstatus nonpinjam. Hitungan ini belum memeriksa kelayakan anggota tertentu.
3. **Bibliografi.** Permintaan sesudah simpan dapat tidak memiliki QUERY_STRING. Formulir kini memakai alamat modul lokal dan nilai kosong aman. Saat belum ada pola tersimpan, pilihan menggunakan pola bawaan B00000. Nomor eksemplar berurutan, penyimpanan memakai parameter terikat, dan kegagalan sebagian menghasilkan pesan. Judul saja dapat disimpan jika jumlah kosong. Beberapa tabel bawaan memakai MyISAM, sehingga hasil impor massal tetap perlu dicocokkan.
4. **Sirkulasi dan anggota.** Tujuan login dibangun ulang sebagai jalur relatif untuk usulan, detail buku dan dua jenis lampiran. Token khusus Pengembalian Kilat diperiksa pada sesi petugas. Tombol Simpan dan pengingat membedakan pinjaman sementara dari pengembalian yang langsung tercatat.
5. **Pemasangan.** Tiga skrip SQL diimpor berurutan pada database uji kosong. Bagian pembuatan konfigurasi dan sandi awal dari entrypoint dijalankan dengan direktori lokal pengganti. Login berhasil dan ketiga plugin dapat diaktifkan dari panel. Konfigurasi DB tidak lagi dicetak utuh di log. Tidak ada perubahan definisi tabel, kolom, indeks atau migrasi plugin. Tabel tambahan yang dibuat ketika plugin diaktifkan mengikuti migrasi asli masing-masing.
6. **Laporan lama.** Arsip sumber memuat hasil cetak dari lingkungan lain, termasuk daftar anggota dan penanda konflik penggabungan. Ketiga jalur HTML dipertahankan dengan informasi awal tanpa data. SLiMS berhasil menulis ulang laporan koleksi, peminjaman dan keanggotaan pada salinan uji. Jangan bagikan isi files/reports dari instalasi operasional.

## Riwayat integritas paket sebelum penambahan portal

Sumber utama `YSPP-SMP-Pusri-develop.zip` berisi **7.469 berkas**. Komentar Git pada arsip memuat `bc7956235dcd6919210519292502f86b6c927bd2`. Nilai SHA-256 sumber adalah `75ae65f146edb6dda496a784d231a9e4c4d1464872cd14313837ecba6cebe338`.

Arsip utama belum berisi Visualisasi Data. Seluruh 17 berkas dari `visualisasi_data.zip` disatukan pada jalur aslinya. Sepuluh berkas plugin itu tetap identik. Ada 13 berkas baru di luar isi kedua sumber, termasuk tiga dokumen Markdown.

- Total versi sebelum portal setelah ekstraksi ke direktori kosong **7.499 berkas**. Angka di bagian riwayat ini hanya berlaku pada versi tersebut. Semua jalur berkas asli ada. Sebanyak 7.412 berkas sumber utama identik byte demi byte dan 57 diubah. Tidak ada berkas berukuran nol.
- Pemeriksaan akhir mencakup CRC ZIP, jalur ganda, perbandingan isi setiap berkas hasil ekstraksi terhadap direktori pengemasan, serta pencocokan 59 butir beserta rujukannya. Pemeriksaan ini mendeteksi kehilangan dan pemotongan saat pengemasan. Tidak ada riwayat Git, `.env`, `config/database.php`, `config/env.php`, hasil transaksi uji, atau salinan database pengguna. `.env.example`, skema instalasi dan data contoh distribusi tetap disertakan.
- Sintaks lolos pada 53 berkas PHP dengan PHP 8.4, tujuh berkas JavaScript dengan Node, serta `entrypoint.sh` dengan `sh -n`. Angka ini meliputi berkas berubah dan plugin tambahan. Sebanyak 23 skrip dalam halaman hasil render juga diperiksa dengan Node. Katalog biner mempertahankan 1.931 kunci. Aturan Git diuji pada jalur baru bertingkat di tema dan plugin dengan `git check-ignore --no-index`.
- Uji unduhan lengkap diulang di kedua lebar 390 dan 1280 px. PDF dapat dibuka dengan 21 halaman. Halaman awal, tengah dan akhir diperiksa melalui perender PDF. Banyak grafik disajikan sebagai gambar. Untuk membaca ringkasan grafik menggunakan teknologi bantu, gunakan tampilan web.

## Daftar perubahan sebelum penambahan portal

### Inti SLiMS dan modul admin

Perubahan di bawah menyentuh pemrosesan data, formulir, target login, pencarian, bahasa serta alur sirkulasi yang tidak seluruhnya dikelola oleh tema. Kode `js/gui.js` tetap seperti bawaan. Penyesuaian kontrol dinamis berada di tema admin.

- `admin/modules/bibliography/index.php`
- `admin/modules/bibliography/item.php`
- `admin/modules/circulation/ajax_action.php`
- `admin/modules/circulation/circulation_action.php`
- `admin/modules/circulation/circulation_base_lib.inc.php`
- `admin/modules/circulation/fines_list.php`
- `admin/modules/circulation/index.php`
- `admin/modules/circulation/loan.php`
- `admin/modules/circulation/loan_list.php`
- `admin/modules/circulation/quick_return.php`
- `admin/modules/membership/index.php`
- `admin/modules/system/index.php`
- `js/webcam.js`
- `lib/SearchEngine/DefaultEngine.php`
- `lib/SearchEngine/FuzzySearchEngine.php`
- `lib/SearchEngine/SearchFilter.php`
- `lib/Visitor.php`
- `lib/contents/default.inc.php`
- `lib/contents/login.inc.php`
- `lib/contents/member.inc.php`
- `lib/contents/visitor.inc.php`
- `lib/detail.inc.php`
- `lib/lang/locale/id_ID/LC_MESSAGES/messages.mo`
- `lib/lang/locale/id_ID/LC_MESSAGES/messages.po`

### Tema, plugin bawaan, penyiapan aplikasi dan hasil cetak

- `.dockerignore`
- `.gitignore`
- `admin/admin_template/default/index_template.inc.php`
- `admin/admin_template/notemplate_page_tpl.php`
- `docker-compose.yml`
- `entrypoint.sh`
- `files/reports/biblio_stat_print_result.html`
- `files/reports/loan_stat_print_result.html`
- `files/reports/member_stat_print_result.html`
- `plugins/dashboard_perpus/dashboard.php`
- `plugins/usulan_buku/pages/admin_usulan.php`
- `template/yspp/assets/js/app.js`
- `template/yspp/biblio_list_template.php`
- `template/yspp/detail_template.php`
- `template/yspp/parts/_home.php`
- `template/yspp/parts/_navbar.php`
- `template/yspp/parts/_result-search.php`
- `template/yspp/parts/_search-form.php`
- `template/yspp/parts/footer.php`
- `template/yspp/parts/header.php`
- `template/yspp/tinfo.inc.php`
- `template/yspp/visitor_template.php`

### Berkas yang sejak awal berukuran nol

Kesebelas jalur berikut dipertahankan. Berkas informasi tema dan indeks PHP tetap pasif saat disertakan. Halaman HTML kosong memiliki struktur HTML tanpa tampilan baru. CSS kartu menjaga bagian kartu tetap utuh saat dicetak. Pemetaan karakter biner mPDF dibuat ulang dari font DejaVu Serif Condensed bawaan. Ukurannya 196.608 byte. Pemeriksaan mencakup pencocokan 63 karakter dan pembuatan PDF yang teksnya terbaca kembali.

- `admin/admin_template/akasia-dz/tinfo.inc.php`
- `admin/admin_template/akasia/tinfo.inc.php`
- `admin/admin_template/nightmode/tinfo.inc.php`
- `admin/blank.html`
- `files/membercard/classic/style.css`
- `indexing_engine/index.html`
- `indexing_engine/index.php`
- `lib/SimpleImage/index.html`
- `lib/SimpleImage/index.php`
- `lib/contents/empty.html`
- `lib/mpdf/tmp/mpdf/ttfontdata/dejavuserifcondensed.gid.dat`

### Berkas baru di luar arsip sumber

- `LAPORAN.md`
- `PANDUAN-UJI.md`
- `RENCANA.md`
- `admin/admin_template/default/css/layanan.css`
- `admin/admin_template/default/js/layanan.js`
- `install/yspp-defaults.sql`
- `plugins/visualisasi_data/lib/Kelas.php`
- `plugins/yspp_layanan/Transaksi.php`
- `plugins/yspp_layanan/Validasi.php`
- `plugins/yspp_layanan/barang.php`
- `template/yspp/assets/css/layanan.css`
- `template/yspp/assets/css/tokens.css`
- `template/yspp/assets/js/layanan.js`

### Berkas Visualisasi Data yang disesuaikan

- `plugins/visualisasi_data/assets/app.css`
- `plugins/visualisasi_data/assets/app.js`
- `plugins/visualisasi_data/index.php`
- `plugins/visualisasi_data/lib/app.view.php`
- `plugins/visualisasi_data/lib/sections/VisAnggota.php`
- `plugins/visualisasi_data/lib/sections/VisLainnya.php`
- `plugins/visualisasi_data/lib/sections/VisSirkulasi.php`

### Berkas Visualisasi Data yang disalin utuh

- `plugins/visualisasi_data/README.md`
- `plugins/visualisasi_data/assets/vendor/LICENSE-echarts.txt`
- `plugins/visualisasi_data/assets/vendor/LICENSE-jspdf.txt`
- `plugins/visualisasi_data/assets/vendor/NOTICE-echarts.txt`
- `plugins/visualisasi_data/assets/vendor/echarts.min.js`
- `plugins/visualisasi_data/assets/vendor/jspdf.umd.min.js`
- `plugins/visualisasi_data/lib/VisBase.php`
- `plugins/visualisasi_data/lib/VisReport.php`
- `plugins/visualisasi_data/lib/sections/VisKoleksi.php`
- `plugins/visualisasi_data/visualisasi_data.plugin.php`

## Daftar uji manual sebelum dipakai di sekolah

Jalankan pada salinan lokal dengan data fiktif. Periksa lebar 320, 390 dan 1280 px. Ulangi alur utama pada HP fisik dan keyboard tanpa mouse. Catat ukuran layar, hasil, pesan yang muncul dan tangkapan layar jika gagal.

1. **Instalasi baru.** Pastikan kontainer berjalan, halaman awal memakai YSPP, bahasa Indonesia aktif, login admin berhasil dan ketiga plugin bisa diaktifkan. Hentikan lalu nyalakan lagi. Pastikan sandi dan data uji bertahan.
2. **Pencarian.** Ketik judul uji. Pilih Pengarang dan Subjek lewat Tab dan Enter, coba Escape serta Tutup. Pakai dua filter sebelum menekan Terapkan. Coba kombinasi kosong dan pulihkan hasil. Cocokkan ketersediaan sebelum dan sesudah peminjaman.
3. **Buku Tamu.** Coba ID salah, ID benar, tamu tanpa instansi, lalu tamu lengkap. Periksa fokus dan nilai isian saat terjadi kesalahan. Tekan dua kali, lalu periksa jumlah kunjungan. Ulangi dengan pemindai sekolah.
4. **Anggota.** Buka Usulkan Buku saat belum login, masuk dan kirim satu usulan. Pastikan kembali ke formulir yang tepat. Buka pinjaman, cocokkan tanggal, lalu unduh daftar. Keluar dan pastikan siswa berikutnya tidak melihat akun sebelumnya.
5. **Bibliografi.** Dari menu HP, tambahkan satu judul tanpa eksemplar, lalu judul lain dengan dua eksemplar. Pastikan kedua kode unik dan editor terbuka tanpa pesan galat. Periksa label, tombol sunting, pengurutan serta gulir tabel dengan keyboard.
6. **Sirkulasi.** Mulai transaksi, tambahkan dua kode, hapus satu dari antrean, lalu simpan. Pastikan angka sementara ikut berubah. Kembalikan satu lewat Pinjaman Saat Ini. Pinjam lagi dan gunakan Pengembalian Kilat. Cocokkan tanggal bukti dan status buku.
7. **Laporan.** Buka Usulan Buku dan Dashboard Perpustakaan. Dari Pelaporan buka Visualisasi Data, ubah periode, unduh bagian dan PDF lengkap, lalu kembali ke Pelaporan. Cocokkan angka dengan data uji. Buat ulang ketiga laporan cetak statistik.
8. **Izin dan akses.** Uji akun petugas terbatas, sesi kedaluwarsa dan batas IP sesuai konfigurasi lokal sekolah. Pastikan tindakan yang tidak diizinkan ditolak, token lama tidak menyimpan transaksi, dan tautan login tidak mengalihkan ke situs lain. Uji fokus dan nama kontrol dengan pembaca layar.
9. **Isi situs.** Pastikan Pustakawan masih berisi profil, footer tidak mengarah ke layanan kosong, lalu sesuaikan artikel Bantuan sesuai panduan di atas. Kembalikan data contoh ke kondisi awal sebelum uji siswa berikutnya.

## Verifikasi setiap butir

Nomor sesudah nama berkas menunjukkan baris acuan pada isi ZIP ini. Untuk berkas biner, gunakan hasil pembacaan katalog. TERUJI menyatakan skenario yang tercantum dijalankan dalam batas lingkungan di atas. TIDAK PERLU berarti perilaku yang diminta sudah tersedia pada sumber.

| Nomor | Butir | Status | Bukti |
|---|---|---|---|
| 1.1 | Token desain sebagai variabel CSS | TERUJI | `template/yspp/assets/css/tokens.css:3`, `template/yspp/assets/css/tokens.css:7`, `template/yspp/parts/header.php:86`, `admin/admin_template/default/index_template.inc.php:72`, `plugins/visualisasi_data/lib/app.view.php:9`. Buka publik, admin, dan panel grafik. Periksa CSS terhitung. Warna aksi #1E40AF dan tinggi kontrol 48 px berlaku di ketiganya. |
| 1.2 | Gaya tombol, isian, pesan, dan fokus keyboard seragam | TERUJI | `template/yspp/assets/css/tokens.css:13`, `template/yspp/assets/css/tokens.css:37`, `template/yspp/assets/css/tokens.css:30`, `template/yspp/assets/css/layanan.css:3`, `admin/admin_template/default/css/layanan.css:3`. Tekan Tab dari pencarian. Fokus tombol bergaris 3 px. Periksa isian login, tombol transaksi dan konfirmasi kembali. Tinggi kontrol utama 48 px dan status memakai warna tersendiri. |
| 1.3 | Kontras teks tombol Kirim Usulan minimal 4,5:1 | TERUJI | `template/yspp/assets/css/tokens.css:20`, `plugins/usulan_buku/pages/opac_usulan.php:169`. Masuk dengan anggota yang masih punya kuota. Ukur Kirim Usulan sebelum diklik. Putih pada #1E40AF menghasilkan 8,72:1. |
| 1.4 | Kontras teks tombol Masuk petugas minimal 4,5:1 | TERUJI | `template/yspp/assets/css/tokens.css:20`, `lib/contents/login.inc.php:240`. Buka lewat pintasan beranda. Ukur Masuk Petugas saat diam di 320, 390 dan 1280 px. Rasio 8,72:1. |
| 1.5 | Kontras teks tombol Mulai Transaksi minimal 4,5:1 | TERUJI | `template/yspp/assets/css/tokens.css:19`, `admin/modules/circulation/index.php:74`. Masuk ke Sirkulasi. Ukur Mulai Transaksi di tiga lebar. Putih pada biru, 8,72:1. |
| 1.6 | Kontras pesan "Data kosong." minimal 4,5:1 | TERUJI | `template/yspp/parts/_result-search.php:80`, `template/yspp/assets/css/layanan.css:119`. Cari AtlasAAAA. Periksa warna judul saat tidak ada hasil. #142B45 pada putih, 14,37:1. |
| 1.7 | Kontras tombol Unduh pinjaman minimal 4,5:1 | TERUJI | `template/yspp/assets/css/layanan.css:3`, `lib/contents/member.inc.php:438`. Buka pinjaman aktif dan ukur tombol unduh. Biru pada putih, 8,72:1. Ketukan HP menghasilkan current_loan.html yang berisi data. |
| 1.8 | Kontras garis tepi isian minimal 3:1 | TERUJI | `template/yspp/assets/css/tokens.css:4`, `template/yspp/assets/css/tokens.css:14`, `template/yspp/assets/css/layanan.css:8`. Periksa borderTopColor dan latar isian akun petugas. #74859B pada putih, 3,77:1. |
| 2.1 | Menu samping 225 px bisa dibuka dan ditutup | TERUJI | `admin/admin_template/default/index_template.inc.php:81`, `admin/admin_template/default/index_template.inc.php:89`, `admin/admin_template/default/css/layanan.css:22`, `admin/admin_template/default/js/layanan.js:16`. Ketuk Menu pada 320 dan 390 px. Lebar panel 225 px. Tutup lewat tombol dan Escape. Fokus kembali ke Menu. |
| 2.2 | Menu tertutup setelah memilih | TERUJI | `admin/admin_template/default/js/layanan.js:18`, `admin/admin_template/default/js/layanan.js:19`. Pilih Pengembalian Kilat, Tambah Bibliografi Baru dan Visualisasi Data di panel HP. Setelah setiap pilihan, panel tersembunyi. |
| 2.3 | Header tidak menutupi Pengembalian Kilat | TERUJI | `admin/admin_template/default/css/layanan.css:14`, `admin/modules/circulation/quick_return.php:91`. Buka Pengembalian Kilat dari panel, isi kode, lalu ketuk pengembalian. Isian dan tombol dapat dijangkau di bawah header pada kedua lebar HP. |
| 2.4 | Tombol Simpan tetap terjangkau dengan sentuhan | TERUJI | `admin/admin_template/default/css/layanan.css:50`, `admin/modules/bibliography/index.php:784`, `template/yspp/assets/css/tokens.css:19`. Gulir dari jumlah eksemplar lalu ketuk Simpan lewat emulasi sentuhan 320 dan 390 px. Tombol 48 px membuka editor rekaman yang baru tersimpan. |
| 2.5 | Label di atas isian | TERUJI | `admin/admin_template/default/css/layanan.css:41`, `admin/admin_template/default/css/layanan.css:46`, `admin/modules/bibliography/index.php:832`. Bandingkan koordinat baris Judul. Pada 390 px, label berakhir di y=700 dan isian dimulai di y=708. Di 320 px lebar isian 280 px. |
| 2.6 | Tabel lebar bergulir di dalam wadahnya | TERUJI | `admin/admin_template/default/css/layanan.css:8`, `admin/admin_template/default/js/layanan.js:63`, `admin/admin_template/notemplate_page_tpl.php:25`. Buka daftar bibliografi. Lebar tabel melampaui wadah 296 dan 366 px. Periksa overflow-x dan scrollWidth halaman. Hanya wadah tabel yang bergulir mendatar. |
| 2.7 | Visualisasi Data memakai lebar penuh, periode tidak terpotong, ada tombol kembali | TERUJI | `admin/admin_template/default/css/layanan.css:56`, `plugins/visualisasi_data/assets/app.css:62`, `plugins/visualisasi_data/index.php:107`, `plugins/visualisasi_data/lib/app.view.php:13`, `plugins/visualisasi_data/assets/app.js:3`. Buka grafik. Lebar bingkai 320 dan 390 px, pilihan periode 296 dan 366 px. Klik Kembali ke Pelaporan di HP membuka Statistik Koleksi. Unduh dua PDF lengkap. |
| 2.8 | Di 320 px isian terbaca tanpa geser halaman, dan tampilan desktop tidak berubah | TERUJI | `admin/admin_template/default/css/layanan.css:13`, `admin/admin_template/default/css/layanan.css:49`, `admin/admin_template/default/index_template.inc.php:147`, `admin/admin_template/notemplate_page_tpl.php:24`. Bandingkan Judul, Sirkulasi, dan daftar pada 320 serta 1280 px. Tidak ada gulir halaman mendatar. Desktop mempertahankan panel samping dan susunan dua kolom. Warna dan tipografi mengikuti token baru. |
| 3.1 | "Jatuh Tempo" dan "Dikembalikan pada" tampil terpisah (kolom "Tanggal Kembali" sekarang terjemahan "Due Date") | TERUJI | `admin/modules/circulation/circulation_action.php:339`, `admin/modules/circulation/circulation_action.php:377`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.po:816`, `admin/modules/circulation/quick_return.php:90`, `admin/modules/circulation/ajax_action.php:38`. Kembalikan F390 via Kilat. Cocokkan dua bidang dengan baris loan. Jatuh tempo 5 Januari 2027 dan dikembalikan 1 Januari 2027. |
| 3.2 | Salah ketik "berhasi" diperbaiki | TERUJI | `lib/lang/locale/id_ID/LC_MESSAGES/messages.po:3640`, `admin/modules/circulation/circulation_action.php:379`. Cari terjemahan frasa pada katalog hasil dan baca bukti F390. Kata yang muncul adalah “berhasil”. |
| 3.3 | Pesan sukses terbaca jelas | TERUJI | `admin/modules/circulation/circulation_action.php:379`, `admin/admin_template/default/css/layanan.css:75`, `template/yspp/assets/css/tokens.css:30`. Periksa konfirmasi setelah pengembalian. Status muncul bersama kode eksemplar. Kontras terukur 6,76:1. |
| 3.4 | messages.mo diperbarui bila messages.po diubah | TERUJI | `lib/lang/locale/id_ID/LC_MESSAGES/messages.po:816`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.po:3640`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.mo` (biner). Buka berkas biner dengan GNUTranslations dan bandingkan dengan arsip awal. Ke-1.931 kunci sama. Tepat dua nilai berubah, termasuk Due Date. Tabel akun menampilkan Jatuh Tempo. |
| 4.1 | Pengarang dan Subjek bisa dijangkau dengan Tab dan dipilih dengan Enter | TERUJI | `template/yspp/parts/_search-form.php:37`, `template/yspp/assets/js/app.js:18`, `template/yspp/assets/js/app.js:66`. Ketik Atlas lalu Tab ke Pengarang dan tekan Enter. Ulangi untuk Subjek. URL berisi author=Atlas atau subject=Atlas sesuai tombol. |
| 4.2 | Ada tombol Tutup | TERUJI | `template/yspp/parts/_search-form.php:34`, `template/yspp/assets/js/app.js:53`. Buka pilihan dengan panah bawah. Tekan Enter pada Tutup. Panel hilang dan kolom pencarian mendapat fokus. |
| 4.3 | Escape menutup panel dan mengembalikan fokus | TERUJI | `template/yspp/parts/_search-form.php:14`, `template/yspp/assets/js/app.js:56`. Saat pilihan terbuka, tekan Escape di tiga lebar. Panel tidak terlihat dan activeElement kembali ke search-input. |
| 4.4 | Panel tertutup saat fokus keluar dan tidak menutupi pintasan | TERUJI | `template/yspp/parts/_search-form.php:14`, `template/yspp/assets/js/app.js:59`, `template/yspp/assets/css/layanan.css:49`. Tekan Tab hingga Jelajahi Buku. Panel menutup saat fokus keluar. Ketika terbuka, batas bawah panel berada di atas pintasan. |
| 5.1 | Buku Tamu (?p=visitor) ada di navigasi dan beranda | TERUJI | `template/yspp/parts/_navbar.php:11`, `template/yspp/parts/_home.php:32`. Periksa menu dan pintasan beranda pada tiga lebar, lalu ketuk Buku Tamu. Halaman visitor menampilkan pilihan Anggota dan Tamu. |
| 5.2 | Masuk Petugas (?p=login) ada di navigasi dan beranda | TERUJI | `template/yspp/parts/_navbar.php:12`, `template/yspp/parts/_home.php:33`. Buka Masuk Petugas dari beranda. Cek dua isian lalu login pada HP dan instalasi uji desktop. Panel admin terbuka. |
| 5.3 | Halaman Pustakawan tetap berisi profil | TIDAK PERLU | `template/yspp/parts/_navbar.php:17`, `lib/contents/librarian.inc.php:35`. Target lama tetap librarian. Kode mengambil profil pengguna tipe 1 atau 2. Klik Pustakawan membuka Profil Pustakawan. Profil nyata tidak tersedia di data uji. |
| 6.1 | Jalur Anggota dan Tamu terpisah | TERUJI | `template/yspp/visitor_template.php:116`, `lib/contents/visitor.inc.php:51`, `lib/Visitor.php:76`. Pilih anggota lalu ketik ID tidak dikenal dan coba ID valid. Pindah ke Tamu, isi nama dan asal. Kunjungan valid tercatat sesuai jenis. |
| 6.2 | Tombol bertuliskan "Catat kunjungan" | TERUJI | `template/yspp/visitor_template.php:78`. Periksa teks tombol di kedua jalur. Ketuk untuk tamu dan tekan Enter untuk anggota. Masing-masing mendapat konfirmasi. |
| 6.3 | Isian hanya dikosongkan setelah berhasil | TERUJI | `template/yspp/visitor_template.php:187`, `template/yspp/visitor_template.php:200`, `lib/contents/visitor.inc.php:73`. Kirim ID SALAH dan tamu tanpa instansi. Nilai tetap tersedia. Lengkapi isian dan kirim kembali. Isian kosong setelah konfirmasi berhasil. |
| 6.4 | Kesalahan muncul di dekat kolom, fokus ke kolom itu, dengan role="status" | TERUJI | `template/yspp/visitor_template.php:70`, `template/yspp/visitor_template.php:154`, `template/yspp/visitor_template.php:203`, `lib/contents/visitor.inc.php:65`. Periksa role status serta activeElement setelah salah ID dan setelah instansi kosong. Fokus ke ys-visit-id lalu ys-org, pesan berada di dekat isian masing-masing. |
| 6.5 | Kirim ganda dicegah | TERUJI | `template/yspp/visitor_template.php:160`, `template/yspp/visitor_template.php:174`, `lib/contents/visitor.inc.php:46`. Panggil requestSubmit dua kali beruntun pada form tamu di setiap ukuran. Hitung kunjungan per nama fiktif di visitor_count. Hasil satu baris per percobaan. |
| 7.1 | Login petugas: 2 isian punya nama | TERUJI | `lib/contents/login.inc.php:214`, `lib/contents/login.inc.php:216`. Buka Masuk Petugas. Pencarian melalui label menemukan masing-masing satu isian Nama pengguna dan Kata sandi. |
| 7.2 | Hasil pencarian: 4 kontrol punya nama (tahun awal, tahun akhir, urutan, ubah tampilan) | TERUJI | `lib/SearchEngine/SearchFilter.php:167`, `lib/SearchEngine/SearchFilter.php:171`, `template/yspp/parts/_result-search.php:52`, `template/yspp/parts/_result-search.php:57`, `template/yspp/parts/_result-search.php:64`. Buka filter pencarian dan periksa nama kedua tahun, urutan dan pengubah tampilan. Setelah beralih ke kisi, nama aksi berubah menjadi Ubah tampilan ke daftar. |
| 7.3 | Sirkulasi: isian ID anggota dan ID eksemplar punya nama | TERUJI | `admin/modules/circulation/index.php:65`, `admin/modules/circulation/loan.php:173`, `admin/modules/circulation/quick_return.php:89`. Periksa properti labels pada Mulai Transaksi, Peminjaman dan Pengembalian Kilat. Muncul ID anggota, ID eksemplar atau kode batang, dan ID eksemplar. |
| 7.4 | Daftar bibliografi: kolom cari, pilihan ruas, dan kotak pilih punya nama | TERUJI | `admin/modules/bibliography/index.php:662`, `admin/modules/bibliography/index.php:663`, `admin/admin_template/default/js/layanan.js:56`. Buka daftar. Nama Cari bibliografi dan Ruas pencarian ditemukan. Pada pemeriksaan akhir 11 kotak centang punya nama Pilih diikuti judul. |
| 7.5 | Tambah bibliografi: judul, edisi, dan pola kode eksemplar punya nama | TERUJI | `admin/modules/bibliography/index.php:832`, `admin/modules/bibliography/index.php:847`, `admin/modules/bibliography/index.php:877`. Buka Tambah Bibliografi Baru lewat menu. Periksa nama ketiga kontrol saat form dimuat melalui AJAX. Isi judul, edisi dan pilih B00000 lalu simpan. |
| 7.6 | Atribut lang sesuai bahasa aktif | TERUJI | `template/yspp/parts/header.php:13`, `template/yspp/parts/header.php:18`, `admin/admin_template/default/index_template.inc.php:2`, `admin/admin_template/notemplate_page_tpl.php:3`, `plugins/visualisasi_data/lib/app.view.php:3`. Periksa documentElement.lang. Publik id-ID berubah ke en-US setelah berganti bahasa. Panel petugas id-ID. Plugin grafik khusus Indonesia memakai id. |
| 7.7 | Kepala tabel pinjaman dan bibliografi memakai th dengan scope | TERUJI | `template/yspp/assets/js/layanan.js:6`, `template/yspp/parts/footer.php:112`, `admin/admin_template/default/js/layanan.js:44`, `admin/admin_template/default/css/layanan.css:79`. Hitung th[scope=col] setelah JavaScript berjalan. Ada empat pada pinjaman siswa dan tujuh pada bibliografi. Tautan pengurutan tetap berada di kepala tabel. |
| 7.8 | Ikon sunting bernama "Sunting [judul]" | TERUJI | `admin/admin_template/default/js/layanan.js:53`, `admin/admin_template/default/js/layanan.js:54`. Periksa tautan melalui peran dan nama. Contoh “Sunting Petualangan Pulau Kabut”. Pemeriksaan akhir menemukan 11 nama untuk 11 judul. |
| 7.9 | Uraian grafik berbahasa Indonesia | TERUJI | `plugins/visualisasi_data/assets/app.js:280`, `plugins/visualisasi_data/assets/app.js:265`. Periksa aria-label grafik setelah ECharts selesai merender pada 390 dan 1280 px. Ringkasan diawali “Aktivitas perpustakaan. Tertinggi pada” dan memuat jumlah kunjungan. |
| 7.10 | Artikel Bantuan berbahasa Indonesia, atau dijelaskan cara mengubahnya lewat menu Konten | TERUJI | `LAPORAN.md:135`. Buka Sistem → Konten di HP dan desktop. Artikel Help On Usage dengan jalur help ditemukan. Instruksi dan teks pengganti tercantum di laporan. Isi database sekolah tidak diubah. |
| 8.1 | Pinjaman di HP berbentuk kartu berisi judul, kode, dan jatuh tempo | TERUJI | `template/yspp/assets/css/layanan.css:83`, `template/yspp/assets/js/layanan.js:14`, `lib/contents/member.inc.php:852`. Masuk dengan UJI1280. Di 320 dan 390 px, kartu menampilkan Penjelajah Sungai Biru, F1280, tanggal pinjam, dan jatuh tempo 2027-01-05. Desktop tetap bertabel. |
| 8.2 | Setelah login dari Usulan Buku, siswa kembali ke formulir | TERUJI | `plugins/usulan_buku/pages/opac_usulan.php:31`, `lib/contents/member.inc.php:93`, `lib/contents/member.inc.php:147`, `lib/contents/member.inc.php:1095`. Pilih Usulkan Buku lalu Masuk sebagai Anggota. Ketiga ukuran kembali ke usulan_buku. Akun dengan kuota berhasil mengirim, akun dengan 3 dari 3 usulan mendapat penjelasan batas. |
| 8.3 | Redirect ke domain lain ditolak | TERUJI | `lib/contents/member.inc.php:95`, `lib/contents/member.inc.php:100`, `lib/contents/member.inc.php:114`. Uji tujuan https eksternal dan tujuan berawalan dua garis miring. Setelah login, keduanya berakhir di akun lokal. Tujuan detail lokal dengan id=1 dan #comment tetap terbuka. |
| 9.1 | Di HP, jumlah hasil dan buku tampil lebih dulu | TERUJI | `template/yspp/parts/_result-search.php:38`, `template/yspp/assets/css/layanan.css:94`, `template/yspp/assets/css/layanan.css:130`. Cari Atlas. Jumlah hasil mendahului ringkasan filter dan judul terlihat tanpa membuka filter. Pada 390 px status buku berada di y=428 dari tinggi 844 px. |
| 9.2 | Filter bisa dilipat | TERUJI | `template/yspp/parts/_result-search.php:39`, `template/yspp/assets/js/layanan.js:42`, `template/yspp/assets/css/layanan.css:96`. Buka dan tutup filter lewat ringkasannya. Awalnya tertutup di 320 dan 390 px, terbuka di 1280 px. |
| 9.3 | Beberapa filter diterapkan sekaligus lewat tombol | TERUJI | `template/yspp/assets/js/layanan.js:25`, `template/yspp/assets/js/layanan.js:40`, `lib/SearchEngine/SearchFilter.php:234`, `lib/contents/default.inc.php:75`, `lib/SearchEngine/FuzzySearchEngine.php:533`, `lib/SearchEngine/DefaultEngine.php:342`. Centang Sirkulasi dan Text. URL tetap sampai tombol ditekan lalu kedua pilihan bertahan. PDF dan Audio mengosongkan hasil Atlas tanpa lampiran, termasuk di tiga lebar. Ulangi tanpa indeks pada instalasi baru. |
| 9.4 | Area sentuh filter 44-48 px | TERUJI | `template/yspp/assets/css/layanan.css:100`, `template/yspp/assets/css/layanan.css:135`. Ukur getBoundingClientRect pada ringkasan dan label pilihan. Tinggi keduanya 48 px di 320, 390 serta 1280 px. Ketuk teks untuk memilih. |
| 9.5 | Ketersediaan terlihat di kartu hasil | TERUJI | `template/yspp/biblio_list_template.php:87`, `template/yspp/biblio_list_template.php:88`, `template/yspp/biblio_list_template.php:210`, `template/yspp/parts/_home.php:41`, `template/yspp/assets/css/layanan.css:116`. Periksa kartu daftar dan kisi. Atlas Langit Pagi menampilkan 2 eksemplar. Penjelajah Sungai Biru memiliki 2 salinan dengan 1 pinjaman aktif dan menunjukkan 1 tersedia. |
| 9.6 | Hasil kosong memberi Ubah pencarian dan Hapus filter | TERUJI | `template/yspp/parts/_result-search.php:82`, `template/yspp/parts/_result-search.php:14`, `template/yspp/assets/js/layanan.js:46`. Pilih filter tanpa kecocokan. Ubah pencarian memfokuskan search-input. Hapus filter mempertahankan Atlas dan menampilkan kembali buku. Untuk kata tanpa kecocokan, pesan tetap informatif. |
| 10.1 | Simpan berwarna aksi utama, merah hanya untuk hapus | TERUJI | `admin/modules/circulation/circulation_action.php:569`, `admin/modules/bibliography/index.php:784`, `template/yspp/assets/css/tokens.css:19`, `template/yspp/assets/css/tokens.css:28`. Ukur kedua Simpan pada tiga lebar. Putih pada biru 8,72:1, tinggi 48 px. Di daftar pinjaman sementara Hapus berwarna merah. |
| 10.2 | Jumlah transaksi belum disimpan ditampilkan | TERUJI | `admin/modules/circulation/circulation_action.php:557`, `admin/modules/circulation/circulation_action.php:559`, `admin/modules/circulation/loan.php:187`. Mulai pinjaman baru. Angka berubah dari 0 ke 1 ketika eksemplar ditambahkan. MariaDB mencatat 0 pinjaman aktif untuk kode itu sebelum Simpan, 1 setelah Simpan. Transaksi berikutnya mulai dari 0. |
| 10.3 | Pengingat berbahasa Indonesia | TERUJI | `admin/modules/circulation/circulation_action.php:560`, `admin/modules/circulation/circulation_action.php:569`. Baca pengingat di panel, tekan Simpan transaksi dan periksa dialog konfirmasi dalam bahasa Indonesia. Setelah konfirmasi panel kembali ke ID anggota. |
| 11.1 | Tautan footer Layanan (?p=services) berfungsi atau dihapus | TERUJI | `template/yspp/parts/footer.php:40`, `template/yspp/parts/footer.php:41`. Sebelum perubahan, services menampilkan kesalahan dan tidak ada artikel services. Periksa footer akhir pada tiga ukuran. Tautan rusak hilang, Buku Tamu dan Bantuan tersedia. |
| 11.2 | Menu Usulan Buku petugas bisa dibuka | TERUJI | `plugins/usulan_buku/usulan_buku.plugin.php:17`, `plugins/usulan_buku/pages/admin_usulan.php:26`, `plugins/usulan_buku/pages/admin_usulan.php:30`, `plugins/usulan_buku/pages/admin_usulan.php:37`. Sebelum perbaikan, galat 500 akibat do_checkIP belum dimuat. Buka Bibliografi → Usulan Buku di 390 dan 1280 px. Data contoh tampil. Instalasi baru menampilkan keadaan kosong. |
| 11.3 | Menu Dashboard Perpustakaan bisa dibuka | TERUJI | `plugins/dashboard_perpus/dashboard_perpus.plugin.php:8`, `plugins/dashboard_perpus/dashboard.php:3`, `plugins/dashboard_perpus/dashboard.php:7`, `plugins/dashboard_perpus/dashboard.php:13`. Reproduksi galat 500 yang sama. Setelah perbaikan, Pelaporan → Dashboard Perpustakaan menampilkan tabel bulan, kunjungan, dan pinjaman di kedua ukuran serta instalasi baru. |
| 11.4 | Teks "Tidak Tersedia Deskripsi" tidak terbaca sebagai status buku | TERUJI | `template/yspp/detail_template.php:45`, `lib/detail.inc.php:246`, `template/yspp/assets/css/layanan.css:155`, `template/yspp/assets/css/layanan.css:164`. Buka detail Atlas tanpa catatan. Deskripsi buku belum ditulis berada di bagian Deskripsi. Di 320 px kode BK390 dan status Tersedia muncul utuh di kartu terpisah. |
| 11.5 | Tidak ada galat setelah menyimpan judul | TERUJI | `admin/modules/bibliography/index.php:782`, `admin/modules/bibliography/index.php:134`, `admin/modules/bibliography/index.php:494`, `admin/modules/bibliography/index.php:499`, `admin/modules/bibliography/index.php:863`. Kirim judul tanpa eksemplar, lalu simpan judul baru dengan satu eksemplar di 320, 390 dan 1280 px. Editor terbuka tanpa galat QUERY_STRING. Periksa biblio, item dan search_biblio. Kode B00001 hingga B00003 terbentuk, pengulangan memberi B00004. |
