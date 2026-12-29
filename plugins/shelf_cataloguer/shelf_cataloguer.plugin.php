<?php
/**
 * Plugin Name: Shelf Cataloguer
 * Plugin URI: https://github.com/ghazaalgi/YSPP-SMP-Pusri
 * Description: Automatic scanning identifier to make book cataloguing easier
 * Version: 1.0.0
 * Author: Muhammad Wildan Aziz (Internal SMP Pusri Intern Team)
 */

use SLiMS\Plugins;

// Register plugin menu entry to Bibliography section.
$plugin = Plugins::getInstance();
$plugin->registerMenu('bibliography', 'Shelf Cataloguer', __DIR__ . '/admin_launcher.php');