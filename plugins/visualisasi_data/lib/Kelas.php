<?php
defined('INDEX_AUTH') or exit;

/** Potongan SQL tetap. Nama kelas berasal dari tipe anggota, bukan nama sekolah. */
final class KelasYspp
{
    public const SEKARANG = "COALESCE(NULLIF(TRIM(t.member_type_name),''), NULLIF(TRIM(m.inst_name),''), 'Tanpa tipe')";
    public const PINJAMAN = "COALESCE(NULLIF(TRIM(h.member_type_name),''), ".self::SEKARANG.")";
    public const ANGGOTA = " LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id ";
    public const RIWAYAT = " LEFT JOIN member m ON m.member_id=l.member_id
        LEFT JOIN loan_history h ON h.loan_id=l.loan_id ".self::ANGGOTA;
}
