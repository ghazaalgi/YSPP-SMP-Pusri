<?php
defined('INDEX_AUTH') or exit;

/** Validasi dilakukan sebelum menulis judul, item atau anggota. */
final class ValidasiYspp
{
    private static function nilai(string $k): string
    {
        return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    }

    public static function tolak(string $teks): never
    {
        utility::jsToastr('Perpustakaan', $teks, 'error');
        exit;
    }

    public static function eksemplar(mysqli $db, bool $manual = false): void
    {
        $id = self::nilai('collTypeID');
        $lokasi = self::nilai('locationID');
        $status = self::nilai('itemStatusID');
        if (!$lokasi || !$db->execute_query('SELECT 1 FROM mst_location WHERE location_id=?', [$lokasi])->num_rows) {
            self::tolak('Pilih lokasi perpustakaan yang terdaftar di Rincian eksemplar.');
        }
        if (!ctype_digit($id) || !(int)$id ||
            !$db->execute_query('SELECT 1 FROM mst_coll_type WHERE coll_type_id=?', [$id])->num_rows) {
            self::tolak('Pilih tipe koleksi yang terdaftar di Rincian eksemplar.');
        }
        if ($status !== '' && $status !== '0' &&
            !$db->execute_query('SELECT 1 FROM mst_item_status WHERE item_status_id=?', [$status])->num_rows) {
            self::tolak('Pilih status eksemplar yang terdaftar.');
        }
        if (!$manual) return;
        $kode = self::nilai('itemCode');
        $buku = self::nilai('biblioID');
        if (!ctype_digit($buku) || !$db->execute_query('SELECT 1 FROM biblio WHERE biblio_id=?', [$buku])->num_rows) {
            self::tolak('Pilih judul buku yang sudah tersimpan.');
        }
        if (!$kode || mb_strlen($kode)>20 || preg_match('/[<>\x00-\x1f]/u', $kode)) {
            self::tolak('Periksa kode eksemplar. Gunakan paling banyak 20 karakter.');
        }
        $lama = (int)self::nilai('updateRecordID');
        if ($db->execute_query('SELECT 1 FROM item WHERE item_code=? AND item_id<>?', [$kode,$lama])->num_rows) {
            self::tolak('Kode eksemplar sudah dipakai. Gunakan kode lain.');
        }
        if ($lama && $db->execute_query('SELECT 1 FROM item i JOIN loan l ON i.item_code=l.item_code
            WHERE i.item_id=? AND i.item_code<>? AND l.is_lent=1 AND l.is_return=0', [$lama,$kode])->num_rows) {
            self::tolak('Kode buku yang sedang dipinjam tidak dapat diubah.');
        }
    }

    public static function anggota(mysqli $db): void
    {
        $id = self::nilai('memberID');
        $tipe = self::nilai('memberTypeID');
        $lama = self::nilai('updateRecordID');
        if (!$id || mb_strlen($id)>20 || preg_match('/[<>\x00-\x1f]/u',$id)) {
            self::tolak('Isi ID anggota dengan paling banyak 20 karakter. Pertahankan angka nol di awal NIS.');
        }
        if ($db->execute_query('SELECT 1 FROM member WHERE member_id=? AND member_id<>?',[$id,$lama])->num_rows) {
            self::tolak('ID sudah digunakan. Cari anggota sebelum menambahkan data baru.');
        }
        if ($lama && $lama!==$id && $db->execute_query(
            'SELECT 1 FROM loan WHERE member_id=? AND is_lent=1 AND is_return=0 LIMIT 1',[$lama])->num_rows) {
            self::tolak('Anggota masih meminjam buku. Selesaikan pinjaman sebelum mengubah ID.');
        }
        if (!ctype_digit($tipe) || !$db->execute_query('SELECT 1 FROM mst_member_type WHERE member_type_id=?',[$tipe])->num_rows) {
            self::tolak('Pilih tipe keanggotaan yang terdaftar.');
        }
        $tanggal = static function (string $nama): string {
            $v = self::nilai($nama);
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v || $v < '1000-01-01') {
                self::tolak('Lengkapi tanggal lahir dan tanggal keanggotaan dengan tanggal yang valid.');
            }
            return $v;
        };
        $lahir = $tanggal('birthDate');
        $sejak = $tanggal('sinceDate');
        $daftar = $tanggal('regDate');
        if ($lahir > date('Y-m-d') || $lahir > min($sejak,$daftar)) {
            self::tolak('Tanggal lahir harus mendahului tanggal keanggotaan.');
        }
        if (empty($_POST['extend']) && $tanggal('expDate') < max($daftar,$sejak)) {
            self::tolak('Tanggal berakhir tidak boleh sebelum tanggal pendaftaran atau awal keanggotaan.');
        }
    }
}
