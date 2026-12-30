<?php
/**
 * Plugin Name: Dashboard Perpustakaan
 * Description: Kunjungan dan peminjaman per bulan beserta persentase perubahan
 * Version: 1.0.0
 * Author: Tim KP
 */
\SLiMS\Plugins::getInstance()->registerMenu('reporting', 'Dashboard Perpustakaan', __DIR__ . '/dashboard.php');
