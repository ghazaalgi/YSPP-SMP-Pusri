<?php
defined('INDEX_AUTH') or exit;
require_once SB.'plugins/yspp_layanan/sekolah/Portal.php';
$ysPortal = new PortalSekolah($dbs);
$ysPortal->tampil();
if ($ysPortal->klasik) {
    include SB.'admin/default/home.php';
} elseif ($ysPortal->halaman === 'hari' && config('database_backup.auto') && $ysPortal->izin('sistem')) {
    // Jalankan juga pengingat dan proses cadangan bawaan bila diaktifkan.
    echo '<details><summary>Panel lengkap SLiMS</summary>';
    include SB.'admin/default/home.php';
    echo '</details>';
}
