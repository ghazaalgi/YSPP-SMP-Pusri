<?php
/**
 * Router halaman Visualisasi Data.
 *   (tanpa view) : bingkai di dalam panel admin
 *   view=app     : halaman grafik
 *   view=data    : data JSON satu kelompok
 */
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

use SLiMS\DB;

// hanya terima teks: parameter berbentuk array (?from[]=1) diabaikan
$visGet = static fn(string $key): string => is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
$view = $visGet('view');

require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-reporting');
require_once SB . 'admin/default/session.inc.php';

$visFail = static function (int $code, string $message) use ($view) {
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code($code);
    if ($view === 'data') {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['error' => $message]));
    }
    exit('<div class="errorBox">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>');
};

if (empty($_SESSION['uid'])) $visFail(401, 'Sesi login berakhir. Silakan login ulang.');
require SB . 'admin/default/session_check.inc.php';
if (!utility::havePrivilege('reporting', 'r')) $visFail(403, 'Anda tidak punya hak akses ke modul Pelaporan.');
// samakan dengan aturan menu SLiMS: selain admin utama, menu ini harus dicentang di grup pengguna
if ((int)$_SESSION['uid'] > 1 && !in_array($visGet('id'), (array)($_SESSION['priv']['reporting']['menus'] ?? []), true)) {
    $visFail(403, 'Menu Visualisasi Data belum diizinkan untuk grup Anda.');
}

require_once __DIR__ . '/lib/VisReport.php';

// Kelompok data => [judul, modul yang hak bacanya disyaratkan]
$visSections = [
    'ringkasan'  => ['Ringkasan', 'reporting'],
    'koleksi'    => ['Koleksi', 'bibliography'],
    'sirkulasi'  => ['Sirkulasi', 'circulation'],
    'anggota'    => ['Anggota', 'membership'],
    'pengunjung' => ['Pengunjung', 'reporting'],
    'denda'      => ['Denda', 'circulation'],
    'digital'    => ['Usulan & Digital', 'bibliography'],
    'opname'     => ['Stock Opname', 'stock_take'],
    'serial'     => ['Terbitan Berkala', 'serial_control'],
    'sistem'     => ['Sistem', 'system'],
];
$visAllowed = array_filter($visSections, static fn($s) => utility::havePrivilege($s[1], 'r'));
$visBase = SWB . 'admin/plugin_container.php?' . http_build_query([
    'mod' => $visGet('mod') ?: 'reporting',
    'id'  => $visGet('id'),
]);
$visAssets = SWB . 'plugins/' . rawurlencode(basename(__DIR__)) . '/assets/';
$visVer = static fn($f) => $visAssets . $f . '?v=' . @filemtime(__DIR__ . '/assets/' . $f);
$e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

if ($view === 'data') {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    $section = $visGet('section');
    if (!isset($visSections[$section])) $visFail(400, 'Kelompok data tidak dikenal.');
    if (!isset($visAllowed[$section])) $visFail(403, 'Anda tidak punya hak akses ke data ini.');

    try {
        $report = new VisReport(
            DB::getInstance(),
            $visGet('from'),
            $visGet('to'),
            $visGet('anon') === '1',
            static fn(string $module) => utility::havePrivilege($module, 'r')
        );
        echo json_encode($report->build($section), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (\InvalidArgumentException $ex) {
        $visFail(400, $ex->getMessage());
    } catch (\Throwable $ex) {
        error_log('[visualisasi_data] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
        $visFail(500, 'Data gagal diolah. Periksa log server.');
    }
    exit;
}

if ($view === 'app') {
    while (ob_get_level() > 0) ob_end_clean();
    header('Cache-Control: no-store');
    $config = [
        'endpoint' => $visBase . '&view=data',
        'sections' => array_map(static fn($k, $s) => ['key' => $k, 'title' => $s[0]], array_keys($visAllowed), array_values($visAllowed)),
        'library'  => (string)config('library_name', 'Perpustakaan'),
        'today'    => date('Y-m-d'),
    ];
    require __DIR__ . '/lib/app.view.php';
    exit;
}
?>
<div class="menuBox">
    <div class="menuBoxInner reportIcon">
        <div class="per_title"><h2>Visualisasi Data</h2></div>
        <a class="notAJAX btn btn-outline-primary" href="<?= $e(SWB . 'admin/index.php?mod=reporting') ?>">Kembali ke Pelaporan</a>
        <div class="infoBox">
            Grafik dan insight dari data perpustakaan, bisa diunduh.
            <a class="notAJAX btn btn-sm btn-outline-primary ml-2" target="_blank" rel="noopener" href="<?= $e($visBase . '&view=app') ?>">Buka layar penuh</a>
        </div>
    </div>
</div>
<iframe id="visFrame" title="Visualisasi Data" src="<?= $e($visBase . '&view=app') ?>" style="width:100%;height:75vh;border:0;display:block"></iframe>
<script>
(function () {
    function fit() {
        var f = document.getElementById('visFrame');
        if (f) f.style.height = Math.max(420, window.innerHeight - f.getBoundingClientRect().top - 40) + 'px';
    }
    fit();
    window.addEventListener('resize', fit);
})();
</script>
