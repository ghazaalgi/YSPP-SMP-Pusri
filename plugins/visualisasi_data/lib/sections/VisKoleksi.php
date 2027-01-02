<?php
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

/** Koleksi: judul, eksemplar, metadata, pengadaan */
trait VisKoleksi
{
    protected function sectionKoleksi(): void
    {
        $titles = $this->count('SELECT COUNT(*) FROM biblio');
        $items = $this->count('SELECT COUNT(*) FROM item');
        [$newItems, $delta] = $this->compare('item', 'input_date');
        $this->kpi('Judul', $this->nf($titles), 'posisi saat ini');
        $this->kpi('Eksemplar', $this->nf($items), $titles ? $this->nf($items / $titles, 1) . ' eksemplar per judul' : '');
        $this->kpi('Eksemplar baru', $this->nf($newItems), 'dalam periode', $delta);
        $this->kpi('Judul tanpa eksemplar', $this->nf($this->count('SELECT COUNT(*) FROM biblio b WHERE NOT EXISTS (SELECT 1 FROM item i WHERE i.biblio_id = b.biblio_id)')), 'belum bisa dipinjam');

        $this->chartDdc();
        $this->chartStatusItem();
        $this->chartMetadata($titles);

        $map = $this->labelMap($this->rows('SELECT c.coll_type_name k, COUNT(*) n FROM item i LEFT JOIN mst_coll_type c ON c.coll_type_id = i.coll_type_id GROUP BY c.coll_type_name ORDER BY n DESC'));
        $this->bars('koleksi_tipe', 'Eksemplar per tipe koleksi', 'hbar', $map, 'Eksemplar', $this->topText(array_keys($map), array_values($map), 'eksemplar'), 'Tipe koleksi', ['scope' => 'terkini']);

        $map = $this->labelMap($this->rows('SELECT l.location_name k, COUNT(*) n FROM item i LEFT JOIN mst_location l ON l.location_id = i.location_id GROUP BY l.location_name ORDER BY n DESC'));
        $this->bars('koleksi_lokasi', 'Eksemplar per lokasi', 'hbar', $map, 'Eksemplar', $this->topText(array_keys($map), array_values($map), 'eksemplar'), 'Lokasi', ['scope' => 'terkini']);

        $map = $this->labelMap($this->rows('SELECT g.gmd_name k, COUNT(*) n FROM biblio b LEFT JOIN mst_gmd g ON g.gmd_id = b.gmd_id GROUP BY g.gmd_name ORDER BY n DESC'));
        $this->bars('koleksi_gmd', 'Judul per bentuk bahan (GMD)', 'hbar', $map, 'Judul', $this->topText(array_keys($map), array_values($map), 'judul'), 'GMD', ['scope' => 'terkini']);

        $map = $this->labelMap($this->rows('SELECT COALESCE(l.language_name, b.language_id) k, COUNT(*) n FROM biblio b LEFT JOIN mst_language l ON l.language_id = b.language_id GROUP BY COALESCE(l.language_name, b.language_id) ORDER BY n DESC'));
        $this->bars('koleksi_bahasa', 'Judul per bahasa', 'hbar', $map, 'Judul', $this->topText(array_keys($map), array_values($map), 'judul'), 'Bahasa', ['scope' => 'terkini']);

        $this->chartPublishYear();
        $this->chartGrowth();
        $this->chartSubjects();

        $map = $this->labelMap($this->rows('SELECT a.author_name k, COUNT(DISTINCT ba.biblio_id) n FROM biblio_author ba JOIN mst_author a ON a.author_id = ba.author_id JOIN biblio b ON b.biblio_id = ba.biblio_id GROUP BY a.author_id, a.author_name ORDER BY n DESC, a.author_name LIMIT 10'));
        $this->bars('koleksi_penulis', '10 penulis dengan judul terbanyak', 'hbar', $map, 'Judul', $map ? array_key_first($map) . ' menulis ' . $this->nf(reset($map)) . ' judul di koleksi.' : '', 'Penulis', ['scope' => 'terkini']);

        $map = $this->labelMap($this->rows('SELECT p.publisher_name k, COUNT(*) n FROM biblio b JOIN mst_publisher p ON p.publisher_id = b.publisher_id GROUP BY p.publisher_id, p.publisher_name ORDER BY n DESC, p.publisher_name LIMIT 10'));
        $this->bars('koleksi_penerbit', '10 penerbit teratas', 'hbar', $map, 'Judul', $map ? array_key_first($map) . ' adalah penerbit terbanyak (' . $this->nf(reset($map)) . ' judul).' : '', 'Penerbit', ['scope' => 'terkini']);

        if ($this->may('circulation')) {
            $this->chartAgeUsage();
            $this->chartDemand();
        }
        $this->chartProcurement();
    }

    private function chartDdc(): void
    {
        $titles = $copies = array_fill(0, 11, 0);
        foreach ($this->rows('SELECT b.classification k, COUNT(DISTINCT b.biblio_id) t, COUNT(i.item_id) c FROM biblio b LEFT JOIN item i ON i.biblio_id = b.biblio_id GROUP BY b.classification') as $row) {
            $class = $this->ddc($row['k']) ?? 10;
            $titles[$class] += (int)$row['t'];
            $copies[$class] += (int)$row['c'];
        }
        $labels = array_values(self::DDC);
        $labels[] = 'Tanpa klasifikasi';
        $rows = [];
        foreach ($labels as $i => $label) $rows[] = [$label, $titles[$i], $copies[$i]];
        $total = array_sum($titles);
        $insight = 'Belum ada judul.';
        if ($total) {
            $main = array_slice($titles, 0, 10);
            $max = array_search(max($main), $main);
            $min = array_search(min($main), $main);
            $insight = "Koleksi terbanyak di kelas {$labels[$max]} ({$this->pct($titles[$max], $total)} judul), paling sedikit di {$labels[$min]} ({$this->nf($titles[$min])} judul).";
            if ($titles[10]) $insight .= " {$this->nf($titles[10])} judul belum punya klasifikasi.";
        }
        $this->chart('koleksi_ddc', 'Judul dan eksemplar per kelas DDC', 'hbar', $insight,
            ['labels' => $labels, 'series' => [['name' => 'Judul', 'values' => $titles], ['name' => 'Eksemplar', 'values' => $copies]]],
            ['Kelas DDC', 'Judul', 'Eksemplar'], $total ? $rows : [], ['scope' => 'terkini', 'wide' => true]);
    }

    private function chartStatusItem(): void
    {
        $lent = 'EXISTS (SELECT 1 FROM loan l WHERE l.item_code = i.item_code AND l.is_lent = 1 AND l.is_return = 0)';
        $rows = $this->rows("SELECT CASE
                WHEN $lent THEN 'Dipinjam'
                WHEN i.item_status_id IS NULL OR i.item_status_id IN ('', '0') THEN 'Tersedia'
                ELSE COALESCE(s.item_status_name, i.item_status_id) END k, COUNT(*) n
            FROM item i LEFT JOIN mst_item_status s ON s.item_status_id = i.item_status_id GROUP BY k ORDER BY n DESC");
        $map = $this->labelMap($rows);
        $total = array_sum($map);
        $available = $map['Tersedia'] ?? 0;
        $this->bars('koleksi_status', 'Status eksemplar', 'hbar', $map, 'Eksemplar',
            "{$this->pct($available, $total)} eksemplar ({$this->nf($available)}) siap dipinjam.", 'Status', ['scope' => 'terkini']);
    }

    private function chartMetadata(int $titles): void
    {
        $checks = [
            'ISBN/ISSN'     => "COALESCE(isbn_issn, '') <> ''",
            'Klasifikasi'   => "COALESCE(classification, '') <> ''",
            'Nomor panggil' => "COALESCE(call_number, '') <> ''",
            'Tahun terbit'  => "COALESCE(publish_year, '') <> ''",
            'Penerbit'      => 'COALESCE(publisher_id, 0) > 0',
            'Penulis'       => 'EXISTS (SELECT 1 FROM biblio_author x WHERE x.biblio_id = biblio.biblio_id)',
            'Subjek'        => 'EXISTS (SELECT 1 FROM biblio_topic x WHERE x.biblio_id = biblio.biblio_id)',
            'Gambar sampul' => "COALESCE(image, '') <> ''",
        ];
        $percent = $rows = [];
        foreach ($checks as $label => $condition) {
            $filled = $this->count("SELECT COUNT(*) FROM biblio WHERE $condition");
            $percent[$label] = $titles ? round($filled / $titles * 100, 1) : 0;
            $rows[] = [$label, $percent[$label], $filled, $titles - $filled];
        }
        asort($percent);
        $lowest = array_key_first($percent);
        $this->chart('koleksi_metadata', 'Kelengkapan data katalog', 'hbar',
            $titles ? "Yang paling perlu dilengkapi: $lowest, baru terisi {$this->nf($percent[$lowest], 1)}% judul." : 'Belum ada judul.',
            ['labels' => array_keys($percent), 'series' => [['name' => 'Terisi (%)', 'values' => array_values($percent)]], 'max' => 100, 'unit' => '%'],
            ['Kolom katalog', 'Terisi (%)', 'Judul terisi', 'Judul kosong'], $titles ? $rows : [], ['scope' => 'terkini']);
    }

    private function chartPublishYear(): void
    {
        $years = [];
        $unknown = 0;
        foreach ($this->rows('SELECT publish_year k, COUNT(*) n FROM biblio GROUP BY publish_year') as $row) {
            if (preg_match('/(1[89]\d\d|20\d\d)/', (string)$row['k'], $m) && (int)$m[1] <= (int)$this->today->format('Y') + 1) {
                $years[(int)$m[1]] = ($years[(int)$m[1]] ?? 0) + (int)$row['n'];
            } else {
                $unknown += (int)$row['n'];
            }
        }
        $map = [];
        $insight = 'Belum ada tahun terbit yang terisi.';
        if ($years) {
            ksort($years);
            $first = array_key_first($years);
            $last = array_key_last($years);
            $step = $last - $first > 24 ? 5 : 1;
            for ($y = $first - $first % $step; $y <= $last; $y += $step) {
                $sum = 0;
                for ($j = 0; $j < $step; $j++) $sum += $years[$y + $j] ?? 0;
                $map[$step === 1 ? (string)$y : $y . '–' . ($y + 4)] = $sum;
            }
            $limit = (int)$this->today->format('Y') - 10;
            $old = array_sum(array_filter($years, static fn($y) => $y < $limit, ARRAY_FILTER_USE_KEY));
            $insight = "{$this->pct($old, array_sum($years))} judul bertahun terbit sebelum $limit (lebih dari 10 tahun).";
            if ($unknown) $insight .= " {$this->nf($unknown)} judul tanpa tahun terbit.";
        }
        $this->bars('koleksi_tahun', 'Sebaran tahun terbit', 'bar', $map, 'Judul', $insight, 'Tahun terbit', ['scope' => 'terkini', 'wide' => true]);
    }

    private function chartGrowth(): void
    {
        $buckets = $this->buckets();
        [$start, $end] = $this->range();
        $added = $this->series("SELECT {$this->bucketSql('input_date')} k, COUNT(*) n FROM item WHERE input_date >= ? AND input_date < ? GROUP BY k", [$start, $end], $buckets);
        $total = $this->count("SELECT COUNT(*) FROM item WHERE input_date < ? OR input_date IS NULL", [$start]);
        $labels = array_values($buckets);
        $cumulative = $rows = [];
        foreach ($added as $i => $n) {
            $cumulative[] = $total += $n;
            $rows[] = [$labels[$i], $n, $total];
        }
        $this->chart('koleksi_tumbuh', 'Pertumbuhan jumlah eksemplar', 'line',
            'Bertambah ' . $this->nf(array_sum($added)) . ' eksemplar dalam periode, total ' . $this->nf($total) . '.',
            ['labels' => $labels, 'series' => [['name' => 'Total eksemplar', 'values' => $cumulative]], 'area' => true],
            ['Periode', 'Eksemplar masuk', 'Total eksemplar'], $total ? $rows : []);
    }

    private function chartSubjects(): void
    {
        $map = $this->labelMap($this->rows('SELECT t.topic k, COUNT(DISTINCT bt.biblio_id) n FROM biblio_topic bt JOIN mst_topic t ON t.topic_id = bt.topic_id JOIN biblio b ON b.biblio_id = bt.biblio_id GROUP BY t.topic_id, t.topic ORDER BY n DESC, t.topic LIMIT 30'));
        $items = $rows = [];
        foreach ($map as $name => $value) {
            $items[] = ['name' => (string)$name, 'value' => $value];
            $rows[] = [(string)$name, $value];
        }
        $this->chart('koleksi_subjek', 'Peta subjek koleksi', 'treemap',
            $map ? 'Subjek terbesar: ' . implode(', ', array_slice(array_keys($map), 0, 3)) . '.' : 'Belum ada subjek.',
            ['items' => $items], ['Subjek', 'Judul'], $rows, ['scope' => 'terkini', 'wide' => true]);
    }

    private function chartAgeUsage(): void
    {
        $data = $this->rows('SELECT b.biblio_id, b.title, b.publish_year, COUNT(l.loan_id) n
            FROM biblio b JOIN item i ON i.biblio_id = b.biblio_id LEFT JOIN loan l ON l.item_code = i.item_code
            GROUP BY b.biblio_id, b.title, b.publish_year ORDER BY n DESC LIMIT 3000');
        $points = $rows = [];
        $oldUnused = 0;
        $limit = (int)$this->today->format('Y') - 10;
        foreach ($data as $row) {
            if (!preg_match('/(1[89]\d\d|20\d\d)/', (string)$row['publish_year'], $m)) continue;
            $title = html_entity_decode((string)$row['title'], ENT_QUOTES, 'UTF-8');
            $points[] = [(int)$m[1], (int)$row['n'], $title];
            $rows[] = [$title, (int)$m[1], (int)$row['n']];
            if ((int)$m[1] < $limit && (int)$row['n'] === 0) $oldUnused++;
        }
        $this->chart('koleksi_usia', 'Tahun terbit vs seberapa sering dipinjam', 'scatter',
            "{$this->nf($oldUnused)} judul terbit sebelum $limit dan belum pernah dipinjam: kandidat ditinjau untuk penyiangan.",
            ['points' => $points, 'xName' => 'Tahun terbit', 'yName' => 'Kali dipinjam (sepanjang waktu)', 'xYear' => true],
            ['Judul', 'Tahun terbit', 'Kali dipinjam'], $rows, ['scope' => 'terkini', 'wide' => true]);
    }

    private function chartDemand(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows('SELECT b.biblio_id, b.title, COUNT(DISTINCT i.item_id) copies, COUNT(l.loan_id) loans
            FROM biblio b JOIN item i ON i.biblio_id = b.biblio_id LEFT JOIN loan l ON l.item_code = i.item_code AND l.loan_date >= ? AND l.loan_date < ?
            GROUP BY b.biblio_id, b.title ORDER BY COUNT(l.loan_id) / COUNT(DISTINCT i.item_id) DESC, COUNT(l.loan_id) DESC LIMIT 3000', [$start, $end]);
        $points = $rows = [];
        foreach ($data as $row) {
            $title = html_entity_decode((string)$row['title'], ENT_QUOTES, 'UTF-8');
            $points[] = [(int)$row['copies'], (int)$row['loans'], $title];
            $rows[] = [$title, (int)$row['copies'], (int)$row['loans'], round($row['loans'] / $row['copies'], 1)];
        }
        $insight = 'Belum ada peminjaman pada periode ini.';
        if ($rows && $rows[0][2] > 0) {
            $insight = "Permintaan per eksemplar tertinggi: \"{$rows[0][0]}\" ({$this->nf($rows[0][2])} pinjaman, {$this->nf($rows[0][1])} eksemplar). Titik di kiri atas layak ditambah eksemplarnya.";
        }
        $this->chart('koleksi_permintaan', 'Jumlah eksemplar vs jumlah pinjaman per judul', 'scatter', $insight,
            ['points' => $points, 'xName' => 'Jumlah eksemplar', 'yName' => 'Pinjaman dalam periode'],
            ['Judul', 'Eksemplar', 'Pinjaman', 'Pinjaman per eksemplar'], $rows, ['wide' => true]);
    }

    private function chartProcurement(): void
    {
        $names = ['1' => 'Beli', '2' => 'Hadiah/Hibah'];
        $map = [];
        foreach ($this->rows('SELECT source k, COUNT(*) n FROM item GROUP BY source') as $row) {
            $label = $names[(string)$row['k']] ?? 'Tidak dicatat';
            $map[$label] = ($map[$label] ?? 0) + (int)$row['n'];
        }
        arsort($map);
        $this->bars('koleksi_sumber', 'Sumber perolehan eksemplar', 'hbar', $map, 'Eksemplar', $this->topText(array_keys($map), array_values($map), 'eksemplar'), 'Sumber', ['scope' => 'terkini']);

        $buckets = $this->buckets();
        [$start, $end] = $this->range();
        $date = 'COALESCE(received_date, DATE(input_date))';
        $values = $this->series("SELECT {$this->bucketSql($date)} k, SUM(price) n FROM item WHERE source = 1 AND price > 0 AND $date >= ? AND $date < ? GROUP BY k", [$start, $end], $buckets);
        $sum = array_sum($values);
        $this->bars('koleksi_belanja', 'Nilai pembelian buku', 'bar', $sum ? array_combine(array_values($buckets), $values) : [], 'Rupiah',
            'Total pembelian tercatat dalam periode: ' . $this->rp($sum) . ' (dari kolom harga eksemplar).', 'Periode', ['unit' => 'rp']);
    }
}
