<?php
/**
 * Admin Page: Kelola Usulan Buku Anggota
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

use Volnix\CSRF\CSRF;

do_checkIP('smc');
do_checkIP('smc-bibliography');

$can_read = utility::havePrivilege('bibliography', 'r');
$can_write = utility::havePrivilege('bibliography', 'w');

if (!$can_read) {
    die('<div class="errorBox">' . __('You are not authorized to view this section') . '</div>');
}

require_once __DIR__ . '/../includes/suggestion_helper.php';

$self_url = $_SERVER['PHP_SELF'] . '?mod=' . urlencode($_GET['mod'] ?? 'bibliography') . '&id=' . urlencode($_GET['id'] ?? '');
$status_filter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$feedback = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_status'])) {
        if (!$can_write) {
            $feedback = ['ok' => false, 'error' => 'Anda tidak memiliki hak akses untuk mengubah data usulan.'];
        } elseif (!CSRF::validate($_POST)) {
            $feedback = ['ok' => false, 'error' => 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.'];
        } else {
            $suggestion_id = (int)($_POST['suggestion_id'] ?? 0);
            $new_status = trim((string)($_POST['action_status'] ?? ''));
            $admin_note = trim((string)($_POST['admin_note'] ?? ''));
            $feedback = usulan_update_status($suggestion_id, $new_status, $admin_note, (int)($_SESSION['uid'] ?? 0), (int)($_POST['biblio_id'] ?? 0));
        }
    }

    $suggestions = usulan_get_all($status_filter !== '' ? $status_filter : null);
    $per_page = 25;
    $total_pages = max(1, (int)ceil(count($suggestions) / $per_page));
    $page = min($total_pages, max(1, (int)($_GET['hal'] ?? 1)));
    $suggestions = array_slice($suggestions, ($page - 1) * $per_page, $per_page);
} catch (\Throwable $e) {
    $page = $total_pages = 1;
    $feedback = ['ok' => false, 'error' => 'Terjadi kesalahan saat membaca atau memperbarui data usulan.'];
    $suggestions = [];
}
?>

<div class="menuBox">
    <div class="menuBoxInner biblioIcon">
        <div class="per_title">
            <h2>Usulan Buku Anggota</h2>
        </div>
        <div class="infoBox">
            Kelola usulan buku dari siswa/anggota: setujui, tolak (wajib disertai alasan), atau tandai sudah tersedia di katalog.
        </div>
    </div>
</div>

<div class="container-fluid mt-3">
    <?php if ($feedback !== null) : ?>
        <div class="alert alert-<?= !empty($feedback['ok']) ? 'success' : 'danger' ?>">
            <?= usulan_escape($feedback['ok'] ? $feedback['message'] : $feedback['error']) ?>
        </div>
    <?php endif; ?>

    <div class="mb-3">
        <a href="<?= usulan_escape($self_url) ?>" class="btn btn-sm <?= $status_filter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
        <a href="<?= usulan_escape($self_url . '&status=diajukan') ?>" class="btn btn-sm <?= $status_filter === 'diajukan' ? 'btn-primary' : 'btn-outline-secondary' ?>">Diajukan</a>
        <a href="<?= usulan_escape($self_url . '&status=disetujui') ?>" class="btn btn-sm <?= $status_filter === 'disetujui' ? 'btn-primary' : 'btn-outline-secondary' ?>">Disetujui</a>
        <a href="<?= usulan_escape($self_url . '&status=tersedia') ?>" class="btn btn-sm <?= $status_filter === 'tersedia' ? 'btn-primary' : 'btn-outline-secondary' ?>">Tersedia</a>
        <a href="<?= usulan_escape($self_url . '&status=ditolak') ?>" class="btn btn-sm <?= $status_filter === 'ditolak' ? 'btn-primary' : 'btn-outline-secondary' ?>">Ditolak</a>
    </div>

    <?php if (empty($suggestions)) : ?>
        <div class="alert alert-light border">Belum ada data usulan buku.</div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped bg-white">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Anggota</th>
                        <th>Judul &amp; Pengarang</th>
                        <th>Alasan Anggota</th>
                        <th>Status</th>
                        <th>Aksi Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suggestions as $row) :
                        $meta = usulan_status_meta((string)$row['status']);
                        $matches = in_array($row['status'], ['diajukan', 'disetujui'], true) ? usulan_find_existing_catalog((string)$row['title'], 3) : [];
                    ?>
                        <tr>
                            <td class="small"><?= usulan_escape($row['created_at']) ?></td>
                            <td>
                                <strong><?= usulan_escape($row['member_name'] ?? '-') ?></strong><br>
                                <small class="text-muted"><?= usulan_escape($row['member_id']) ?></small>
                            </td>
                            <td>
                                <strong><?= usulan_escape($row['title']) ?></strong>
                                <?php if (!empty($row['author'])) : ?>
                                    <div class="small text-muted">Pengarang: <?= usulan_escape($row['author']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($matches)) : ?>
                                    <div class="small text-warning mt-1">
                                        Mirip di katalog: <?= usulan_escape($matches[0]['title']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= !empty($row['reason']) ? usulan_escape($row['reason']) : '<span class="text-muted">-</span>' ?></td>
                            <td>
                                <span class="badge <?= usulan_escape($meta['badge']) ?>"><?= usulan_escape($meta['label']) ?></span>
                                <?php if (!empty($row['admin_note'])) : ?>
                                    <div class="small text-muted mt-1">Catatan: <?= usulan_escape($row['admin_note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="min-width: 240px;">
                                <?php if (!$can_write) : ?>
                                    <span class="text-muted small">Hanya baca</span>
                                <?php elseif ($row['status'] === 'diajukan') : ?>
                                    <form method="post" action="<?= usulan_escape($self_url . ($status_filter !== '' ? '&status=' . urlencode($status_filter) : '')) ?>" class="mb-2">
                                        <?= CSRF::getHiddenInputString(); ?>
                                        <input type="hidden" name="suggestion_id" value="<?= (int)$row['id'] ?>">
                                        <input type="hidden" name="admin_note" value="">
                                        <button type="submit" name="action_status" value="disetujui" class="btn btn-sm btn-info btn-block">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="post" action="<?= usulan_escape($self_url . ($status_filter !== '' ? '&status=' . urlencode($status_filter) : '')) ?>">
                                        <?= CSRF::getHiddenInputString(); ?>
                                        <input type="hidden" name="suggestion_id" value="<?= (int)$row['id'] ?>">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="admin_note" class="form-control" required placeholder="Alasan penolakan (wajib)">
                                            <div class="input-group-append">
                                                <button type="submit" name="action_status" value="ditolak" class="btn btn-danger">Tolak</button>
                                            </div>
                                        </div>
                                    </form>
                                <?php elseif ($row['status'] === 'disetujui') : ?>
                                    <form method="post" action="<?= usulan_escape($self_url . ($status_filter !== '' ? '&status=' . urlencode($status_filter) : '')) ?>">
                                        <?= CSRF::getHiddenInputString(); ?>
                                        <input type="hidden" name="suggestion_id" value="<?= (int)$row['id'] ?>">
                                        <input type="text" name="admin_note" class="form-control form-control-sm mb-1" placeholder="Catatan, atau alasan jika ditolak">
                                        <input type="number" min="1" name="biblio_id" class="form-control form-control-sm mb-1" placeholder="ID bibliografi" value="<?= (int)($matches[0]['biblio_id'] ?? 0) ?: '' ?>">
                                        <button type="submit" name="action_status" value="ditolak" class="btn btn-sm btn-outline-danger btn-block mb-1">Tolak</button>
                                        <button type="submit" name="action_status" value="tersedia" class="btn btn-sm btn-success btn-block" formnovalidate>
                                            Tandai Tersedia
                                        </button>
                                    </form>
                                <?php else : ?>
                                    <span class="text-muted small">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
            <a class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= usulan_escape($self_url . ($status_filter !== '' ? '&status=' . urlencode($status_filter) : '') . '&hal=' . $i) ?>"><?= $i ?></a>
        <?php endfor; ?>
    <?php endif; ?>
</div>
