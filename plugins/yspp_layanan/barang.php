<?php
defined('INDEX_AUTH') or exit;
require_once __DIR__.'/Transaksi.php';

/**
 * Disertakan dari fines_list.php sesudah pemeriksaan IP, sesi dan hak baca.
 * Deskripsi dibuat terbaca di ekspor SLiMS. Kolom rupiah selalu nol.
 */
final class BarangYspp
{
    private const AWAL = 'YSPP | Menunggu | ';
    private static function isi(string $nama): string
    {
        return is_string($_POST[$nama] ?? null) ? trim($_POST[$nama]) : '';
    }

    private static function koleksi(): void
    {
        if (!utility::havePrivilege('bibliography','r') || !utility::havePrivilege('bibliography','w')) {
            throw new DomainException('Minta petugas yang memiliki akses tulis Bibliografi menangani buku hilang.');
        }
    }

    private static function tambah(mysqli $db, string $id): string
    {
        $uraian = self::isi('rincian');
        $jumlah = self::isi('jumlah');
        $jenis = self::isi('jenis');
        if ($uraian === '' || mb_strlen($uraian)>90 || preg_match('/[|<>\p{C}\x{10000}-\x{10ffff}]/u', $uraian)) {
            throw new DomainException('Isi nama barang atau judul pengganti dengan paling banyak 90 karakter biasa.');
        }
        if (!preg_match('/^[1-9][0-9]{0,2}$/D', $jumlah)) {
            throw new DomainException('Isi jumlah dari 1 sampai 999.');
        }
        $kode = self::isi('kode');
        if ($jenis === 'buku') {
            self::koleksi();
            if (!$kode || $jumlah !== '1' || preg_match('/[|<>\p{C}]/u', $kode)) {
                throw new DomainException('Masukkan satu kode buku yang hilang. Jumlah harus 1.');
            }
            $q = $db->execute_query("SELECT l.loan_id,l.member_id,i.item_code,i.item_status_id
                FROM loan l JOIN item i ON i.item_code=l.item_code
                WHERE l.item_code=? AND l.is_lent=1 AND l.is_return=0 LIMIT 2", [$kode]);
            $item = $q->fetch_assoc();
            if ($q->num_rows!==1 || $item['member_id']!==$id || !in_array($item['item_status_id'], [null,'0',''], true)) {
                throw new DomainException('Periksa kode. Buku harus dipinjam hanya oleh anggota ini dan belum bertanda hilang atau rusak.');
            }
            if (!$db->execute_query("SELECT 1 FROM mst_item_status WHERE item_status_id='MIS' AND no_loan=1")->num_rows) {
                throw new DomainException('Periksa status MIS di Daftar Terkendali. Status itu harus melarang peminjaman.');
            }
            $kode = $item['item_code'];
            $detail = 'Buku | '.$item['loan_id'].' | '.$kode.' | '.$uraian;
        } elseif ($jenis === 'barang') {
            if ($kode !== '') throw new DomainException('Pilih Buku hilang untuk mencatat kode buku, atau kosongkan kode untuk barang.');
            $detail = 'Barang | '.$jumlah.' × '.$uraian;
        } else {
            throw new DomainException('Pilih jenis pengganti.');
        }
        $deskripsi = self::AWAL.$detail;
        if ($db->execute_query('SELECT 1 FROM fines WHERE member_id=? AND description=? LIMIT 1', [$id,$deskripsi])->num_rows) {
            throw new DomainException('Kewajiban ini sudah tercatat dan masih menunggu.');
        }
        $db->execute_query('INSERT INTO fines(fines_date,member_id,debet,credit,description) VALUES(CURRENT_DATE,?,0,0,?)',[$id,$deskripsi]);
        $no = (int)$db->insert_id;
        if ($jenis === 'buku') {
            try {
                $db->execute_query("UPDATE item SET item_status_id='MIS',last_update=NOW()
                    WHERE item_code=? AND COALESCE(item_status_id,'') IN ('','0')", [$kode]);
                if ($db->affected_rows !== 1) throw new DomainException('Status buku berubah. Periksa kembali.');
            } catch (Throwable $e) {
                // MyISAM tidak mendukung rollback. Batalkan hanya catatan baru ini.
                $db->execute_query('DELETE FROM fines WHERE fines_id=? AND member_id=? AND description=?',[$no,$id,$deskripsi]);
                throw $e;
            }
        }
        writeLog('staff', $_SESSION['uid'], 'circulation', 'Pengganti #'.$no.' dicatat.');
        return $jenis==='buku' ? 'Buku ditandai hilang. Pinjaman tetap aktif sampai buku pengganti diterima atau buku ditemukan.' : 'Barang pengganti tercatat tanpa biaya uang.';
    }

    private static function selesaikan(mysqli $db, string $id, string $aksi): string
    {
        $no = (int)self::isi('nomor');
        $row = $db->execute_query('SELECT description FROM fines WHERE fines_id=? AND member_id=? AND debet=0 AND credit=0', [$no,$id])->fetch_row();
        if (!$row || !str_starts_with($row[0],self::AWAL)) throw new DomainException('Catatan sudah diproses atau tidak cocok dengan anggota.');
        $p = explode(' | ', $row[0]);
        $buku = $p[2] === 'Buku';
        $msg = 'Penerimaan barang sudah dicatat.';
        if ($buku) {
            self::koleksi();
            if (count($p)!==6) throw new DomainException('Format catatan buku tidak dikenali.');
            $loanId = (int)$p[3];
            $kode = $p[4];
            $q = $db->execute_query("SELECT loan_id,member_id FROM loan l JOIN item i ON i.item_code=l.item_code
                WHERE l.item_code=? AND l.is_lent=1 AND l.is_return=0 AND i.item_status_id='MIS' LIMIT 2",[$kode]);
            $loan = $q->fetch_row();
            if ($q->num_rows!==1 || (int)$loan[0]!==$loanId || $loan[1]!==$id) {
                throw new DomainException('Data buku atau pinjaman berubah. Cocokkan riwayat terlebih dahulu.');
            }
            if ($aksi === 'terima') {
                // Penyelesaian dengan pengganti. Buku asli tidak ditambahkan kembali ke stok tersedia.
                $db->execute_query('UPDATE loan SET is_return=1,return_date=CURRENT_DATE,last_update=NOW()
                    WHERE loan_id=? AND member_id=? AND item_code=? AND is_lent=1 AND is_return=0',[$loanId,$id,$kode]);
                if ($db->affected_rows!==1) throw new DomainException('Pinjaman tidak aktif.');
                $db->execute_query('UPDATE loan_history SET is_return=1,return_date=CURRENT_DATE WHERE loan_id=?',[$loanId]);
                $msg = 'Pinjaman ditutup dengan pengganti. Buku asli tetap hilang. Daftarkan pengganti di Bibliografi dengan kode baru.';
            } else {
                $db->execute_query("UPDATE item SET item_status_id='0',last_update=NOW() WHERE item_code=? AND item_status_id='MIS'",[$kode]);
                if ($db->affected_rows!==1) throw new DomainException('Status buku sudah berubah.');
                $msg = 'Tanda hilang dibatalkan. Pinjaman tetap aktif. Jika buku sudah diserahkan, proses pengembalian seperti biasa.';
            }
        } elseif ($aksi==='batal') {
            $msg = 'Kewajiban dibatalkan. Riwayat tetap tersimpan.';
        }
        $hasil = $aksi==='terima' ? 'Diterima' : 'Dibatalkan';
        $p[1] = $hasil;
        $p[] = date('Y-m-d');
        $db->execute_query('UPDATE fines SET description=? WHERE fines_id=? AND member_id=? AND description=?',
            [implode(' | ', $p), $no, $id, $row[0]]);
        if ($db->affected_rows!==1) throw new DomainException('Periksa catatan pengganti dan riwayat pinjaman.');
        writeLog('staff', $_SESSION['uid'], 'circulation', 'Pengganti #'.$no.' '.$hasil);
        return $msg;
    }

    public static function proses(mysqli $db,string $id): string
    {
        $aksi = self::isi('barang_aksi');
        if (!TransaksiYspp::sah() || !in_array($aksi,['tambah','terima','batal'],true)
            || !isset($_SESSION['ys_form_barang']) || !hash_equals($_SESSION['ys_form_barang'], self::isi('form_barang'))) {
            throw new DomainException('Formulir sudah dipakai atau akses ditolak. Periksa catatan terbaru.');
        }
        unset($_SESSION['ys_form_barang']);
        return TransaksiYspp::jalankan($db, static fn() => $aksi === 'tambah' ? self::tambah($db,$id) : self::selesaikan($db,$id,$aksi));
    }
}

$ysMember = (string)$_SESSION['memberID'];
$ysEsc = static fn($v)=>htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if (isset($_POST['barang_aksi'])) {
    try {
        $_SESSION['ys_barang_hasil'] = [$ysMember, BarangYspp::proses($dbs,$ysMember)];
        if (!headers_sent()) {
            header('Location: fines_list.php',true,303);
            exit;
        }
    } catch (DomainException $e) {
        $ysError = $e->getMessage();
    } catch (Throwable $e) {
        $ysError = 'Status belum terkonfirmasi. Periksa riwayat dan status eksemplar sebelum mengulang.';
    }
}
$_SESSION['ys_form_barang'] ??= bin2hex(random_bytes(24));
$ysToken = TransaksiYspp::token().'<input type="hidden" name="form_barang" value="'.$_SESSION['ys_form_barang'].'">';
$ysList = $dbs->execute_query("SELECT fines_id,fines_date,description FROM fines
    WHERE member_id=? AND debet=0 AND credit=0 AND description LIKE 'YSPP | %'
    ORDER BY (description LIKE 'YSPP | Menunggu | %') DESC,fines_id DESC",[$ysMember]);
?>
<section class="ys-barang" aria-labelledby="judul-barang">
<h2 id="judul-barang">Barang dan buku pengganti</h2>
<p>Untuk ID <?= $ysEsc($ysMember) ?>. Pencatatan ini tidak menambah tagihan uang.</p>
<?php if (isset($ysError)): ?>
<div class="errorBox" role="alert"><?= $ysEsc($ysError) ?></div>
<?php elseif (($_SESSION['ys_barang_hasil'][0] ?? '') === $ysMember): ?>
<div class="ys-ok" role="status"><?= $ysEsc($_SESSION['ys_barang_hasil'][1]) ?></div>
<?php endif; unset($_SESSION['ys_barang_hasil']); ?>
<?php if ($can_write): ?>
<details <?= isset($ysError)?'open':'' ?>><summary>Catat pengganti</summary>
<form method="post" action="fines_list.php" id="ys-barang-form">
<?= $ysToken ?>
<label>Jenis pengganti<select name="jenis" class="form-control">
<option value="barang">Barang</option>
<option value="buku" <?= ($_POST['jenis']??'')==='buku'?'selected':'' ?>>Buku hilang</option>
</select></label>
<label>Nama barang atau judul buku pengganti<input class="form-control" name="rincian" required maxlength="90" placeholder="Contoh, buku tulis" value="<?= isset($ysError)?$ysEsc($_POST['rincian']??''):'' ?>"></label>
<label>Jumlah<input name="jumlah" type="number" min="1" max="999" required class="form-control" value="<?= isset($ysError)?$ysEsc($_POST['jumlah']??1):1 ?>"></label>
<label>Kode eksemplar asli untuk buku hilang<input name="kode" class="form-control" maxlength="20" value="<?= isset($ysError)?$ysEsc($_POST['kode']??''):'' ?>"></label>
<p>Untuk satu buku hilang, isi jumlah 1 dan masukkan kodenya. Status buku akan berubah menjadi hilang. Kosongkan kode untuk barang biasa.</p>
<button type="submit" class="btn btn-primary" name="barang_aksi" value="tambah">Simpan pengganti</button>
</form></details>
<?php endif; ?>
<?php if (!$ysList->num_rows): ?><p>Belum ada catatan pengganti.</p><?php endif; ?>
<?php while ($ysRow = $ysList->fetch_assoc()):
    $ysParts = explode(' | ', $ysRow['description']);
    $ysBuku = ($ysParts[2]??'')==='Buku';
    $ysPending = ($ysParts[1]??'')==='Menunggu';
?>
<article><strong><?= $ysEsc($ysParts[1]??'') ?> · <?= $ysEsc($ysParts[2]??'') ?></strong>
<p><?= $ysEsc($ysBuku?($ysParts[4]??'').' · '.($ysParts[5]??''):($ysParts[3]??'')) ?></p>
<small>Dicatat <?= $ysEsc($ysRow['fines_date']) ?><?= !$ysPending?' · Diproses '.$ysEsc(end($ysParts)):'' ?></small>
<?php if ($ysPending && $can_write): ?>
<form method="post" action="fines_list.php" class="ys-selesai">
<?= $ysToken ?><input type="hidden" name="nomor" value="<?= (int)$ysRow['fines_id'] ?>">
<details><summary>Proses catatan</summary>
<p><?= $ysBuku ? 'Terima pengganti untuk menutup pinjaman. Kode asli tetap hilang. Jika buku ditemukan, batalkan tanda hilang sebelum mengembalikannya.' : 'Konfirmasikan setelah barang diterima lengkap.' ?></p>
<button class="btn btn-primary" name="barang_aksi" value="terima">Terima pengganti</button>
<button class="btn btn-default" name="barang_aksi" value="batal"><?= $ysBuku?'Batalkan tanda hilang':'Batalkan kewajiban' ?></button>
</details></form>
<?php endif; ?>
</article>
<?php endwhile; ?>
</section>
<h2>Denda uang</h2>

