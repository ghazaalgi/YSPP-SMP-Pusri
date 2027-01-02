<?php
// Berkas pendukung SLiMS tidak menampilkan halaman tersendiri.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit;
}
