# Dasar desain (riset singkat, bukan tinjauan pustaka)
Arah: etalase seperti toko buku dengan kotak cari di atas.

| Keputusan | Dasar |
|---|---|
| Pola seperti toko daring, teks sedikit | NN/g, https://www.nngroup.com/alertbox/teenagers.html (remaja paling berhasil di situs e-commerce yang mengikuti standar) |
| Menu dan pintasan terlihat, label bahasa Indonesia | Heuristik Nielsen: recognition rather than recall, match with the real world |
| Hanya 3 pintasan | Hukum Hick |
| Tombol pintasan besar | Hukum Fitts; WCAG 2.5.5 (44px, level AAA) |
| Status ketersediaan berupa teks | Heuristik visibility of system status; WCAG 1.4.1 |

Cek ulang sumber aslinya sebelum dikutip di laporan KP. Kenyamanan belum terbukti sebelum diuji ke siswa (UAT + SUS).

# Status
- Usulan buku: 8 skenario status lulus (database tiruan).
- Beranda dan halaman usulan: HTTP 200 di PHP 8.3 + MariaDB dengan data contoh.
- Dashboard: perhitungan diuji di MariaDB dengan hak akses dan CSRF tiruan; belum dibuka lewat login admin.
- Belum: tampilan visual di browser/HP, alur login anggota, aktivasi plugin lewat admin, audit lengkap 55 fungsi.
