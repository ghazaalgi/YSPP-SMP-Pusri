<?php if (!defined('INDEX_AUTH')) die(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Visualisasi Data</title>
    <link rel="stylesheet" href="<?= $e($visVer('app.css')) ?>">
    <link rel="stylesheet" href="<?= $e(SWB . 'template/yspp/assets/css/tokens.css') ?>">
</head>
<body data-config="<?= $e(json_encode($config, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
<header class="toolbar">
    <a class="vis-back" target="_top" href="<?= $e(SWB . 'admin/index.php?mod=reporting') ?>">Kembali ke Pelaporan</a>
    <nav id="tabs" class="tabs" aria-label="Kelompok data"></nav>
    <form id="filters" class="filters">
        <label>Periode
            <select id="preset">
                <option value="30">30 hari terakhir</option>
                <option value="90">90 hari terakhir</option>
                <option value="180">6 bulan terakhir</option>
                <option value="365" selected>12 bulan terakhir</option>
                <option value="ajaran">Tahun ajaran berjalan</option>
                <option value="semua">Semua data</option>
                <option value="custom">Pilih tanggal</option>
            </select>
        </label>
        <label class="custom" hidden>Dari <input type="date" id="from"></label>
        <label class="custom" hidden>Sampai <input type="date" id="to"></label>
        <button type="submit" class="custom primary" hidden>Terapkan</button>
        <label class="check"><input type="checkbox" id="anon"> Samarkan nama anggota</label>
        <span class="spacer"></span>
        <button type="button" id="pdfTab">Unduh PDF tab ini</button>
        <button type="button" id="pdfAll" class="primary">Unduh laporan lengkap (PDF)</button>
    </form>
</header>
<main>
    <p id="status" role="status" aria-live="polite"></p>
    <section id="kpis" class="kpis"></section>
    <section id="notes" class="notes" hidden></section>
    <section id="charts" class="grid"></section>
</main>
<script src="<?= $e($visVer('vendor/echarts.min.js')) ?>"></script>
<script src="<?= $e($visVer('vendor/jspdf.umd.min.js')) ?>"></script>
<script src="<?= $e($visVer('app.js')) ?>"></script>
</body>
</html>
