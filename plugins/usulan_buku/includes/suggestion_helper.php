<?php
/**
 * Helper functions for Book Suggestion (Usulan Buku) plugin.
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

use SLiMS\DB;

const USULAN_MAX_ACTIVE = 3;

/**
 * Escape output HTML dengan aman.
 */
function usulan_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Label dan warna badge status usulan.
 */
function usulan_status_meta(string $status): array
{
    $map = [
        'diajukan'  => ['label' => 'Diajukan',  'badge' => 'badge-warning'],
        'disetujui' => ['label' => 'Disetujui', 'badge' => 'badge-info'],
        'ditolak'   => ['label' => 'Ditolak',   'badge' => 'badge-danger'],
        'tersedia'  => ['label' => 'Tersedia',  'badge' => 'badge-success'],
    ];
    return $map[$status] ?? ['label' => usulan_escape($status), 'badge' => 'badge-secondary'];
}

/**
 * Hitung jumlah usulan aktif ('diajukan' atau 'disetujui') milik anggota tertentu.
 */
function usulan_count_active_by_member(string $member_id): int
{
    $pdo = DB::getInstance();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_suggestion WHERE member_id = ? AND status IN ('diajukan', 'disetujui')");
    $stmt->execute([$member_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Cari judul buku yang mirip/sudah ada di katalog (tabel biblio).
 */
function usulan_find_existing_catalog(string $title, int $limit = 5): array
{
    $normalized = trim(preg_replace('/\s+/', ' ', $title));
    if (mb_strlen($normalized) < 2) {
        return [];
    }

    $pdo = DB::getInstance();
    $stmt = $pdo->prepare("SELECT biblio_id, title, call_number FROM biblio WHERE LOWER(title) LIKE LOWER(?) ORDER BY biblio_id DESC LIMIT " . (int)$limit);
    $stmt->execute(['%' . $normalized . '%']);
    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
}

/**
 * Ambil daftar usulan milik satu anggota.
 */
function usulan_get_by_member(string $member_id): array
{
    $pdo = DB::getInstance();
    $stmt = $pdo->prepare("SELECT id, title, author, reason, status, admin_note, created_at, updated_at FROM book_suggestion WHERE member_id = ? ORDER BY created_at DESC");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
}

/**
 * Validasi dan simpan usulan buku baru dari anggota.
 */
function usulan_create_for_member(string $member_id, array $input, bool $confirm_duplicate = false): array
{
    $title  = trim(preg_replace('/\s+/', ' ', (string)($input['title'] ?? '')));
    $author = trim(preg_replace('/\s+/', ' ', (string)($input['author'] ?? '')));
    $reason = trim((string)($input['reason'] ?? ''));

    if ($title === '') {
        return ['ok' => false, 'error' => 'Judul buku wajib diisi.'];
    }
    if (mb_strlen($title) > 255) {
        return ['ok' => false, 'error' => 'Judul buku maksimal 255 karakter.'];
    }
    if (mb_strlen($author) > 255) {
        return ['ok' => false, 'error' => 'Nama pengarang maksimal 255 karakter.'];
    }
    if (mb_strlen($reason) > 1000) {
        return ['ok' => false, 'error' => 'Alasan pengajuan maksimal 1000 karakter.'];
    }

    if (usulan_count_active_by_member($member_id) >= USULAN_MAX_ACTIVE) {
        return ['ok' => false, 'error' => 'Kamu sudah mencapai batas maksimal ' . USULAN_MAX_ACTIVE . ' usulan aktif (Diajukan/Disetujui). Tunggu hingga ada usulan yang selesai diproses.'];
    }

    // Cek apakah judul sudah ada di katalog jika belum dikonfirmasi tetap lanjut
    $existing = usulan_find_existing_catalog($title);
    if (!empty($existing) && !$confirm_duplicate) {
        return [
            'ok' => false,
            'warning_duplicate' => true,
            'matches' => $existing,
            'error' => 'Judul yang mirip sudah ditemukan di katalog perpustakaan. Periksa daftar di bawah sebelum melanjutkan.'
        ];
    }

    $pdo = DB::getInstance();
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("INSERT INTO book_suggestion (member_id, title, author, reason, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'diajukan', ?, ?)");
    $ok = $stmt->execute([
        $member_id,
        $title,
        $author !== '' ? $author : null,
        $reason !== '' ? $reason : null,
        $now,
        $now
    ]);

    if (!$ok) {
        return ['ok' => false, 'error' => 'Gagal menyimpan usulan buku. Silakan coba lagi.'];
    }

    return ['ok' => true, 'message' => 'Usulan buku berhasil dikirim!'];
}

/**
 * Ambil semua usulan untuk petugas (opsional filter status).
 */
function usulan_get_all(?string $status_filter = null): array
{
    $pdo = DB::getInstance();
    $allowed_statuses = ['diajukan', 'disetujui', 'ditolak', 'tersedia'];
    $sql = "SELECT bs.*, m.member_name
            FROM book_suggestion AS bs
            LEFT JOIN member AS m ON bs.member_id = m.member_id";
    $params = [];

    if ($status_filter !== null && in_array($status_filter, $allowed_statuses, true)) {
        $sql .= " WHERE bs.status = ?";
        $params[] = $status_filter;
    }

    $sql .= " ORDER BY FIELD(bs.status, 'diajukan', 'disetujui', 'tersedia', 'ditolak'), bs.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
}

/**
 * Perbarui status usulan oleh petugas dengan validasi transisi status.
 */
function usulan_update_status(int $id, string $new_status, string $admin_note, int $reviewer_uid, int $biblio_id = 0): array
{
    $pdo = DB::getInstance();
    $stmt = $pdo->prepare("SELECT id, status FROM book_suggestion WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch(\PDO::FETCH_ASSOC);

    if (!$row) {
        return ['ok' => false, 'error' => 'Data usulan tidak ditemukan.'];
    }

    $current = $row['status'];
    $valid_transitions = [
        'diajukan'  => ['disetujui', 'ditolak'],
        'disetujui' => ['tersedia', 'ditolak'],
    ];

    if (!isset($valid_transitions[$current]) || !in_array($new_status, $valid_transitions[$current], true)) {
        return ['ok' => false, 'error' => 'Perubahan status dari "' . $current . '" ke "' . $new_status . '" tidak diperbolehkan.'];
    }

    $admin_note = trim($admin_note);
    if ($new_status === 'ditolak' && $admin_note === '') {
        return ['ok' => false, 'error' => 'Alasan penolakan wajib diisi jika menolak usulan.'];
    }
    if (mb_strlen($admin_note) > 1000) {
        return ['ok' => false, 'error' => 'Catatan petugas maksimal 1000 karakter.'];
    }

    if ($new_status === 'tersedia') {
        $cek = $pdo->prepare("SELECT biblio_id FROM biblio WHERE biblio_id = ?");
        $cek->execute([$biblio_id]);
        if (!$cek->fetchColumn()) {
            return ['ok' => false, 'error' => 'Isi ID bibliografi buku yang ada di katalog.'];
        }
    }

    $upd = $pdo->prepare("UPDATE book_suggestion SET biblio_id = ?, status = ?, admin_note = ?, reviewed_by = ?, updated_at = ? WHERE id = ?");
    $ok = $upd->execute([
        $new_status === 'tersedia' ? $biblio_id : null,
        $new_status,
        $admin_note !== '' ? $admin_note : null,
        $reviewer_uid,
        date('Y-m-d H:i:s'),
        $id
    ]);

    if (!$ok) {
        return ['ok' => false, 'error' => 'Gagal memperbarui status usulan.'];
    }

    return ['ok' => true, 'message' => 'Status usulan berhasil diperbarui menjadi "' . $new_status . '".'];
}
