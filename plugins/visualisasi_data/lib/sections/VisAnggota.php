<?php
require_once dirname(__DIR__).'/Kelas.php';
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

/** Anggota dan pengunjung */
trait VisAnggota
{
    protected function sectionAnggota(): void
    {
        $today = $this->today->format('Y-m-d');
        $soon = $this->today->modify('+30 days')->format('Y-m-d');
        [$start, $end] = $this->range();
        $total = $this->count('SELECT COUNT(*) FROM member');
        $pending = $this->count('SELECT COUNT(*) FROM member WHERE is_pending = 1');
        $expired = $this->count('SELECT COUNT(*) FROM member WHERE is_pending = 0 AND expire_date < ?', [$today]);
        $expiring = $this->count('SELECT COUNT(*) FROM member WHERE is_pending = 0 AND expire_date >= ? AND expire_date <= ?', [$today, $soon]);
        $active = $total - $pending - $expired;
        [$new, $delta] = $this->compare('member', 'register_date');
        $this->kpi('Anggota terdaftar', $this->nf($total), 'posisi saat ini');
        $this->kpi('Masih berlaku', $this->nf($active), $this->pct($active, $total) . ' dari terdaftar');
        $this->kpi('Anggota baru', $this->nf($new), 'dalam periode', $delta);
        $this->kpi('Habis ≤30 hari', $this->nf($expiring), 'perlu diperpanjang');

        $this->bars('anggota_status', 'Status keanggotaan', 'hbar',
            ['Aktif' => $active - $expiring, 'Habis ≤30 hari' => $expiring, 'Kedaluwarsa' => $expired, 'Ditangguhkan' => $pending], 'Anggota',
            "{$this->nf($expired)} anggota sudah kedaluwarsa dan {$this->nf($expiring)} akan menyusul dalam 30 hari.", 'Status',
            ['scope' => 'terkini', 'statusColors' => ['good', 'warning', 'critical', 'serious']]);

        $map = $this->labelMap($this->rows('SELECT t.member_type_name k, COUNT(*) n FROM member m LEFT JOIN mst_member_type t ON t.member_type_id = m.member_type_id GROUP BY t.member_type_name ORDER BY n DESC'));
        $this->bars('anggota_tipe', 'Anggota per tipe', 'hbar', $map, 'Anggota', $this->topText(array_keys($map), array_values($map), 'anggota'), 'Tipe', ['scope' => 'terkini']);

        // SLiMS menyimpan 1 = laki-laki, 0 = perempuan
        $gender = ['Perempuan' => 0, 'Laki-laki' => 0];
        foreach ($this->rows('SELECT gender k, COUNT(*) n FROM member GROUP BY gender') as $row) {
            $label = (string)$row['k'] === '1' ? 'Laki-laki' : ((string)$row['k'] === '0' ? 'Perempuan' : 'Tidak diisi');
            $gender[$label] = ($gender[$label] ?? 0) + (int)$row['n'];
        }
        $this->bars('anggota_gender', 'Komposisi jenis kelamin', 'parts', $gender, 'Anggota',
            $total ? "Perempuan {$this->pct($gender['Perempuan'], $total)}, laki-laki {$this->pct($gender['Laki-laki'], $total)}." : '', 'Jenis kelamin', ['scope' => 'terkini']);

        $buckets = $this->buckets();
        $values = $this->series("SELECT {$this->bucketSql('register_date')} k, COUNT(*) n FROM member WHERE register_date >= ? AND register_date < ? GROUP BY k", [$start, $end], $buckets);
        $labels = array_values($buckets);
        $this->bars('anggota_daftar', 'Pendaftaran anggota baru', 'bar', array_sum($values) ? array_combine($labels, $values) : [], 'Anggota baru',
            $this->peakText($labels, $values, 'pendaftar'), 'Periode', ['wide' => true]);

        if ($this->may('circulation')) $this->chartActiveByClass();
        if ($this->may('circulation') && $this->may('reporting')) $this->chartVisitVsLoan();
    }

    private function chartActiveByClass(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows("SELECT ".KelasYspp::SEKARANG." k, COUNT(*) total,
                SUM(CASE WHEN EXISTS (SELECT 1 FROM loan l WHERE l.member_id = m.member_id AND l.loan_date >= ? AND l.loan_date < ?) THEN 1 ELSE 0 END) borrowed
            FROM member m ".KelasYspp::ANGGOTA." GROUP BY k ORDER BY k", [$start, $end]);
        $labels = $yes = $no = $rows = [];
        $sumTotal = $sumYes = 0;
        $weakest = null;
        foreach ($data as $row) {
            $labels[] = (string)$row['k'];
            $yes[] = (int)$row['borrowed'];
            $no[] = (int)$row['total'] - (int)$row['borrowed'];
            $rate = $row['borrowed'] / $row['total'] * 100;
            $rows[] = [(string)$row['k'], end($yes), end($no), round($rate, 1)];
            $sumTotal += (int)$row['total'];
            $sumYes += (int)$row['borrowed'];
            if ($row['total'] >= 5 && ($weakest === null || $rate < $weakest[1])) $weakest = [(string)$row['k'], $rate];
        }
        $insight = $sumTotal ? "{$this->pct($sumYes, $sumTotal)} anggota meminjam minimal sekali dalam periode ini." : 'Belum ada anggota.';
        if ($weakest) $insight .= " Partisipasi terendah: {$weakest[0]} ({$this->nf($weakest[1])}%).";
        $this->chart('anggota_aktif', 'Partisipasi meminjam per kelas atau tipe saat ini', 'stacked', $insight,
            ['labels' => $labels, 'series' => [['name' => 'Pernah meminjam', 'values' => $yes], ['name' => 'Belum meminjam', 'values' => $no, 'muted' => true]]],
            ['Kelas atau tipe', 'Pernah meminjam', 'Belum meminjam', 'Partisipasi (%)'], $rows, ['wide' => true]);
    }

    private function chartVisitVsLoan(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows('SELECT m.member_id, m.member_name, COALESCE(v.n, 0) visits, COALESCE(l.n, 0) loans FROM member m
            LEFT JOIN (SELECT member_id, COUNT(*) n FROM visitor_count WHERE checkin_date >= ? AND checkin_date < ? GROUP BY member_id) v ON v.member_id = m.member_id
            LEFT JOIN (SELECT member_id, COUNT(*) n FROM loan WHERE loan_date >= ? AND loan_date < ? GROUP BY member_id) l ON l.member_id = m.member_id
            WHERE v.n IS NOT NULL OR l.n IS NOT NULL ORDER BY visits DESC, loans DESC LIMIT 3000', [$start, $end, $start, $end]);
        $points = $rows = [];
        $visitOnly = 0;
        foreach ($data as $i => $row) {
            $name = $this->person($row['member_name'], $i + 1);
            $points[] = [(int)$row['visits'], (int)$row['loans'], $name];
            $rows[] = [$name, (int)$row['visits'], (int)$row['loans']];
            if ($row['visits'] > 0 && !$row['loans']) $visitOnly++;
        }
        $this->chart('anggota_sebar', 'Kunjungan vs peminjaman tiap anggota', 'scatter',
            "{$this->nf($visitOnly)} anggota berkunjung tetapi tidak meminjam apa pun: sasaran promosi bacaan.",
            ['points' => $points, 'xName' => 'Kunjungan', 'yName' => 'Pinjaman'],
            ['Anggota', 'Kunjungan', 'Pinjaman'], $rows, ['wide' => true]);
    }

    protected function sectionPengunjung(): void
    {
        [$start, $end] = $this->range();
        [$visits, $delta] = $this->compare('visitor_count', 'checkin_date');
        $where = 'checkin_date >= ? AND checkin_date < ?';
        $days = $this->count("SELECT COUNT(DISTINCT DATE(checkin_date)) FROM visitor_count WHERE $where", [$start, $end]);
        $unique = $this->count("SELECT COUNT(DISTINCT member_id) FROM visitor_count WHERE $where AND member_id <> ''", [$start, $end]);
        $guests = $this->count("SELECT COUNT(*) FROM visitor_count WHERE $where AND (member_id IS NULL OR member_id = '')", [$start, $end]);
        $this->kpi('Kunjungan', $this->nf($visits), 'dalam periode', $delta);
        $this->kpi('Rata-rata per hari buka', $days ? $this->nf($visits / $days, 1) : '-', $this->nf($days) . ' hari tercatat');
        $this->kpi('Anggota yang datang', $this->nf($unique), 'orang berbeda');
        $this->kpi('Kunjungan non-anggota', $this->nf($guests), $this->pct($guests, $visits) . ' dari kunjungan');

        $buckets = $this->buckets();
        $sql = "SELECT {$this->bucketSql('checkin_date')} k, COUNT(*) n FROM visitor_count WHERE $where";
        $member = $this->series("$sql AND member_id <> '' GROUP BY k", [$start, $end], $buckets);
        $guest = $this->series("$sql AND (member_id IS NULL OR member_id = '') GROUP BY k", [$start, $end], $buckets);
        $labels = array_values($buckets);
        $sum = [];
        foreach ($member as $i => $n) $sum[] = $n + $guest[$i];
        $this->chart('kunjung_tren', 'Tren kunjungan', 'stacked', $this->peakText($labels, $sum, 'kunjungan'),
            ['labels' => $labels, 'series' => [['name' => 'Anggota', 'values' => $member], ['name' => 'Non-anggota', 'values' => $guest]], 'vertical' => true],
            ['Periode', 'Anggota', 'Non-anggota', 'Total'], array_sum($sum) ? array_map(null, $labels, $member, $guest, $sum) : [], ['wide' => true]);

        $this->heatmap('kunjung_jam', 'Jam sibuk kunjungan', $this->rows("SELECT WEEKDAY(checkin_date) d, HOUR(checkin_date) h, COUNT(*) n FROM visitor_count WHERE $where GROUP BY d, h", [$start, $end]), 'kunjungan');
        $this->chartCalendar();

        $rooms = [];
        if ($this->hasTable('mst_visitor_room')) {
            foreach ($this->rows('SELECT unique_code, name FROM mst_visitor_room') as $room) $rooms[$room['unique_code']] = $room['name'];
        }
        $map = [];
        foreach ($this->rows("SELECT room_code k, COUNT(*) n FROM visitor_count WHERE $where GROUP BY room_code ORDER BY n DESC", [$start, $end]) as $row) {
            $label = $rooms[$row['k']] ?? ((string)$row['k'] === '' ? 'Tanpa ruang' : (string)$row['k']);
            $map[$label] = ($map[$label] ?? 0) + (int)$row['n'];
        }
        $this->bars('kunjung_ruang', 'Kunjungan per ruang', 'hbar', $map, 'Kunjungan', $this->topText(array_keys($map), array_values($map), 'kunjungan'), 'Ruang');

        $map = $this->labelMap($this->rows("SELECT CASE WHEN v.member_id IS NULL OR v.member_id='' THEN
            CONCAT('Tamu · ', COALESCE(NULLIF(TRIM(v.institution),''), 'Tanpa instansi')) ELSE
            COALESCE((SELECT g.action FROM system_log g WHERE g.log_location='yspp_naik'
                AND g.sub_module=v.member_id AND (g.log_date>v.checkin_date OR
                    (g.log_date=v.checkin_date AND v.visitor_id<=CAST(SUBSTRING_INDEX(g.log_msg,'#',-1) AS UNSIGNED)))
                    ORDER BY g.log_date,g.log_id LIMIT 1),
                ".KelasYspp::SEKARANG.") END k,
            COUNT(*) n FROM visitor_count v LEFT JOIN member m ON m.member_id=v.member_id ".KelasYspp::ANGGOTA."
            WHERE $where GROUP BY k ORDER BY n DESC,k LIMIT 15", [$start, $end]));
        $this->bars('kunjung_kelas', 'Kunjungan per kelas atau tipe anggota', 'hbar', $map, 'Kunjungan', $this->topText(array_keys($map), array_values($map), 'kunjungan', $visits).' Kelas mengikuti riwayat kenaikan yang tercatat, atau tipe saat ini bila riwayat tidak tersedia.', 'Kelas atau tipe');
    }

    private function chartCalendar(): void
    {
        $from = max($this->from, $this->to->modify('-364 days'));
        $data = $this->rows('SELECT DATE(checkin_date) d, COUNT(*) n FROM visitor_count WHERE checkin_date >= ? AND checkin_date < ? GROUP BY d ORDER BY d', [$from->format('Y-m-d'), $this->range()[1]]);
        $values = $rows = [];
        foreach ($data as $row) {
            $values[] = [$row['d'], (int)$row['n']];
            $rows[] = [$row['d'], (int)$row['n']];
        }
        $insight = 'Belum ada kunjungan pada periode ini.';
        if ($values) {
            $max = $values[0];
            foreach ($values as $v) if ($v[1] > $max[1]) $max = $v;
            $insight = "Hari teramai {$this->dateLabel(new \DateTimeImmutable($max[0]))} ({$this->nf($max[1])} kunjungan). Kotak kosong berarti tidak ada catatan.";
        }
        $this->chart('kunjung_kalender', 'Kalender kunjungan harian', 'calendar', $insight,
            ['values' => $values, 'range' => [$from->format('Y-m-d'), $this->to->format('Y-m-d')]],
            ['Tanggal', 'Kunjungan'], $rows, ['wide' => true]);
    }
}
