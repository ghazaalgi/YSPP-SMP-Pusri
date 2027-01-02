<?php
require_once dirname(__DIR__).'/Kelas.php';
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

/** Sirkulasi: peminjaman, pengembalian, keterlambatan, reservasi */
trait VisSirkulasi
{
    private function openLoans(string $extra = ''): int
    {
        return $this->count("SELECT COUNT(*) FROM loan WHERE is_lent = 1 AND is_return = 0 $extra");
    }

    protected function sectionSirkulasi(): void
    {
        [$start, $end] = $this->range();
        $today = $this->today->format('Y-m-d');
        [$loans, $delta] = $this->compare('loan', 'loan_date');
        $renewed = $this->count('SELECT COUNT(*) FROM loan WHERE loan_date >= ? AND loan_date < ? AND renewed > 0', [$start, $end]);
        $returned = $this->count('SELECT COUNT(*) FROM loan WHERE is_return = 1 AND return_date >= ? AND return_date < ?', [$start, $end]);
        $onTime = $this->count('SELECT COUNT(*) FROM loan WHERE is_return = 1 AND return_date >= ? AND return_date < ? AND return_date <= due_date', [$start, $end]);
        $open = $this->openLoans();
        $late = $this->openLoans("AND due_date < '$today'");
        $this->kpi('Peminjaman', $this->nf($loans), 'dalam periode', $delta);
        $this->kpi('Sedang dipinjam', $this->nf($open), 'posisi saat ini');
        $this->kpi('Terlambat', $this->nf($late), $this->pct($late, $open) . ' dari yang sedang dipinjam');
        $this->kpi('Kembali tepat waktu', $returned ? $this->pct($onTime, $returned) : '-', $this->nf($returned) . ' pengembalian');
        $this->kpi('Diperpanjang', $loans ? $this->pct($renewed, $loans) : '-', $this->nf($renewed) . ' pinjaman');

        $this->chartLoanTrend();
        $this->chartOpenStatus();
        $this->chartOnTime();
        $this->chartLoanHeatmap();
        $this->chartTopBooks();
        $this->chartShare();
        $this->chartNeverBorrowed();
        $this->chartDuration();
        $this->chartPerType();

        $kelas = KelasYspp::PINJAMAN;
        $riwayat = KelasYspp::RIWAYAT;
        $map = $this->labelMap($this->rows("SELECT $kelas k, COUNT(*) n FROM loan l $riwayat
            WHERE l.loan_date >= ? AND l.loan_date < ? GROUP BY k ORDER BY n DESC,k LIMIT 15", [$start, $end]));
        $this->bars('sirk_kelas', 'Peminjaman per kelas atau tipe anggota', 'hbar', $map, 'Pinjaman', $this->topText(array_keys($map), array_values($map), 'pinjaman', $loans), 'Kelas atau tipe');

        $top = $this->rows("SELECT l.member_id, MIN(m.member_name) member_name, MIN(".KelasYspp::SEKARANG.") inst, COUNT(*) n
            FROM loan l $riwayat WHERE l.loan_date >= ? AND l.loan_date < ? GROUP BY l.member_id ORDER BY n DESC,l.member_id LIMIT 10", [$start, $end]);
        $labels = $values = $rows = [];
        foreach ($top as $i => $row) {
            $labels[] = $this->person($row['member_name'], $i + 1);
            $values[] = (int)$row['n'];
            $rows[] = [end($labels), (string)$row['inst'], end($values)];
        }
        $this->chart('sirk_anggota', '10 peminjam paling aktif', 'hbar',
            $rows ? "{$rows[0][0]} meminjam {$this->nf($rows[0][2])} kali. Cocok untuk penghargaan pembaca." : 'Belum ada peminjaman pada periode ini.',
            ['labels' => $labels, 'series' => [['name' => 'Pinjaman', 'values' => $values]]],
            ['Anggota', 'Kelas', 'Pinjaman'], $rows);

        $map = $this->labelMap($this->rows('SELECT b.title k, COUNT(*) n FROM reserve r JOIN biblio b ON b.biblio_id = r.biblio_id GROUP BY r.biblio_id, b.title ORDER BY n DESC, b.title LIMIT 10'));
        $this->bars('sirk_reservasi', 'Antrean reservasi per judul', 'hbar', $map, 'Antrean',
            'Ada ' . $this->nf($this->count('SELECT COUNT(*) FROM reserve')) . ' reservasi yang masih menunggu.', 'Judul', ['scope' => 'terkini']);
    }

    protected function chartLoanTrend(): void
    {
        $buckets = $this->buckets();
        [$start, $end] = $this->range();
        $loans = $this->series("SELECT {$this->bucketSql('loan_date')} k, COUNT(*) n FROM loan WHERE loan_date >= ? AND loan_date < ? GROUP BY k", [$start, $end], $buckets);
        $returns = $this->series("SELECT {$this->bucketSql('return_date')} k, COUNT(*) n FROM loan WHERE is_return = 1 AND return_date >= ? AND return_date < ? GROUP BY k", [$start, $end], $buckets);
        $labels = array_values($buckets);
        $any = array_sum($loans) + array_sum($returns) > 0;
        $this->chart('sirk_tren', 'Tren peminjaman dan pengembalian', 'line', $this->peakText($labels, $loans, 'peminjaman'),
            ['labels' => $labels, 'series' => [['name' => 'Peminjaman', 'values' => $loans], ['name' => 'Pengembalian', 'values' => $returns]]],
            ['Periode', 'Peminjaman', 'Pengembalian'], $any ? array_map(null, $labels, $loans, $returns) : [], ['wide' => true]);
    }

    private function chartOpenStatus(): void
    {
        $today = $this->today->format('Y-m-d');
        $bucket = ['Belum jatuh tempo (>3 hari)' => 0, 'Jatuh tempo ≤3 hari' => 0, 'Terlambat 1–7 hari' => 0, 'Terlambat 8–30 hari' => 0, 'Terlambat >30 hari' => 0];
        $keys = array_keys($bucket);
        foreach ($this->rows('SELECT DATEDIFF(?, due_date) k, COUNT(*) n FROM loan WHERE is_lent = 1 AND is_return = 0 GROUP BY k', [$today]) as $row) {
            $late = (int)$row['k'];
            $bucket[$keys[$late < -3 ? 0 : ($late <= 0 ? 1 : ($late <= 7 ? 2 : ($late <= 30 ? 3 : 4)))]] += (int)$row['n'];
        }
        $late = $bucket[$keys[2]] + $bucket[$keys[3]] + $bucket[$keys[4]];
        $this->bars('sirk_status', 'Kondisi pinjaman yang belum kembali', 'hbar', $bucket, 'Pinjaman',
            "{$this->nf($late)} pinjaman sudah lewat jatuh tempo, {$this->nf($bucket[$keys[1]])} akan jatuh tempo dalam 3 hari.", 'Kondisi',
            ['scope' => 'terkini', 'statusColors' => ['good', 'warning', 'serious', 'critical', 'critical']]);
    }

    private function chartOnTime(): void
    {
        $buckets = $this->buckets();
        [$start, $end] = $this->range();
        $sql = "SELECT {$this->bucketSql('return_date')} k, COUNT(*) n FROM loan WHERE is_return = 1 AND return_date >= ? AND return_date < ?";
        $all = $this->series("$sql GROUP BY k", [$start, $end], $buckets);
        $ok = $this->series("$sql AND return_date <= due_date GROUP BY k", [$start, $end], $buckets);
        $labels = array_values($buckets);
        $percent = $rows = [];
        foreach ($all as $i => $n) {
            $percent[] = $n ? round($ok[$i] / $n * 100, 1) : null;
            $rows[] = [$labels[$i], $n, $ok[$i], $n ? end($percent) : '-'];
        }
        $total = array_sum($all);
        $this->chart('sirk_tepat', 'Pengembalian tepat waktu (%)', 'line',
            $total ? "Rata-rata periode ini {$this->pct(array_sum($ok), $total, 1)} dikembalikan tepat waktu." : 'Belum ada pengembalian pada periode ini.',
            ['labels' => $labels, 'series' => [['name' => 'Tepat waktu (%)', 'values' => $percent]], 'max' => 100, 'unit' => '%'],
            ['Periode', 'Pengembalian', 'Tepat waktu', 'Persen'], $total ? $rows : []);
    }

    private function chartLoanHeatmap(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows('SELECT WEEKDAY(input_date) d, HOUR(input_date) h, COUNT(*) n FROM loan WHERE loan_date >= ? AND loan_date < ? AND input_date IS NOT NULL GROUP BY d, h', [$start, $end]);
        $this->heatmap('sirk_jam', 'Jam sibuk peminjaman', $data, 'pinjaman');
    }

    /** Peta panas hari x jam. $data: baris d (0=Senin), h, n */
    protected function heatmap(string $id, string $title, array $data, string $unit): void
    {
        $values = $rows = [];
        $insight = 'Belum ada data pada periode ini.';
        $hours = [];
        $days = self::DAYS;
        if ($data) {
            $h = array_map('intval', array_column($data, 'h'));
            $hours = range(min($h), max($h));
            $lastDay = max(4, max(array_map('intval', array_column($data, 'd'))));
            $days = array_slice(self::DAYS, 0, $lastDay + 1);
            usort($data, static fn($a, $b) => [$a['d'], $a['h']] <=> [$b['d'], $b['h']]);
            $best = null;
            foreach ($data as $row) {
                $values[] = [(int)$row['h'] - $hours[0], (int)$row['d'], (int)$row['n']];
                $rows[] = [self::DAYS[(int)$row['d']], sprintf('%02d.00', $row['h']), (int)$row['n']];
                if (!$best || $row['n'] > $best['n']) $best = $row;
            }
            $insight = sprintf('Paling ramai hari %s pukul %02d.00 (%s %s).', self::DAYS[(int)$best['d']], $best['h'], $this->nf($best['n']), $unit);
        }
        $this->chart($id, $title, 'heatmap', $insight,
            ['x' => array_map(static fn($h) => sprintf('%02d', $h), $hours), 'y' => $days, 'values' => $values, 'unit' => $unit],
            ['Hari', 'Jam', 'Jumlah'], $rows, ['wide' => true]);
    }

    private function chartTopBooks(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows('SELECT b.title, COUNT(*) n FROM loan l JOIN item i ON i.item_code = l.item_code JOIN biblio b ON b.biblio_id = i.biblio_id WHERE l.loan_date >= ? AND l.loan_date < ? GROUP BY b.biblio_id, b.title ORDER BY n DESC, b.title LIMIT 10', [$start, $end]);
        $labels = $values = $rows = [];
        foreach ($data as $row) {
            $labels[] = html_entity_decode((string)$row['title'], ENT_QUOTES, 'UTF-8');
            $values[] = (int)$row['n'];
            $rows[] = [end($labels), end($values)];
        }
        $this->chart('sirk_buku', '10 buku paling sering dipinjam', 'hbar',
            $rows ? "Terfavorit: \"{$labels[0]}\" ({$this->nf($values[0])} kali)." : 'Belum ada peminjaman pada periode ini.',
            ['labels' => $labels, 'series' => [['name' => 'Pinjaman', 'values' => $values]]], ['Judul', 'Pinjaman'], $rows);
    }

    private function chartShare(): void
    {
        [$start, $end] = $this->range();
        $stock = $used = array_fill(0, 10, 0);
        foreach ($this->rows('SELECT b.classification k, COUNT(*) n FROM item i JOIN biblio b ON b.biblio_id = i.biblio_id GROUP BY b.classification') as $row) {
            if (($c = $this->ddc($row['k'])) !== null) $stock[$c] += (int)$row['n'];
        }
        foreach ($this->rows('SELECT b.classification k, COUNT(*) n FROM loan l JOIN item i ON i.item_code = l.item_code JOIN biblio b ON b.biblio_id = i.biblio_id WHERE l.loan_date >= ? AND l.loan_date < ? GROUP BY b.classification', [$start, $end]) as $row) {
            if (($c = $this->ddc($row['k'])) !== null) $used[$c] += (int)$row['n'];
        }
        $totalStock = array_sum($stock);
        $totalUsed = array_sum($used);
        $labels = array_values(self::DDC);
        $a = $b = $rows = [];
        $gap = [];
        foreach ($labels as $i => $label) {
            $a[] = $totalStock ? round($stock[$i] / $totalStock * 100, 1) : 0;
            $b[] = $totalUsed ? round($used[$i] / $totalUsed * 100, 1) : 0;
            $gap[$i] = $b[$i] - $a[$i];
            $rows[] = [$label, $a[$i], $b[$i]];
        }
        $insight = 'Belum ada peminjaman pada periode ini.';
        if ($totalUsed) {
            $i = array_search(max($gap), $gap);
            $insight = "Permintaan melebihi porsi koleksi di {$labels[$i]}: {$this->nf($b[$i], 1)}% pinjaman dari {$this->nf($a[$i], 1)}% eksemplar. Pertimbangkan menambah kelas ini.";
        }
        $this->chart('sirk_porsi', 'Porsi koleksi vs porsi peminjaman per kelas DDC', 'hbar', $insight,
            ['labels' => $labels, 'series' => [['name' => 'Porsi eksemplar (%)', 'values' => $a], ['name' => 'Porsi pinjaman (%)', 'values' => $b]], 'unit' => '%'],
            ['Kelas DDC', 'Porsi eksemplar (%)', 'Porsi pinjaman (%)'], $totalUsed ? $rows : [], ['wide' => true]);
    }

    private function chartNeverBorrowed(): void
    {
        $total = $never = array_fill(0, 11, 0);
        foreach ($this->rows('SELECT b.classification k, COUNT(*) t, SUM(CASE WHEN EXISTS (SELECT 1 FROM item i JOIN loan l ON l.item_code = i.item_code WHERE i.biblio_id = b.biblio_id) THEN 0 ELSE 1 END) z FROM biblio b GROUP BY b.classification') as $row) {
            $c = $this->ddc($row['k']) ?? 10;
            $total[$c] += (int)$row['t'];
            $never[$c] += (int)$row['z'];
        }
        $labels = array_values(self::DDC);
        $labels[] = 'Tanpa klasifikasi';
        $rows = [];
        foreach ($labels as $i => $label) $rows[] = [$label, $never[$i], $total[$i]];
        $sum = array_sum($never);
        $this->chart('sirk_menganggur', 'Judul yang belum pernah dipinjam per kelas', 'hbar',
            array_sum($total) ? "{$this->nf($sum)} judul ({$this->pct($sum, array_sum($total))}) belum pernah dipinjam. Bisa dipromosikan lewat pojok baca atau pajangan." : 'Belum ada judul.',
            ['labels' => $labels, 'series' => [['name' => 'Belum pernah dipinjam', 'values' => $never]]],
            ['Kelas DDC', 'Belum pernah dipinjam', 'Total judul'], $sum ? $rows : [], ['scope' => 'terkini']);
    }

    private function chartDuration(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows("SELECT ".KelasYspp::PINJAMAN." k, DATEDIFF(l.return_date, l.loan_date) d
            FROM loan l ".KelasYspp::RIWAYAT." WHERE l.is_return=1 AND l.return_date IS NOT NULL AND l.loan_date>=? AND l.loan_date<?", [$start,$end]);
        $histogram = ['0 hari' => 0, '1–3 hari' => 0, '4–7 hari' => 0, '8–14 hari' => 0, '15–21 hari' => 0, '22–30 hari' => 0, '>30 hari' => 0];
        $keys = array_keys($histogram);
        $groups = [];
        foreach ($data as $row) {
            $d = max(0, (int)$row['d']);
            $histogram[$keys[$d === 0 ? 0 : ($d <= 3 ? 1 : ($d <= 7 ? 2 : ($d <= 14 ? 3 : ($d <= 21 ? 4 : ($d <= 30 ? 5 : 6)))))]]++;
            $groups[$row['k']][] = $d;
        }
        $all = $groups ? array_merge(...array_values($groups)) : [];
        sort($all);
        $this->bars('sirk_durasi', 'Lama buku dipinjam', 'bar', $histogram, 'Pinjaman',
            $all ? 'Median lama pinjam ' . $this->nf($this->quantile($all, .5), 0) . ' hari.' : '', 'Lama pinjam');

        $labels = $boxes = $outliers = $rows = [];
        foreach ($groups as $type => $values) {
            sort($values);
            $q1 = $this->quantile($values, .25);
            $median = $this->quantile($values, .5);
            $q3 = $this->quantile($values, .75);
            $low = $q1 - 1.5 * ($q3 - $q1);
            $high = $q3 + 1.5 * ($q3 - $q1);
            $inside = array_values(array_filter($values, static fn($v) => $v >= $low && $v <= $high));
            $i = count($labels);
            $labels[] = (string)$type;
            $boxes[] = [$inside[0], $q1, $median, $q3, end($inside)];
            foreach (array_unique(array_diff($values, $inside)) as $v) $outliers[] = [$i, $v];
            $rows[] = [(string)$type, count($values), $inside[0], $q1, $median, $q3, end($inside), end($values)];
        }
        $this->chart('sirk_kotak', 'Sebaran lama pinjam per tipe anggota (boxplot)', 'boxplot',
            $rows ? 'Kotak memuat separuh pinjaman di tengah, garis di dalamnya median. Titik di luar adalah pinjaman yang tidak biasa lamanya.' : 'Belum ada pengembalian pada periode ini.',
            ['labels' => $labels, 'boxes' => $boxes, 'outliers' => $outliers, 'yName' => 'Hari'],
            ['Tipe anggota', 'Jumlah', 'Batas bawah', 'Q1', 'Median', 'Q3', 'Batas atas', 'Terlama'], $rows);
    }

    protected function quantile(array $sorted, float $p): float
    {
        $pos = (count($sorted) - 1) * $p;
        $base = (int)floor($pos);
        $next = $sorted[$base + 1] ?? $sorted[$base];
        return $sorted[$base] + ($pos - $base) * ($next - $sorted[$base]);
    }

    private function chartPerType(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows('SELECT t.member_type_name k, COUNT(DISTINCT m.member_id) members, COUNT(l.loan_id) loans FROM mst_member_type t JOIN member m ON m.member_type_id = t.member_type_id LEFT JOIN loan l ON l.member_id = m.member_id AND l.loan_date >= ? AND l.loan_date < ? GROUP BY t.member_type_id, t.member_type_name ORDER BY t.member_type_name', [$start, $end]);
        $labels = $values = $rows = [];
        foreach ($data as $row) {
            $labels[] = (string)$row['k'];
            $values[] = round($row['loans'] / $row['members'], 1);
            $rows[] = [end($labels), (int)$row['members'], (int)$row['loans'], end($values)];
        }
        $insight = 'Belum ada data.';
        if ($values && max($values) > 0) {
            $i = array_search(max($values), $values);
            $insight = "{$labels[$i]} paling rajin: rata-rata {$this->nf($values[$i], 1)} pinjaman per anggota.";
        }
        $this->chart('sirk_tipe', 'Rata-rata pinjaman per anggota menurut tipe saat ini', 'hbar', $insight,
            ['labels' => $labels, 'series' => [['name' => 'Pinjaman per anggota', 'values' => $values]]],
            ['Tipe anggota', 'Anggota', 'Pinjaman', 'Rata-rata'], $rows);
    }
}
