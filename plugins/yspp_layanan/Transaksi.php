<?php
defined('INDEX_AUTH') or exit;

/** Satu kunci per basis data, termasuk pada tabel MyISAM. Hanya selama perubahan. */
final class TransaksiYspp
{
    public static function jalankan(mysqli $db, callable $aksi)
    {
        $nama = $db->query("SELECT CONCAT('yspp.',LEFT(DATABASE(),58))")->fetch_row()[0];
        $lock = $db->execute_query('SELECT GET_LOCK(?, 5)', [$nama]);
        if ((int)$lock->fetch_row()[0] !== 1) {
            throw new RuntimeException('Sirkulasi sedang sibuk.');
        }
        try {
            return $aksi();
        } finally {
            $db->execute_query('SELECT RELEASE_LOCK(?)', [$nama]);
        }
    }

    public static function token(): string
    {
        $_SESSION['ys_transaksi'] ??= bin2hex(random_bytes(32));
        return '<input type="hidden" name="ys_transaksi" value="'.$_SESSION['ys_transaksi'].'">';
    }

    public static function sah(): bool
    {
        return !empty($_SESSION['memberID']) && !empty($_SESSION['ys_transaksi'])
            && is_string($_POST['ys_transaksi'] ?? null)
            && hash_equals($_SESSION['ys_transaksi'], $_POST['ys_transaksi'])
            && utility::havePrivilege('circulation','r') && utility::havePrivilege('circulation','w');
    }

    /** Putar ulang aturan SLiMS dengan kondisi terkini, tanpa mengganti tanggal pilihan petugas. */
    public static function periksa(mysqli $db, string $anggota): ?string
    {
        $lama = $_SESSION['temp_loan'] ?? [];
        $_SESSION['temp_loan'] = [];
        try {
            foreach ($lama as $baris) {
                $kode = $baris['item_code'];
                $cek = new circulation($db, $db->real_escape_string($anggota));
                $cek->holiday_dayname = $_SESSION['holiday_dayname'] ?? ['Sun'];
                $cek->holiday_date = $_SESSION['holiday_date'] ?? [];
                if (!$cek->valid() || !$cek->member_type_id) {
                    return 'Data anggota atau tipe keanggotaannya tidak ditemukan.';
                }
                $hasil = $cek->addLoanSession($kode, $baris['ys_override'] ?? 0);
                if ($hasil !== ITEM_SESSION_ADDED) {
                    $sebab = match ($hasil) {
                        ITEM_UNAVAILABLE => 'sudah dipinjam atau tercantum dua kali',
                        ITEM_LOAN_FORBID => 'tidak dapat dipinjam',
                        ITEM_RESERVED => 'sudah dipesan anggota lain',
                        LOAN_LIMIT_REACHED => 'melewati batas pinjaman',
                        ITEM_NOT_FOUND => 'tidak ditemukan',
                        default => 'tidak dapat dipinjam oleh anggota ini'
                    };
                    return "Kode $kode $sebab. Hapus kode tersebut dari Peminjaman, lalu simpan kembali.";
                }
                $baru = end($_SESSION['temp_loan']);
                if ((int)$baru['loan_rules_id'] !== (int)$baris['loan_rules_id'] ||
                    $baris['due_date'] < $baris['loan_date'] || $baris['due_date'] > $cek->expire_date) {
                    return "Aturan atau tanggal untuk $kode tidak sesuai. Hapus lalu pindai ulang.";
                }
            }
            return null;
        } finally {
            $_SESSION['temp_loan'] = $lama;
        }
    }

    /** Tampilkan juga di halaman induk karena formulir Simpan memakai iframe tersembunyi. */
    public static function pesan(string $teks): void
    {
        $isi = json_encode($teks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
        echo '<div role="alert" class="errorBox">'.htmlspecialchars($teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>';
        echo '<script>(function(){const d=parent.document, t=d.querySelector(".ys-reminder") || d.querySelector("#mainContent");
            if(!t)return;
            let a=d.getElementById("ys-kendala");
            if(!a){a=d.createElement("div");a.id="ys-kendala";a.tabIndex=-1;a.className="alert alert-danger";a.setAttribute("role","alert");t.prepend(a)}
            a.textContent='.$isi.';a.focus()})()</script>';
    }
}
