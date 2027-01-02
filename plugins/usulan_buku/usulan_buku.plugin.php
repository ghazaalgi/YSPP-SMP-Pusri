<?php
/**
 * Plugin Name: Usulan Buku
 * Plugin URI: https://slims.web.id
 * Description: Fitur usulan buku oleh anggota perpustakaan sekolah beserta persetujuan petugas.
 * Version: 1.0.0
 * Author: Perpustakaan Digital SMP
 */

// get instance of plugin object
$plugin = \SLiMS\Plugins::getInstance();

// Daftarkan halaman OPAC untuk anggota (?p=usulan_buku)
$plugin->registerMenu('opac', 'Usulan Buku', __DIR__ . '/pages/opac_usulan.php');

// Daftarkan menu Admin pada modul Bibliography
$plugin->registerMenu('bibliography', __('Usulan Buku'), __DIR__ . '/pages/admin_usulan.php');
