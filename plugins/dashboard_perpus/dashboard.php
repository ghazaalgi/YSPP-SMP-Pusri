<?php
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');
do_checkIP('smc');
do_checkIP('smc-reporting');
if (!utility::havePrivilege('reporting', 'r')) die('<div class="errorBox">Tidak punya hak akses.</div>');

$db = \SLiMS\DB::getInstance();
$url = htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(['mod' => $_GET['mod'] ?? '', 'id' => $_GET['id'] ?? '']), ENT_QUOTES);
$msg = '';
if (isset($_POST['month'])) {
    $v = filter_var($_POST['visits'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $l = filter_var($_POST['loans'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if (utility::havePrivilege('reporting', 'w') && \Volnix\CSRF\CSRF::validate($_POST) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_POST['month']) && $v !== false && $l !== false) {
        $db->prepare('REPLACE INTO lib_baseline VALUES (?,?,?)')->execute([$_POST['month'], $v, $l]);
        $msg = 'Angka awal tersimpan.';
    } else {
        $msg = 'Gagal disimpan: periksa isian dan hak akses.';
    }
}
$count = function ($table, $col, $m) use ($db) {
    $q = $db->prepare("SELECT COUNT(*) FROM $table WHERE $col >= ? AND $col < DATE_ADD(?, INTERVAL 1 MONTH)");
    $q->execute(["$m-01", "$m-01"]);
    return (int)$q->fetchColumn();
};
$pct = function ($now, $before) {
    return $before ? sprintf('%+.1f%%', ($now - $before) / $before * 100) : 'belum bisa dihitung';
};
$base = $db->query('SELECT month, visits, loans FROM lib_baseline')->fetchAll(\PDO::FETCH_UNIQUE | \PDO::FETCH_ASSOC);
$rows = [];
for ($i = 6; $i >= 0; $i--) {
    $m = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
    $rows[$m] = $base[$m] ?? ['visits' => $count('visitor_count', 'checkin_date', $m), 'loans' => $count('loan', 'loan_date', $m)];
}
?>
<div class="menuBox"><div class="menuBoxInner"><div class="per_title"><h2>Dashboard Perpustakaan</h2></div></div></div>
<div class="container-fluid">
<?php if ($msg) : ?><div class="alert alert-info"><?= $msg ?></div><?php endif; ?>
<table class="table table-bordered bg-white">
<tr><th>Bulan</th><th>Kunjungan</th><th>Perubahan</th><th>Pinjaman</th><th>Perubahan</th><th>Sumber</th></tr>
<?php $prev = null; foreach ($rows as $m => $r) : ?>
<tr><td><?= $m ?><?= $m === date('Y-m') ? ' (berjalan)' : '' ?></td>
<td><?= (int)$r['visits'] ?></td><td><?= $prev ? $pct($r['visits'], $prev['visits']) : '-' ?></td>
<td><?= (int)$r['loans'] ?></td><td><?= $prev ? $pct($r['loans'], $prev['loans']) : '-' ?></td>
<td><?= isset($base[$m]) ? 'Input manual' : 'Sistem' ?></td></tr>
<?php $prev = $r; endforeach; ?>
</table>
<form method="post" action="<?= $url ?>" class="form-inline">
<?= \Volnix\CSRF\CSRF::getHiddenInputString() ?>
<input type="month" name="month" required class="form-control mr-2" aria-label="Bulan">
<input type="number" min="0" name="visits" required placeholder="Kunjungan" class="form-control mr-2">
<input type="number" min="0" name="loans" required placeholder="Pinjaman" class="form-control mr-2">
<button class="btn btn-primary">Simpan angka awal</button>
</form></div>
