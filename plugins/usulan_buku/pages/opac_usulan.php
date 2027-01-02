<?php
/**
 * OPAC Page: Usulan Buku oleh Anggota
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

require_once __DIR__ . '/../includes/suggestion_helper.php';

$opac->page_title = 'Usulan Buku | ' . $sysconf['library_name'];

if (!utility::isMemberLogin()) {
    $login_url = 'index.php?p=member&destination=' . urlencode('index.php?p=usulan_buku');
    echo '<div class="container py-4">';
    echo '<div class="card border-0 shadow-sm"><div class="card-body text-center py-5">';
    echo '<h2 class="h4 font-weight-bold mb-2">Usulan Buku Perpustakaan</h2>';
    echo '<p class="text-muted mb-4">Silakan masuk menggunakan akun anggota terlebih dahulu untuk mengusulkan buku dan memantau status usulanmu.</p>';
    echo '<a href="' . usulan_escape($login_url) . '" class="btn btn-primary">Masuk sebagai Anggota</a>';
    echo '</div></div></div>';
    return;
}

$member_id = (string)$_SESSION['mid'];
$feedback = null;
$duplicate_matches = [];
$form_title = '';
$form_author = '';
$form_reason = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_usulan'])) {
        $form_title = trim((string)($_POST['title'] ?? ''));
        $form_author = trim((string)($_POST['author'] ?? ''));
        $form_reason = trim((string)($_POST['reason'] ?? ''));

        if (!CSRF::validate($_POST)) {
            $feedback = ['ok' => false, 'error' => 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.'];
        } else {
            $confirm_dup = isset($_POST['confirm_duplicate']) && $_POST['confirm_duplicate'] === '1';
            $feedback = usulan_create_for_member($member_id, [
                'title'  => $form_title,
                'author' => $form_author,
                'reason' => $form_reason,
            ], $confirm_dup);

            if (!empty($feedback['matches'])) {
                $duplicate_matches = $feedback['matches'];
            }
            if (!empty($feedback['ok'])) {
                $form_title = '';
                $form_author = '';
                $form_reason = '';
            }
        }
    }

    $active_count = usulan_count_active_by_member($member_id);
    $suggestions = usulan_get_by_member($member_id);
} catch (\Throwable $e) {
    $feedback = ['ok' => false, 'error' => 'Terjadi gangguan saat memproses data usulan. Silakan hubungi pustakawan.'];
    $active_count = 0;
    $suggestions = [];
}
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 font-weight-bold mb-1">Usulan Buku</h1>
            <p class="text-muted small mb-0">Ajukan buku yang ingin kamu baca agar dapat dipertimbangkan oleh perpustakaan.</p>
        </div>
        <span class="badge badge-primary p-2 mt-2 mt-sm-0">
            Usulan aktif: <?= (int)$active_count ?> / <?= USULAN_MAX_ACTIVE ?>
        </span>
    </div>

    <?php if ($feedback !== null) : ?>
        <?php if (!empty($feedback['ok'])) : ?>
            <div class="alert alert-success" role="alert"><?= usulan_escape($feedback['message']) ?></div>
        <?php elseif (!empty($duplicate_matches)) : ?>
            <div class="alert alert-warning" role="alert">
                <strong>Perhatian:</strong> <?= usulan_escape($feedback['error']) ?>
                <ul class="mt-2 mb-0">
                    <?php foreach ($duplicate_matches as $match) : ?>
                        <li>
                            <a href="index.php?p=show_detail&amp;id=<?= (int)$match['biblio_id'] ?>" target="_blank" rel="noopener">
                                <?= usulan_escape($match['title']) ?>
                            </a>
                            <?php if (!empty($match['call_number'])) : ?>
                                <small class="text-muted">(Rak: <?= usulan_escape($match['call_number']) ?>)</small>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php else : ?>
            <div class="alert alert-danger" role="alert"><?= usulan_escape($feedback['error'] ?? 'Terjadi kesalahan.') ?></div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row">
        <div class="col-12 col-lg-5 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 font-weight-bold mb-3">Formulir Usulan Baru</h2>
                    <?php if ($active_count >= USULAN_MAX_ACTIVE) : ?>
                        <div class="alert alert-info mb-0">
                            Kamu sudah memiliki <?= USULAN_MAX_ACTIVE ?> usulan aktif. Kamu bisa mengajukan lagi setelah salah satu usulan selesai diproses.
                        </div>
                    <?php else : ?>
                        <form method="post" action="index.php?p=usulan_buku">
                            <?= CSRF::getHiddenInputString(); ?>
                            <div class="form-group">
                                <label for="usulan-title">Judul Buku <span class="text-danger">*</span></label>
                                <input type="text"
                                       id="usulan-title"
                                       name="title"
                                       class="form-control"
                                       maxlength="255"
                                       required
                                       value="<?= usulan_escape($form_title) ?>"
                                       placeholder="Contoh: Laskar Pelangi">
                            </div>
                            <div class="form-group">
                                <label for="usulan-author">Pengarang</label>
                                <input type="text"
                                       id="usulan-author"
                                       name="author"
                                       class="form-control"
                                       maxlength="255"
                                       value="<?= usulan_escape($form_author) ?>"
                                       placeholder="Contoh: Andrea Hirata">
                            </div>
                            <div class="form-group">
                                <label for="usulan-reason">Alasan Mengusulkan</label>
                                <textarea id="usulan-reason"
                                          name="reason"
                                          rows="3"
                                          maxlength="1000"
                                          class="form-control"
                                          placeholder="Contoh: Untuk bahan bacaan tugas Bahasa Indonesia"><?= usulan_escape($form_reason) ?></textarea>
                            </div>
                            <?php if (!empty($duplicate_matches)) : ?>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="confirm-dup" name="confirm_duplicate" value="1">
                                    <label class="form-check-label" for="confirm-dup">
                                        Saya sudah melihat buku yang mirip di atas dan tetap ingin mengusulkan judul ini.
                                    </label>
                                </div>
                            <?php endif; ?>
                            <button type="submit" name="submit_usulan" value="1" class="btn btn-primary btn-block">
                                Kirim Usulan
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 font-weight-bold mb-3">Daftar Usulan Saya</h2>
                    <?php if (empty($suggestions)) : ?>
                        <p class="text-muted mb-0">Kamu belum pernah mengajukan usulan buku.</p>
                    <?php else : ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($suggestions as $item) :
                                $meta = usulan_status_meta((string)$item['status']);
                            ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?= usulan_escape($item['title']) ?></strong>
                                            <?php if (!empty($item['author'])) : ?>
                                                <div class="small text-muted">Pengarang: <?= usulan_escape($item['author']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="badge <?= usulan_escape($meta['badge']) ?> ml-2">
                                            <?= usulan_escape($meta['label']) ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($item['reason'])) : ?>
                                        <div class="small mt-1">Alasanmu: <?= usulan_escape($item['reason']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['admin_note'])) : ?>
                                        <div class="small mt-1 text-dark bg-light p-2 rounded">
                                            <strong>Catatan Pustakawan:</strong> <?= usulan_escape($item['admin_note']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['biblio_id'])) : ?>
                                        <a class="d-block mt-1" href="index.php?p=show_detail&id=<?= (int)$item['biblio_id'] ?>">Lihat buku di katalog</a>
                                    <?php endif; ?>
                                    <div class="small text-muted mt-1">
                                        Diajukan: <?= usulan_escape($item['created_at']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
