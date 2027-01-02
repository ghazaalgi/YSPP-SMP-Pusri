<?php
defined('INDEX_AUTH') || die('Direct access is not allowed.');

// plugin_container.php doesn't start the SenayanAdmin session, so load it here
require_once SB . 'admin/default/session.inc.php';

$pluginId = (string)($_GET['id'] ?? '');
$baseUrl  = SWB . 'admin/plugin_container.php?mod=bibliography&id=' . rawurlencode($pluginId);
$view     = $_GET['view'] ?? '';

// Dispatch API first so api.php can return JSON 401/403 instead of HTML
if ($view === 'api') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    define('SC_ROUTED', true);
    define('SC_BASE_URL', $baseUrl);
    require __DIR__ . '/api.php';
    exit;
}

if (empty($_SESSION['uid'])) {
    if ($view === 'app') {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $loginUrl    = SWB . 'index.php?p=login';
        $adminPrefix = SWB . 'admin/';
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1.0">
          <title>Login — Shelf Cataloguer</title>
          <style>
            * { box-sizing: border-box; }
            html, body { margin: 0; height: 100vh; height: 100dvh; font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; }
            body { display: flex; flex-direction: column; }
            .gate-bar {
              padding: 10px 14px; background: #0f172a; color: #f8fafc;
              font-size: 0.9rem; font-weight: 600; flex-shrink: 0;
            }
            iframe { flex: 1; width: 100%; border: 0; background: #fff; }
          </style>
        </head>
        <body>
          <div class="gate-bar">Login untuk membuka Shelf Cataloguer</div>
          <iframe id="sc-login-frame" src="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" title="SLiMS Login"></iframe>
          <script>
            (function () {
              const frame = document.getElementById('sc-login-frame');
              const adminPrefix = <?= json_encode($adminPrefix) ?>;
              let done = false;

              function checkRedirect() {
                if (done) return;
                try {
                  const path = frame.contentWindow.location.pathname || '';
                  if (path.startsWith(adminPrefix)) {
                    done = true;
                    clearInterval(timer);
                    frame.style.visibility = 'hidden';
                    window.location.reload();
                  }
                } catch {}
              }

              const timer = setInterval(checkRedirect, 150);
              frame.addEventListener('load', checkRedirect);
            })();
          </script>
        </body>
        </html>
        <?php
        exit;
    }
    http_response_code(401);
    echo '<div class="errorBox">Session expired. Please log in again.</div>';
    exit;
}

if (!utility::havePrivilege('bibliography', 'r')) {
    http_response_code(403);
    echo '<div class="errorBox">Access denied: Bibliography permission required.</div>';
    exit;
}

if ($view === 'app') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    define('SC_ROUTED', true);
    define('SC_BASE_URL', $baseUrl);
    require __DIR__ . '/app.php';
    exit;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$appRel = $baseUrl . '&view=app';
$appAbs = $scheme . '://' . $host . $appRel;
?>

<link rel="stylesheet" href="<?= SWB ?>plugins/shelf_cataloguer/assets/admin_launcher.php.css" />

<div class="mainContainer">
    <div class="titleContainer">
        <div>
            <strong>Shelf Cataloguer</strong>
            <span class="subtitle">
                Scanner USB dapat digunakan di PC. Untuk penggunaan mobile, 
                kunjungi halaman di ponsel dengan scan QR.
            </span>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" id="sc-qr-btn" class="btn btn-default btn-sm">
                Phone QR
            </button>
            <a href="<?= htmlspecialchars($appRel, ENT_QUOTES, 'UTF-8'); ?>"
                target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                Buka di Desktop
            </a>
        </div>
    </div>

    <div id="sc-qr-panel" class="qr-panel">
        <div id="sc-qr-box" class="qr-box"></div>
        <div style="font-size: 0.875rem; color: #334155;">
            <strong>Buka di Mobile</strong> <br>
            URL: <code><?= htmlspecialchars($appAbs, ENT_QUOTES, 'UTF-8') ?></code> <br>
            <span style="color: #64748b;">Log in di ponsel, lalu bookmark atau tambahkan ke Homescreen</span>
        </div>
    </div>

    <iframe src="<?= htmlspecialchars($appRel, ENT_QUOTES, 'UTF-8') ?>" 
            class="qr-desktop-iframe"
            allow="camera"
            title="Shelf Cataloguer"></iframe>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    (function() {
        var btn = document.getElementById("sc-qr-btn")
        var panel = document.getElementById("sc-qr-panel")
        var box = document.getElementById("sc-qr-box")

        if (!btn || !panel || !box) {
            console.warn('Phone QR: missing element(s)', { btn: !!btn, panel: !!panel, box: !!box });
            return;
        }

        var rendered = false
        btn.addEventListener('click', function() {
            var isHidden = window.getComputedStyle(panel).display === 'none';
            panel.style.display = isHidden ? 'flex' : 'none';
            if (!isHidden || rendered) return;

            if (typeof QRCode === 'undefined') {
                box.textContent = 'QR library not loaded yet.';
                return;
            }
            new QRCode(
                box,
                {
                    text: <?= json_encode($appAbs) ?>,
                    width: 140,
                    height: 140
                }
            )
            rendered = true
        })
    })()
</script>