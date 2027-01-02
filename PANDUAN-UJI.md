# Uji penerimaan perpustakaan SMP Pusri

Mulai dari langkah pemasangan di LAPORAN.md. Gunakan salinan lokal terpisah dengan identitas fiktif. Catat hasil dan nomor transaksi. Jangan memasukkan data siswa asli ke paket uji atau membagikan log yang memuat sandi.

## Sebelum memasukkan inventaris sekolah

1. Pada instalasi baru, cek 15 judul contoh, 10 eksemplar dan nol anggota. Tujuh judul contoh tidak memiliki eksemplar. Pisahkan data contoh dari inventaris riil. Jangan menghitung judul tanpa memeriksa buku fisiknya.
2. Periksa **Keanggotaan → Tipe Keanggotaan**. Tipe baru Kelas 7, 8 dan 9 memiliki batas dua buku selama tujuh hari. Guru lima buku selama 14 hari. Alumni tidak mendapatkan hak pinjam. Tarif denda uang bawaan tipe sekolah baru nol. Sesuaikan batas pinjaman, hari libur, lama keanggotaan, perpanjangan dan reservasi sesuai keputusan sekolah. Untuk volume lama, buat tipe yang belum tersedia melalui menu ini. Jangan mengimpor ulang `install/senayan.sql` ke database yang sudah dipakai.
3. Pastikan katalog memiliki lokasi perpustakaan, tipe koleksi Sirkulasi serta Referensi atau Reference, dan status MIS yang tidak dapat dipinjam. Jika sekolah memiliki beberapa lokasi, pilih lokasi eksemplar. Pustakawan menentukan tipe setiap buku. Nama tipe Referensi dan Reference berarti baca di tempat dalam alur yang diperbaiki. Jangan memakai nama tersebut untuk koleksi pinjam.
4. Cocokkan ID dan nama tipe anggota di database tujuan sebelum mengimpor. Jangan mengasumsikan nomor tipe tertentu berarti kelas tertentu. Simpan NIS sebagai teks. Pertahankan nol di awal. Gunakan ID tersendiri untuk guru. Kolom Institusi berisi nama sekolah atau instansi. Kelas dicatat melalui tipe keanggotaan.
5. Uji impor kecil memakai format contoh bawaan dari menu impor SLiMS. Catat jumlah judul dan eksemplar secara terpisah. Gunakan kode unik untuk setiap buku fisik, termasuk salinan judul yang sama. Pastikan hasil impor dapat ditemukan di Daftar Bibliografi, Daftar Eksemplar, dan katalog publik. Formulir yang diperbaiki tidak mengendalikan skrip impor SQL langsung.
6. Cetak satu kartu dan satu label uji. Atur pemindai sebagai keyboard dengan Enter setelah setiap pembacaan. Pastikan NIS tidak terpotong, kode eksemplar terbaca tepat, dan fokus kembali ke isian berikutnya. Kamera foto anggota dan pemindai kode buku punya fungsi berbeda.

## Pemeriksaan data baca saja

Jalankan kueri berikut pada salinan database. Kueri hanya menampilkan jumlah atau kode yang perlu ditelusuri. Jangan menghapus transaksi ganda secara massal.

```sql
SELECT
  (SELECT COUNT(*) FROM biblio) AS judul,
  (SELECT COUNT(*) FROM item) AS eksemplar,
  (SELECT COUNT(*) FROM member) AS anggota,
  (SELECT COUNT(*) FROM loan WHERE is_lent=1 AND is_return=0) AS pinjaman_aktif;

SELECT item_code, COUNT(*) AS jumlah
FROM loan WHERE is_lent=1 AND is_return=0
GROUP BY item_code HAVING COUNT(*)>1;

SELECT i.item_code, i.biblio_id, i.location_id, i.coll_type_id
FROM item i
LEFT JOIN biblio b ON b.biblio_id=i.biblio_id
LEFT JOIN mst_location m ON m.location_id=i.location_id
LEFT JOIN mst_coll_type c ON c.coll_type_id=i.coll_type_id
WHERE b.biblio_id IS NULL OR m.location_id IS NULL
   OR c.coll_type_id IS NULL OR COALESCE(TRIM(i.item_code),'')='';

SELECT COUNT(*) AS anggota_tanpa_tipe FROM member m
LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id
WHERE t.member_type_id IS NULL;

SELECT l.loan_id, l.item_code FROM loan l
LEFT JOIN item i ON i.item_code=l.item_code
LEFT JOIN member m ON m.member_id=l.member_id
WHERE l.is_lent=1 AND l.is_return=0
AND (i.item_id IS NULL OR m.member_id IS NULL);
```

Sesudah kueri jumlah, empat hasil berikutnya idealnya kosong. Telusuri ketidaksesuaian dengan kartu, kode fisik, catatan sirkulasi dan tanggal. Saat kode pinjaman aktif ganda, Pengembalian Kilat menolak memilih anggota. Periksa **Sirkulasi → Pinjaman Saat Ini** untuk setiap anggota terkait. Hanya tutup catatan yang terbukti harus ditutup. Periksa kembali riwayat dan denda, khususnya bila tanggal telah lewat.

## Uji dua meja layanan

- Buka dua profil browser terpisah. Mulai transaksi untuk dua anggota aktif yang berbeda. Masukkan satu kode buku yang sama di kedua profil sebelum menyimpan. Simpan serentak. Hanya satu transaksi boleh tercatat. Antrean yang ditolak harus tetap terlihat dan dapat dikoreksi.
- Ulangi dengan satu keranjang berisi dua kode, salah satunya telah dipinjam di meja lain. Pastikan tidak ada pinjaman baru dari keranjang tersebut sebelum petugas menghapus kode yang bentrok dan menyimpan kembali.
- Uji batas pinjaman dan anggota kedaluwarsa. Uji perpanjangan satu kali. Periksa bahwa tanggal baru sama di pinjaman dan riwayat, tanpa muncul pengembalian semu. Kembalikan lalu ulangi pemindaian. Pengembalian kedua harus ditolak.
- Pindai koleksi Referensi dan buku berstatus hilang. Pastikan buku tidak masuk ke antrean pinjaman. Cocokkan dengan informasi pada halaman awal, hasil pencarian, dan detail.

## Denda barang dan buku hilang

1. Pada transaksi anggota, buka **Denda dan barang → Catat pengganti**. Untuk barang biasa masukkan nama dan jumlah. Kode buku dikosongkan. Saat diterima, buka **Proses catatan → Terima pengganti**. Gunakan **Batalkan kewajiban** jika terjadi salah catat.
2. Untuk buku hilang, pilih **Buku hilang** dan isi judul pengganti, jumlah satu, serta kode yang masih dipinjam anggota itu. Petugas harus memiliki hak baca dan tulis Sirkulasi serta Bibliografi. Kode asli menjadi MIS. Selama masih menunggu, pinjaman tetap aktif dan tetap memakai kuota.
3. Jika buku ditemukan, pilih **Batalkan tanda hilang**, kemudian kembalikan seperti biasa. Jika pengganti diterima, konfirmasi hanya setelah buku pengganti diserahkan. Sistem menutup pinjaman terkait dan mempertahankan status hilang pada buku asli. Tambahkan buku pengganti melalui Bibliografi dengan kode eksemplar baru. Tindakan penerimaan tidak membuat judul atau eksemplar secara otomatis.
4. Siswa melihat kewajiban terbuka di akun sendiri. Laporan **Visualisasi Data → Denda** menghitung catatan, bukan jumlah satuan barang. Kartu menunggu mencakup semua periode. Grafik mengikuti tanggal pencatatan dengan status terakhir. Penutupan pinjaman dengan pengganti masuk ke hitungan pengembalian standar SLiMS. Periksa rincian di Denda untuk membedakannya dari pengembalian fisik.
5. Data disimpan pada tabel `fines` dengan debit dan kredit nol. Awalan `YSPP |` dipakai khusus untuk catatan ini. Pertahankan kolom deskripsi dan baris bernilai nol saat ekspor atau migrasi. Mekanisme uang tetap tersedia. Jangan menetapkan tarif otomatis dan mewajibkan barang untuk kasus yang sama tanpa kebijakan sekolah.

## Pencadangan dan pemulihan

- Hentikan pencatatan sementara. Buka **Sistem → Salinan Pangkalan Data** dan buat salinan. Unduh hasilnya ke media yang terlindung. Arsip database tidak mencakup seluruh unggahan. Cadangkan juga volume files, images, repository, dan konfigurasi secara terpisah.
- Uji pemulihan ke basis data baru yang terisolasi. Buka arsip dan periksa target database sebelum mengimpor SQL. Beberapa tabel memakai MyISAM. Hindari pemulihan langsung pada database aktif. Cocokkan jumlah baris, isi dan relasi, lalu uji login serta pembacaan pinjaman.
- Instalasi lama memerlukan pengecekan lokasi plugin, izin grup, konfigurasi dan tema. Inisialisasi otomatis tidak berjalan lagi pada volume MariaDB yang telah berisi data. Jangan hapus volume operasional untuk memaksa inisialisasi.
- Uji dengan akun petugas biasa, admin, siswa, guru dan tamu sebelum menyetujui penggunaan harian. Pertahankan salinan sebelum pembaruan sampai uji selesai.

## Mengaktifkan layanan sekolah

1. Masuk melalui **Masuk Petugas** sebagai admin utama. Gunakan tema admin default. Beranda **Ringkasan hari ini** muncul otomatis. Di HP, tombol Menu membuka layanan sekolah. Dari suatu modul, pilih Beranda pada baris atas untuk kembali ke layanan sekolah. **Beranda SLiMS** tetap membuka panel bawaan.
2. Aktifkan ketiga plugin yang disebut dalam LAPORAN.md sebelum membuat grup. Buka **Beranda → Pengaturan sekolah**. Pada instalasi lama pilih **Tambahkan tipe sekolah yang belum ada**. Periksa tiap tipe termasuk masa pinjam dan denda. Tipe yang sudah ada tidak diubah. Sesuaikan aturan khusus di Sirkulasi.
3. Pilih **Buat grup yang belum ada**. Admin utama menggunakan akun bawaan yang sudah tersedia. Kepala Perpustakaan mendapat hak baca modul Bibliografi, Keanggotaan, Sirkulasi dan Pelaporan. Petugas Perpustakaan mendapat hak tulis di tiga modul operasional dan baca Pelaporan. Kelompok ini juga dapat mengimpor dan memindahkan anggota. Jika wewenang itu terlalu luas untuk sebagian petugas, batasi menu di grup masing-masing sebelum menugaskan akun.
4. Gunakan menu Sistem untuk memeriksa izin kelompok dan menetapkan akun per orang. Jangan bagikan akun admin atau mencampur grup baca dengan grup tulis untuk akun kepala. Hak akses beberapa grup digabung SLiMS. Masuk ulang setelah mengubah hak. Grup lama tidak ditimpa. Jika plugin baru diaktifkan setelah grup terbentuk atau dipindah direktori, periksa kembali izin menunya.
5. **Impor anggota** menerima format CSV khusus portal. Unduh contoh dari menu ini. Susunan kolom harus `id,nama,kelas,jenis_kelamin,tanggal_lahir,instansi`. Simpan sebagai UTF-8. Gunakan koma atau titik koma, maksimal 1.000 baris data dan 2 MB per berkas. Hapus baris contoh. Hindari format numerik dan notasi ilmiah untuk ID. Ekspor standar SLiMS tetap menggunakan menu impor aslinya. Jangan mengunggah SQL ke pengimpor CSV.
6. Isi NIS atau NIP sebagai teks dengan maksimal 20 karakter. Gunakan `Kelas 7`, `Kelas 8`, `Kelas 9` atau `Guru`, L atau P, serta tanggal lahir kosong atau `YYYY-MM-DD`. Lihat pratinjau dan pastikan hitungan sesuai sebelum menyimpan. Atur kata sandi individual melalui Keanggotaan. Tidak ada kata sandi bersama yang dibuat oleh portal. Pratinjau dibatasi 15 menit dan satu pemakaian.
7. **Absensi barcode** digunakan di meja yang diawasi petugas. Pindai dan akhiri dengan Enter. Nama, foto lokal bila tersedia, kelas dan waktu ditampilkan sementara. Untuk tamu mandiri gunakan `?p=visitor`. Layar penuh dapat ditutup oleh pengguna, jadi jangan tinggalkan sesi berhak tulis tanpa pengawasan. Jangan gunakan NIS sebagai kata sandi. Barcode hanya menyatakan nomor anggota.
8. **Kenaikan kelas** memakai tahun ajaran yang mulai 1 Juli waktu Jakarta. Siapkan cadangan. Mulai dari kelas 9, lanjutkan kelas 8 dan kelas 7. Cantumkan ID yang tetap di kelas asal pada kolom pengecualian. Periksa pratinjau lalu konfirmasi. Kewajiban barang, saldo denda positif atau pinjaman aktif menghalangi pengarsipan alumni. Status ditangguhkan tetap dipertahankan. Perpanjangan tanggal berlaku dikelola terpisah.
9. **Arsip alumni** menyimpan anggota dengan tipe Alumni dan penangguhan peminjaman. Tidak ada penghapusan anggota otomatis. Gunakan **Bebas pustaka** untuk memeriksa kewajiban dan membuat PDF yang harus diperiksa serta ditandatangani petugas. Hentikan transaksi anggota sementara saat menerbitkan surat. Surat hanya mencerminkan keadaan pada waktu pemeriksaan. Cek nama sekolah dan kota Palembang sebelum dipakai.
10. **Pemeriksaan data** hanya menampilkan temuan. Tindak lanjuti melalui modul yang sesuai. Gunakan **Riwayat aktivitas** untuk menelusuri perubahan. Pertahankan log `yspp_naik` sepanjang tahun ajaran dan periode laporan. Jika log itu dibersihkan, perlindungan kenaikan dua kali dan rujukan kelas kunjungan lama akan berkurang. Pengeditan manual melalui modul lama dan perubahan langsung di database tidak membuat catatan kenaikan portal.
11. Sebagian tabel bawaan menggunakan MyISAM. Hindari perubahan bersamaan lewat alat lain, terutama saat impor dan pemindahan kelas. Jika proses terputus, periksa daftar anggota, log dan hasil yang sudah tersimpan. Jangan langsung mengulang seluruh daftar.

## Uji cadangan harian terpisah

Compose menambahkan layanan `cadangan` dengan volume `ysppbackup` di luar folder web. Pekerja memeriksa jadwal setiap 5 menit. Nilai awal pukul 02.00 WIB dan retensi 30 hari kalender. Bila komputer baru dinyalakan setelah jam tersebut, proses membuat arsip hari itu pada pemeriksaan berikutnya. Hari yang terlewat saat komputer mati tidak bisa dibuat ulang. `YSPP_BACKUP_HOUR` menerima 0 sampai 23, `YSPP_BACKUP_DAYS` menerima 1 sampai 3.650. Jalankan kembali Compose sesudah mengubah nilai. Aplikasi dan pekerja perlu menunggu inisialisasi database dan penanda admin selesai.

Jalankan perintah berikut **pada salinan uji** untuk memeriksa layanan. Opsi `--once` membuat salinan sekarang dan mengganti arsip tanggal yang sama hanya sesudah pemeriksaan berkas berhasil. Opsi `--due` mengikuti jadwal dan melewati tanggal yang sudah ada.

```bash
docker compose -p yspp-uji logs --tail 30 cadangan
docker compose -p yspp-uji exec cadangan php /var/www/html/plugins/yspp_layanan/sekolah/backup.php --once
docker compose -p yspp-uji exec cadangan ls -lh /var/backups/yspp
```

Salin arsip ke lokasi pribadi di luar proyek. Ganti tanggal contoh dengan nama hasil perintah sebelumnya.

```bash
docker compose -p yspp-uji cp cadangan:/var/backups/yspp/yspp-2027-01-02.zip ../yspp-2027-01-02.zip
```

- Buka arsip di lokasi terisolasi. Cocokkan hash SHA-256 berkas dengan `manifest.json`. Isi meliputi `database.sql`, `files`, `images` dan `repository`. Folder cadangan manual, cache gambar, pranala simbolis, penanda admin dan `.env` dilewati. Simpan kode aplikasi, pengaturan dan rahasia melalui sarana terpisah.
- Salinan SQL menggunakan kunci baca untuk tabel termasuk MyISAM. Penulisan aplikasi bisa tertunda selama fase tersebut. Berkas disalin setelah kunci dilepas. Pilih waktu sepi, hentikan unggahan saat salinan penting dibuat, dan sediakan ruang untuk SQL sementara serta ZIP. Database dengan view, trigger, routine atau event tambahan memerlukan strategi ekspor lain. Pekerja berhenti pada objek tersebut agar cadangan tidak dinyatakan lengkap secara keliru.
- Untuk uji pemulihan gunakan server MariaDB lokal **khusus pemulihan** dengan database baru kosong. Jangan memakai volume produksi. Perintah berikut untuk terminal Linux atau WSL dengan klien MariaDB. Pastikan alamat dan port benar-benar mengarah ke server uji terpisah. Ganti nama pengguna dan lokasi berkas sesuai salinan pemulihan.

```bash
mariadb -h 127.0.0.1 -P 3310 -u penguji -p -e "CREATE DATABASE yspp_pulih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mariadb -h 127.0.0.1 -P 3310 -u penguji -p yspp_pulih < database.sql
mariadb -h 127.0.0.1 -P 3310 -u penguji -p yspp_pulih -e "SELECT COUNT(*) FROM member; SELECT COUNT(*) FROM item; SELECT COUNT(*) FROM loan;"
```

- Bandingkan jumlah baris per tabel dengan manifest dan berkas media dengan hasil ekstraksi. Gunakan salinan aplikasi terpisah yang telah selesai diinisialisasi agar sandi admin tidak dibuat ulang saat penanda volume hilang. Hentikan akses sebelum memulihkan media. Pastikan hak baca dan tulis sesuai aplikasi. Uji sampul, kartu, pinjaman dan satu laporan. Jangan memulihkan arsip yang belum diverifikasi.
- ZIP operasional memuat data pribadi dan hash kata sandi. ZIP ini tidak dienkripsi. Batasi izin, simpan salinan di media lain yang terlindungi dan terpisah dari mesin utama, lalu uji pemulihan berkala. Kehilangan disk atau penghapusan volume tetap dapat menghilangkan cadangan lokal. Hindari `docker compose down -v` pada instalasi yang menyimpan data.
- Pekerja tidak menyiapkan cloud atau mengirim data keluar. Pencadangan manual dari Sistem tetap tersedia. Cek log pekerja bila tanggal cadangan terakhir di beranda tidak bergerak.

## Uji penerimaan dengan pengguna

Gunakan akun samaran dan buku fiktif. Catat apakah peserta berhasil tanpa arahan, waktu, salah tekan, dan bagian yang membingungkan. Jangan memotret identitas asli. Belum ada sesi dengan peserta sungguhan dalam pengujian ini.

1. Siswa pertama mencari buku dengan nama pengarang, membaca status, lalu menemukan lokasi eksemplar.
2. Siswa kedua mencatat kunjungan dan mengulang pemindaian. Minta ia menjelaskan apa arti pemberitahuan kedua.
3. Siswa ketiga membuka pinjaman di HP dan menunjukkan kode serta tanggal jatuh tempo. Lanjutkan dengan menunjukkan lalu menutup kartu digital.
4. Siswa keempat mengusulkan buku dari kondisi belum masuk. Ulangi dengan akun yang mencapai batas tiga usulan aktif.
5. Siswa kelima mencoba hasil kosong, membuka filter, dan mengulangi pencarian dengan dua filter. Minta ia membedakan buku hilang, dipinjam dan baca di tempat.
6. Petugas pertama melakukan pinjam, simpan, pengembalian biasa, pengembalian kilat dan pencatatan barang pengganti. Cocokkan jumlah di beranda.
7. Petugas kedua mencoba impor dengan ID berulang, pemindahan satu kelas dengan pengecualian, arsip alumni dan pemeriksaan bebas pustaka. Lanjutkan dengan unduh laporan. Admin menyaksikan uji pemulihan terpisah.
