# Rencana perubahan perpustakaan SMP Pusri

Sumber awal berisi 7.469 berkas. Tambahkan 17 berkas plugin Visualisasi Data dari arsip terpisah. Pertahankan skema, pemeriksaan sesi, hak akses, token, dan batas IP. Perbaiki pengecualian .gitignore untuk tema YSPP dan plugin.

Kolom berkas adalah sasaran pemeriksaan awal. Lokasi akhir dan bukti per butir dicatat di LAPORAN.md.

| No. | Butir | Berkas yang akan diperiksa atau diubah | Status |
|---|---|---|---|
| 1.1 | Token desain sebagai variabel CSS | `template/yspp/assets/css/tokens.css`, `template/yspp/parts/header.php`, `admin/admin_template/default/index_template.inc.php`, `plugins/visualisasi_data/assets/app.css` | TERUJI |
| 1.2 | Gaya tombol, isian, pesan, dan fokus keyboard seragam | `template/yspp/assets/css/tokens.css`, `template/yspp/assets/css/layanan.css`, `admin/admin_template/default/css/layanan.css`, `plugins/visualisasi_data/assets/app.css` | TERUJI |
| 1.3 | Kontras teks tombol Kirim Usulan minimal 4,5:1 | `template/yspp/assets/css/tokens.css`, `template/yspp/assets/css/layanan.css`, `plugins/usulan_buku/pages/opac_usulan.php` | TERUJI |
| 1.4 | Kontras teks tombol Masuk petugas minimal 4,5:1 | `template/yspp/assets/css/tokens.css`, `template/yspp/assets/css/layanan.css`, `lib/contents/login.inc.php` | TERUJI |
| 1.5 | Kontras teks tombol Mulai Transaksi minimal 4,5:1 | `template/yspp/assets/css/tokens.css`, `admin/admin_template/default/css/layanan.css`, `admin/modules/circulation/index.php` | TERUJI |
| 1.6 | Kontras pesan "Data kosong." minimal 4,5:1 | `admin/admin_template/default/css/layanan.css`, `template/yspp/assets/css/tokens.css` | TERUJI |
| 1.7 | Kontras tombol Unduh pinjaman minimal 4,5:1 | `template/yspp/assets/css/layanan.css`, `template/yspp/assets/css/tokens.css`, `lib/contents/member.inc.php` | TERUJI |
| 1.8 | Kontras garis tepi isian minimal 3:1 | `template/yspp/assets/css/tokens.css`, `admin/admin_template/default/css/layanan.css`, `template/yspp/assets/css/layanan.css`, `plugins/visualisasi_data/assets/app.css` | TERUJI |
| 2.1 | Menu samping 225 px bisa dibuka dan ditutup | `admin/admin_template/default/index_template.inc.php`, `admin/admin_template/default/js/layanan.js`, `admin/admin_template/default/css/layanan.css` | TERUJI |
| 2.2 | Menu tertutup setelah memilih | `admin/admin_template/default/js/layanan.js` | TERUJI |
| 2.3 | Header tidak menutupi Pengembalian Kilat | `admin/admin_template/default/index_template.inc.php`, `admin/admin_template/default/css/layanan.css`, `admin/admin_template/default/js/layanan.js` | TERUJI |
| 2.4 | Tombol Simpan tetap terjangkau dengan sentuhan | `admin/admin_template/default/css/layanan.css`, `admin/admin_template/default/js/layanan.js`, `admin/modules/bibliography/index.php` | TERUJI |
| 2.5 | Label di atas isian | `admin/admin_template/default/css/layanan.css`, `admin/admin_template/default/js/layanan.js` | TERUJI |
| 2.6 | Tabel lebar bergulir di dalam wadahnya | `admin/admin_template/default/css/layanan.css`, `admin/admin_template/default/js/layanan.js`, `admin/admin_template/notemplate_page_tpl.php` | TERUJI |
| 2.7 | Visualisasi Data memakai lebar penuh, periode tidak terpotong, ada tombol kembali | `plugins/visualisasi_data/assets/app.css`, `plugins/visualisasi_data/lib/app.view.php`, `plugins/visualisasi_data/index.php`, `admin/admin_template/default/css/layanan.css` | TERUJI |
| 2.8 | Di 320 px isian terbaca tanpa geser halaman, dan tampilan desktop tidak berubah | `admin/admin_template/default/css/layanan.css`, `admin/admin_template/default/js/layanan.js`, `admin/admin_template/notemplate_page_tpl.php` | TERUJI |
| 3.1 | "Jatuh Tempo" dan "Dikembalikan pada" tampil terpisah (kolom "Tanggal Kembali" sekarang terjemahan "Due Date") | `admin/modules/circulation/circulation_action.php`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.po`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.mo` | TERUJI |
| 3.2 | Salah ketik "berhasi" diperbaiki | `lib/lang/locale/id_ID/LC_MESSAGES/messages.po`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.mo` | TERUJI |
| 3.3 | Pesan sukses terbaca jelas | `admin/admin_template/default/css/layanan.css`, `admin/modules/circulation/circulation_action.php` | TERUJI |
| 3.4 | messages.mo diperbarui bila messages.po diubah | `lib/lang/locale/id_ID/LC_MESSAGES/messages.po`, `lib/lang/locale/id_ID/LC_MESSAGES/messages.mo` | TERUJI |
| 4.1 | Pengarang dan Subjek bisa dijangkau dengan Tab dan dipilih dengan Enter | `template/yspp/parts/_search-form.php`, `template/yspp/assets/js/app.js` | TERUJI |
| 4.2 | Ada tombol Tutup | `template/yspp/parts/_search-form.php` | TERUJI |
| 4.3 | Escape menutup panel dan mengembalikan fokus | `template/yspp/parts/_search-form.php`, `template/yspp/assets/js/app.js` | TERUJI |
| 4.4 | Panel tertutup saat fokus keluar dan tidak menutupi pintasan | `template/yspp/parts/_search-form.php`, `template/yspp/assets/js/app.js`, `template/yspp/assets/css/layanan.css` | TERUJI |
| 5.1 | Buku Tamu (?p=visitor) ada di navigasi dan beranda | `template/yspp/parts/_navbar.php`, `template/yspp/parts/_home.php` | TERUJI |
| 5.2 | Masuk Petugas (?p=login) ada di navigasi dan beranda | `template/yspp/parts/_navbar.php`, `template/yspp/parts/_home.php` | TERUJI |
| 5.3 | Halaman Pustakawan tetap berisi profil | `template/yspp/parts/_navbar.php` | TIDAK PERLU |
| 6.1 | Jalur Anggota dan Tamu terpisah | `template/yspp/visitor_template.php`, `lib/contents/visitor.inc.php`, `lib/Visitor.php` | TERUJI |
| 6.2 | Tombol bertuliskan "Catat kunjungan" | `template/yspp/visitor_template.php` | TERUJI |
| 6.3 | Isian hanya dikosongkan setelah berhasil | `template/yspp/visitor_template.php`, `lib/contents/visitor.inc.php` | TERUJI |
| 6.4 | Kesalahan muncul di dekat kolom, fokus ke kolom itu, dengan role="status" | `template/yspp/visitor_template.php`, `lib/contents/visitor.inc.php` | TERUJI |
| 6.5 | Kirim ganda dicegah | `template/yspp/visitor_template.php`, `lib/contents/visitor.inc.php` | TERUJI |
| 7.1 | Login petugas: 2 isian punya nama | `lib/contents/login.inc.php` | TERUJI |
| 7.2 | Hasil pencarian: 4 kontrol punya nama (tahun awal, tahun akhir, urutan, ubah tampilan) | `template/yspp/parts/_result-search.php`, `lib/SearchEngine/SearchFilter.php` | TERUJI |
| 7.3 | Sirkulasi: isian ID anggota dan ID eksemplar punya nama | `admin/modules/circulation/index.php`, `admin/modules/circulation/quick_return.php`, `admin/modules/circulation/loan.php`, `admin/admin_template/default/js/layanan.js` | TERUJI |
| 7.4 | Daftar bibliografi: kolom cari, pilihan ruas, dan kotak pilih punya nama | `admin/modules/bibliography/index.php`, `admin/admin_template/default/js/layanan.js` | TERUJI |
| 7.5 | Tambah bibliografi: judul, edisi, dan pola kode eksemplar punya nama | `admin/modules/bibliography/index.php`, `admin/admin_template/default/js/layanan.js` | TERUJI |
| 7.6 | Atribut lang sesuai bahasa aktif | `template/yspp/parts/header.php`, `admin/admin_template/default/index_template.inc.php`, `admin/admin_template/notemplate_page_tpl.php`, `plugins/visualisasi_data/lib/app.view.php` | TERUJI |
| 7.7 | Kepala tabel pinjaman dan bibliografi memakai th dengan scope | `admin/admin_template/default/js/layanan.js`, `lib/contents/member.inc.php`, `template/yspp/assets/js/layanan.js` | TERUJI |
| 7.8 | Ikon sunting bernama "Sunting [judul]" | `admin/admin_template/default/js/layanan.js`, `admin/modules/bibliography/index.php` | TERUJI |
| 7.9 | Uraian grafik berbahasa Indonesia | `plugins/visualisasi_data/assets/app.js` | TERUJI |
| 7.10 | Artikel Bantuan berbahasa Indonesia, atau dijelaskan cara mengubahnya lewat menu Konten | `LAPORAN.md` | TERUJI |
| 8.1 | Pinjaman di HP berbentuk kartu berisi judul, kode, dan jatuh tempo | `template/yspp/assets/css/layanan.css`, `lib/contents/member.inc.php`, `template/yspp/assets/js/layanan.js` | TERUJI |
| 8.2 | Setelah login dari Usulan Buku, siswa kembali ke formulir | `plugins/usulan_buku/pages/opac_usulan.php`, `lib/contents/member.inc.php` | TERUJI |
| 8.3 | Redirect ke domain lain ditolak | `lib/contents/member.inc.php` | TERUJI |
| 9.1 | Di HP, jumlah hasil dan buku tampil lebih dulu | `template/yspp/assets/css/layanan.css`, `template/yspp/parts/_result-search.php` | TERUJI |
| 9.2 | Filter bisa dilipat | `template/yspp/assets/css/layanan.css`, `template/yspp/parts/_result-search.php`, `template/yspp/assets/js/layanan.js` | TERUJI |
| 9.3 | Beberapa filter diterapkan sekaligus lewat tombol | `template/yspp/parts/_result-search.php`, `template/yspp/assets/js/layanan.js`, `js/gui.js` | TERUJI |
| 9.4 | Area sentuh filter 44-48 px | `template/yspp/assets/css/layanan.css`, `template/yspp/parts/_result-search.php` | TERUJI |
| 9.5 | Ketersediaan terlihat di kartu hasil | `template/yspp/biblio_list_template.php`, `template/yspp/assets/css/layanan.css` | TERUJI |
| 9.6 | Hasil kosong memberi Ubah pencarian dan Hapus filter | `template/yspp/parts/_result-search.php`, `template/yspp/assets/js/layanan.js` | TERUJI |
| 10.1 | Simpan berwarna aksi utama, merah hanya untuk hapus | `admin/modules/circulation/circulation_action.php`, `admin/admin_template/default/css/layanan.css`, `admin/modules/bibliography/index.php` | TERUJI |
| 10.2 | Jumlah transaksi belum disimpan ditampilkan | `admin/modules/circulation/circulation_action.php`, `admin/modules/circulation/loan.php` | TERUJI |
| 10.3 | Pengingat berbahasa Indonesia | `admin/modules/circulation/circulation_action.php` | TERUJI |
| 11.1 | Tautan footer Layanan (?p=services) berfungsi atau dihapus | `template/yspp/parts/footer.php` | TERUJI |
| 11.2 | Menu Usulan Buku petugas bisa dibuka | `plugins/usulan_buku/pages/admin_usulan.php`, `plugins/usulan_buku/usulan_buku.plugin.php` | TERUJI |
| 11.3 | Menu Dashboard Perpustakaan bisa dibuka | `plugins/dashboard_perpus/dashboard.php`, `plugins/dashboard_perpus/dashboard_perpus.plugin.php` | TERUJI |
| 11.4 | Teks "Tidak Tersedia Deskripsi" tidak terbaca sebagai status buku | `template/yspp/biblio_list_template.php`, `template/yspp/assets/css/layanan.css` | TERUJI |
| 11.5 | Tidak ada galat setelah menyimpan judul | `admin/modules/bibliography/index.php` | TERUJI |

## Pemeriksaan lanjutan 2 Januari 2027

Daftar awal tetap 59 butir. Pengujian tambahan menggunakan instalasi lokal dan data contoh. Catatan hasil revisi berada pada bagian awal LAPORAN.md.

- R1 · TERUJI · Tolak penyimpanan yang berbenturan dalam dua sesi. Periksa ulang batas, status, reservasi, anggota serta semua kode sebelum penulisan. `admin/modules/circulation/circulation_base_lib.inc.php`, `circulation_action.php`, `loan.php`, `plugins/yspp_layanan/Transaksi.php`.
- R2 · TERUJI · Cegah konfirmasi palsu saat kode ambigu atau pengembalian berulang. `admin/modules/circulation/circulation_action.php`, `loan_list.php` dan `circulation_base_lib.inc.php`.
- R3 · TERUJI · Validasi lokasi, jenis koleksi, jumlah dan kode eksemplar. Bedakan koleksi baca di tempat. `admin/modules/bibliography/index.php`, `item.php`, `pop_item.php`, `plugins/yspp_layanan/Validasi.php`, `lib/detail.inc.php`, `template/yspp/biblio_list_template.php`.
- R4 · TERUJI · Periksa ID, tanggal dan tipe anggota. Siapkan Kelas 7, Kelas 8, Kelas 9, Guru pada instalasi baru. Sesuaikan grafik. `install/yspp-defaults.sql`, `admin/modules/membership/index.php`, `plugins/visualisasi_data/lib/sections/VisSirkulasi.php`, `VisAnggota.php` dan `plugins/visualisasi_data/lib/Kelas.php`.
- R5 · TERUJI · Catat denda barang, buku pengganti dan penyelesaiannya terpisah dari nominal. `admin/modules/circulation/fines_list.php`, `plugins/yspp_layanan/barang.php`, `plugins/visualisasi_data/lib/sections/VisLainnya.php`.
- R6 · TERUJI · Perbaiki lebar kamera dan bahasa antarmuka. `admin/modules/membership/index.php`, `admin/modules/system/index.php` dan `admin/admin_template/default/css/layanan.css`.
- R7 · TERUJI · Uji ulang, periksa data awal, pemulihan salinan uji, fitur utama dan integritas arsip. `LAPORAN.md` dan `PANDUAN-UJI.md`.

## Pengembangan layanan sekolah

Rujukan awal adalah paket 7.499 berkas. Rencana ini melengkapi 59 butir dan tujuh uji lanjutan di atas. Seluruh pengembangan dilakukan pada salinan lokal.

1. TERUJI · Beranda petugas, indikator, menu, pintasan, navigasi seluler dan gaya modul. `admin/admin_template/default/home.php`, `index_template.inc.php`, `css/sekolah.css`, `js/sekolah.js` dan `plugins/yspp_layanan/sekolah/`.
2. TERUJI · Pemeriksaan tambahan pada isian anggota ditangguhkan di `admin/modules/circulation/loan.php`, tampilan catatan dan saldo di `admin/modules/circulation/circulation_action.php`. Absensi, kartu digital, laporan keterlambatan, kelas, alumni, surat bebas pustaka dan status koleksi. `lib/Visitor.php`, `lib/contents/member.inc.php`, `plugins/yspp_layanan/sekolah/`, `plugins/visualisasi_data/lib/sections/`, `install/yspp-defaults.sql` dan tema YSPP.
3. TERUJI · Pemeriksaan data, impor CSV, hak akses, pencatatan aktivitas, aturan dan cadangan terjadwal. `plugins/yspp_layanan/sekolah/`, `docker-compose.yml`, `.env.example`, `.dockerignore` dan `.gitignore`.
4. TERUJI · Uji lintas peran, integrasi dan pemulihan di laboratorium. Periksa ulang ZIP lengkap, bukti, panduan dan status di `LAPORAN.md` dan `PANDUAN-UJI.md`.

