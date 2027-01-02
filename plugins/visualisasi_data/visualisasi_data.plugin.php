<?php
/**
 * Plugin Name: Visualisasi Data
 * Plugin URI: https://github.com/ghazaalgi/YSPP-SMP-Pusri
 * Description: Grafik dan insight untuk data koleksi, sirkulasi, anggota, pengunjung, denda, dan sistem. Bisa diunduh (PNG, SVG, CSV, PDF).
 * Version: 1.0.0
 * Author: Tim KP
 */
\SLiMS\Plugins::getInstance()->registerMenu('reporting', 'Visualisasi Data', __DIR__ . '/index.php');
