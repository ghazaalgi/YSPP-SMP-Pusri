<?php
require_once dirname(__DIR__).'/Kelas.php';
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

/** Ringkasan, denda, usulan & digital, stock opname, terbitan berkala, sistem */
trait VisLainnya
{
    protected function sectionRingkasan(): void
    {
        [$start, $end] = $this->range();
        $today = $this->today->format('Y-m-d');
        $series = [];
        $buckets = $this->buckets();

        if ($this->may('bibliography')) {
            $this->kpi('Judul', $this->nf($this->count('SELECT COUNT(*) FROM biblio')), $this->nf($this->count('SELECT COUNT(*) FROM item')) . ' eksemplar');
            $noClass = $this->count("SELECT COUNT(*) FROM biblio WHERE COALESCE(classification, '') = ''");
            if ($noClass) $this->notes[] = "{$this->nf($noClass)} judul belum diberi klasifikasi (tab Koleksi).";
        }
        if ($this->may('membership')) {
            $this->kpi('Anggota berlaku', $this->nf($this->count('SELECT COUNT(*) FROM member WHERE is_pending = 0 AND expire_date >= ?', [$today])), 'posisi saat ini');
            $soon = $this->count('SELECT COUNT(*) FROM member WHERE is_pending = 0 AND expire_date >= ? AND expire_date <= ?', [$today, $this->today->modify('+30 days')->format('Y-m-d')]);
            if ($soon) $this->notes[] = "{$this->nf($soon)} keanggotaan habis dalam 30 hari (tab Anggota).";
        }
        if ($this->may('circulation')) {
            [$loans, $delta] = $this->compare('loan', 'loan_date');
            $this->kpi('Peminjaman', $this->nf($loans), 'dalam periode', $delta);
            $late = $this->openLoans("AND due_date < '$today'");
            $this->kpi('Terlambat kembali', $this->nf($late), 'posisi saat ini');
            if ($late) $this->notes[] = "{$this->nf($late)} pinjaman lewat jatuh tempo (tab Sirkulasi).";
            $unpaid = $this->count('SELECT COALESCE(SUM(balance), 0) FROM (SELECT SUM(debet - credit) balance FROM fines GROUP BY member_id HAVING SUM(debet - credit) > 0) x');
            if ($unpaid) $this->notes[] = "Denda belum lunas {$this->rp($unpaid)} (tab Denda).";
            $series['Peminjaman'] = $this->series("SELECT {$this->bucketSql('loan_date')} k, COUNT(*) n FROM loan WHERE loan_date >= ? AND loan_date < ? GROUP BY k", [$start, $end], $buckets);
            $series['Pengembalian'] = $this->series("SELECT {$this->bucketSql('return_date')} k, COUNT(*) n FROM loan WHERE is_return = 1 AND return_date >= ? AND return_date < ? GROUP BY k", [$start, $end], $buckets);
        }
        [$visits, $delta] = $this->compare('visitor_count', 'checkin_date');
        $this->kpi('Kunjungan', $this->nf($visits), 'dalam periode', $delta);
        $series = ['Kunjungan' => $this->series("SELECT {$this->bucketSql('checkin_date')} k, COUNT(*) n FROM visitor_count WHERE checkin_date >= ? AND checkin_date < ? GROUP BY k", [$start, $end], $buckets)] + $series;

        if ($this->may('bibliography') && $this->hasTable('book_suggestion')) {
            $waiting = $this->count("SELECT COUNT(*) FROM book_suggestion WHERE status = 'diajukan'");
            if ($waiting) $this->notes[] = "{$this->nf($waiting)} usulan buku menunggu ditinjau (tab Usulan & Digital).";
        }

        $labels = array_values($buckets);
        $rows = [];
        $data = [];
        foreach ($labels as $i => $label) $rows[] = array_merge([$label], array_column(array_values($series), $i));
        foreach ($series as $name => $values) $data[] = ['name' => $name, 'values' => $values];
        $any = array_sum(array_map('array_sum', $series)) > 0;
        $this->chart('ringkas_tren', 'Aktivitas perpustakaan', 'line', $this->peakText($labels, $series['Kunjungan'], 'kunjungan'),
            ['labels' => $labels, 'series' => $data], array_merge(['Periode'], array_keys($series)), $any ? $rows : [], ['wide' => true]);

        $this->chartBaseline();
    }

    /** Memakai angka awal yang diisi manual di plugin Dashboard Perpustakaan, bila ada */
    private function chartBaseline(): void
    {
        if (!$this->may('circulation') || !$this->hasTable('lib_baseline')) return;
        $base = [];
        foreach ($this->rows('SELECT month, visits, loans FROM lib_baseline ORDER BY month') as $row) $base[$row['month']] = $row;
        if (!$base) return;

        $cursor = new \DateTimeImmutable(min(array_key_first($base), $this->from->format('Y-m')) . '-01');
        $labels = $visits = $loans = $rows = [];
        while ($cursor <= $this->to && count($labels) < 120) {
            $month = $cursor->format('Y-m');
            $next = $cursor->modify('+1 month');
            $range = [$cursor->format('Y-m-d'), $next->format('Y-m-d')];
            $manual = isset($base[$month]);
            $v = $manual ? (int)$base[$month]['visits'] : $this->count('SELECT COUNT(*) FROM visitor_count WHERE checkin_date >= ? AND checkin_date < ?', $range);
            $l = $manual ? (int)$base[$month]['loans'] : $this->count('SELECT COUNT(*) FROM loan WHERE loan_date >= ? AND loan_date < ?', $range);
            $labels[] = $this->monthLabel($month) . ($manual ? '*' : '');
            $visits[] = $v;
            $loans[] = $l;
            $rows[] = [$this->monthLabel($month), $v, $l, $manual ? 'Input manual' : 'Sistem'];
            $cursor = $next;
        }
        $this->chart('ringkas_awal', 'Sebelum dan sesudah sistem dipakai', 'line',
            'Bulan bertanda * memakai angka awal yang diisi manual di Dashboard Perpustakaan, sisanya dihitung sistem.',
            ['labels' => $labels, 'series' => [['name' => 'Kunjungan', 'values' => $visits], ['name' => 'Peminjaman', 'values' => $loans]]],
            ['Bulan', 'Kunjungan', 'Peminjaman', 'Sumber'], $rows, ['wide' => true]);
    }

    protected function sectionDenda(): void
    {
        [$start, $end] = $this->range();
        $sum = $this->rows('SELECT COALESCE(SUM(debet), 0) d, COALESCE(SUM(credit), 0) c FROM fines WHERE fines_date >= ? AND fines_date < ?', [$start, $end])[0];
        $debtors = $this->rows('SELECT f.member_id, MIN(m.member_name) member_name, MIN('.KelasYspp::SEKARANG.') inst, MIN(t.member_type_name) type, SUM(f.debet - f.credit) balance
            FROM fines f LEFT JOIN member m ON m.member_id = f.member_id LEFT JOIN mst_member_type t ON t.member_type_id = m.member_type_id
            GROUP BY f.member_id HAVING SUM(f.debet - f.credit) > 0 ORDER BY balance DESC, f.member_id');
        $outstanding = array_sum(array_column($debtors, 'balance'));
        $this->kpi('Denda dikenakan', $this->rp($sum['d']), 'dalam periode');
        $this->kpi('Denda dibayar', $this->rp($sum['c']), 'dalam periode');
        $this->kpi('Belum lunas', $this->rp($outstanding), 'seluruh waktu');
        $this->kpi('Anggota menunggak', $this->nf(count($debtors)), 'posisi saat ini');

        $barang = $this->labelMap($this->rows("SELECT
                CONCAT(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(description,'|',3),'|',-1)), ' · ',
                       TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(description,'|',2),'|',-1))) k, COUNT(*) n
            FROM fines WHERE fines_date>=? AND fines_date<? AND debet=0 AND credit=0
            AND description LIKE 'YSPP | %' GROUP BY k ORDER BY k", [$start,$end]));
        $menunggu = $this->count("SELECT COUNT(*) FROM fines WHERE debet=0 AND credit=0 AND description LIKE 'YSPP | Menunggu | %'");
        $this->kpi('Pengganti belum diterima', $this->nf($menunggu), 'catatan sejak awal');
        $this->bars('denda_barang', 'Barang dan buku pengganti', 'hbar', $barang, 'Catatan',
            'Status saat ini untuk kewajiban yang dicatat pada periode ini. Satu catatan dapat berisi beberapa barang. Nilainya tidak dijumlahkan ke rupiah.', 'Jenis dan status');
        $buckets = $this->buckets();
        $labels = array_values($buckets);
        $perBucket = fn(string $column) => $this->series("SELECT {$this->bucketSql('fines_date')} k, SUM($column) n FROM fines WHERE fines_date >= ? AND fines_date < ? GROUP BY k", [$start, $end], $buckets);
        $debet = $perBucket('debet');
        $credit = $perBucket('credit');
        $any = array_sum($debet) + array_sum($credit) > 0;
        $this->chart('denda_tren', 'Denda dikenakan dan dibayar', 'bar',
            $any ? 'Pembayaran dalam periode setara ' . $this->pct(array_sum($credit), array_sum($debet)) . ' dari denda yang dikenakan.' : 'Belum ada transaksi denda pada periode ini.',
            ['labels' => $labels, 'series' => [['name' => 'Dikenakan', 'values' => $debet], ['name' => 'Dibayar', 'values' => $credit]], 'unit' => 'rp'],
            ['Periode', 'Dikenakan (Rp)', 'Dibayar (Rp)'], $any ? array_map(null, $labels, $debet, $credit) : [], ['wide' => true]);

        $names = $values = $rows = [];
        foreach (array_slice($debtors, 0, 10) as $i => $row) {
            $names[] = $this->person($row['member_name'], $i + 1);
            $values[] = (int)$row['balance'];
            $rows[] = [end($names), (string)$row['inst'], end($values)];
        }
        $this->chart('denda_anggota', '10 tunggakan denda terbesar', 'hbar',
            $rows ? "Tunggakan terbesar {$this->rp($values[0])}." : 'Tidak ada tunggakan.',
            ['labels' => $names, 'series' => [['name' => 'Tunggakan', 'values' => $values]], 'unit' => 'rp'],
            ['Anggota', 'Kelas', 'Tunggakan (Rp)'], $rows, ['scope' => 'terkini']);

        $map = [];
        foreach ($debtors as $row) {
            $type = (string)($row['type'] ?? 'Lainnya');
            $map[$type] = ($map[$type] ?? 0) + (int)$row['balance'];
        }
        arsort($map);
        $this->bars('denda_tipe', 'Tunggakan per tipe anggota', 'hbar', $map, 'Rupiah',
            $map ? array_key_first($map) . ' menyumbang ' . $this->pct(reset($map), $outstanding) . ' tunggakan.' : '', 'Tipe anggota', ['unit' => 'rp', 'scope' => 'terkini']);
    }

    protected function sectionDigital(): void
    {
        [$start, $end] = $this->range();
        $buckets = $this->buckets();
        $labels = array_values($buckets);
        $trend = function (string $id, string $title, string $table, string $column, string $name) use ($buckets, $labels, $start, $end) {
            $values = $this->series("SELECT {$this->bucketSql($column)} k, COUNT(*) n FROM $table WHERE $column >= ? AND $column < ? GROUP BY k", [$start, $end], $buckets);
            $this->bars($id, $title, 'bar', array_sum($values) ? array_combine($labels, $values) : [], $name, $this->peakText($labels, $values, strtolower($name)), 'Periode');
        };

        if ($this->hasTable('book_suggestion')) {
            $total = $this->count('SELECT COUNT(*) FROM book_suggestion');
            $status = ['Diajukan' => 0, 'Disetujui' => 0, 'Tersedia' => 0, 'Ditolak' => 0];
            foreach ($this->rows('SELECT status k, COUNT(*) n FROM book_suggestion GROUP BY status') as $row) $status[ucfirst($row['k'])] = (int)$row['n'];
            $days = $this->value("SELECT AVG(DATEDIFF(updated_at, created_at)) FROM book_suggestion WHERE status <> 'diajukan'");
            $this->kpi('Usulan buku', $this->nf($total), 'sepanjang waktu');
            $this->kpi('Menunggu ditinjau', $this->nf($status['Diajukan']), $days === null || $days === false ? 'posisi saat ini' : 'rata-rata ditanggapi ' . $this->nf($days, 1) . ' hari');
            $this->bars('usul_status', 'Status usulan buku', 'hbar', $status, 'Usulan',
                $total ? "{$this->pct($status['Tersedia'], $total)} usulan sudah tersedia di katalog." : '', 'Status', ['scope' => 'terkini']);
            $trend('usul_tren', 'Usulan buku masuk', 'book_suggestion', 'created_at', 'Usulan');
        }

        $downloads = $this->count('SELECT COUNT(*) FROM files_read WHERE date_read >= ? AND date_read < ?', [$start, $end]);
        $this->kpi('Berkas digital', $this->nf($this->count('SELECT COUNT(*) FROM files')), $this->nf($downloads) . ' kali dibuka dalam periode');
        $trend('digital_tren', 'Akses berkas digital', 'files_read', 'date_read', 'Akses');
        $map = $this->labelMap($this->rows('SELECT f.file_title k, COUNT(*) n FROM files_read r JOIN files f ON f.file_id = r.file_id WHERE r.date_read >= ? AND r.date_read < ? GROUP BY r.file_id, f.file_title ORDER BY n DESC LIMIT 10', [$start, $end]));
        $this->bars('digital_top', '10 berkas digital paling sering dibuka', 'hbar', $map, 'Akses', $map ? '"' . array_key_first($map) . '" dibuka ' . $this->nf(reset($map)) . ' kali.' : '', 'Berkas');

        if ($this->hasTable('read_counter')) {
            $map = $this->labelMap($this->rows('SELECT title k, COUNT(*) n FROM read_counter WHERE created_at >= ? AND created_at < ? GROUP BY title ORDER BY n DESC LIMIT 10', [$start, $end]));
            $this->bars('baca_top', 'Buku paling sering dibaca di tempat', 'hbar', $map, 'Dibaca', $map ? '"' . array_key_first($map) . '" paling sering dibaca di tempat.' : '', 'Judul');
            $trend('baca_tren', 'Bacaan di tempat', 'read_counter', 'created_at', 'Dibaca');
        }
        $trend('komentar_tren', 'Komentar anggota di katalog', 'comment', 'input_date', 'Komentar');
    }

    protected function sectionOpname(): void
    {
        $events = $this->rows('SELECT * FROM stock_take ORDER BY start_date DESC LIMIT 12');
        $events = array_reverse($events);
        $labels = $found = $lost = $lent = $rows = [];
        foreach ($events as $event) {
            $labels[] = html_entity_decode((string)$event['stock_take_name'], ENT_QUOTES, 'UTF-8') . ($event['is_active'] ? ' (berjalan)' : '');
            $found[] = (int)$event['total_item_exists'];
            $lost[] = (int)$event['total_item_lost'];
            $lent[] = (int)$event['total_item_loan'];
            $rows[] = [end($labels), substr((string)$event['start_date'], 0, 10), end($found), end($lost), end($lent)];
        }
        $last = $events ? count($events) - 1 : null;
        $checked = $last === null ? 0 : $found[$last] + $lost[$last];
        $this->kpi('Kegiatan opname', $this->nf($this->count('SELECT COUNT(*) FROM stock_take')), 'sepanjang waktu');
        if ($last !== null) {
            $this->kpi('Ditemukan (terakhir)', $this->nf($found[$last]), $this->pct($found[$last], $checked) . ' dari yang harus ada di rak');
            $this->kpi('Belum ditemukan', $this->nf($lost[$last]), $events[$last]['is_active'] ? 'opname masih berjalan' : 'hasil akhir');
        }
        $this->chart('opname_hasil', 'Hasil stock opname', 'stacked',
            $rows ? "Pada {$labels[$last]}: {$this->nf($found[$last])} ditemukan, {$this->nf($lost[$last])} belum ditemukan, {$this->nf($lent[$last])} sedang dipinjam." : 'Belum pernah ada stock opname.',
            ['labels' => $labels, 'series' => [
                ['name' => 'Ditemukan', 'values' => $found, 'status' => 'good'],
                ['name' => 'Belum ditemukan', 'values' => $lost, 'status' => 'critical'],
                ['name' => 'Dipinjam', 'values' => $lent, 'muted' => true],
            ]],
            ['Kegiatan', 'Mulai', 'Ditemukan', 'Belum ditemukan', 'Dipinjam'], $rows, ['scope' => 'terkini', 'wide' => true]);

        // stock_take_item hanya berisi rincian opname yang terakhir
        $map = [];
        foreach ($this->rows("SELECT classification k, COUNT(*) n FROM stock_take_item WHERE status = 'm' GROUP BY classification") as $row) {
            $c = $this->ddc($row['k']);
            $label = $c === null ? 'Tanpa klasifikasi' : self::DDC[$c];
            $map[$label] = ($map[$label] ?? 0) + (int)$row['n'];
        }
        arsort($map);
        $this->bars('opname_kelas', 'Buku belum ditemukan per kelas (opname terakhir)', 'hbar', $map, 'Eksemplar',
            $this->topText(array_keys($map), array_values($map), 'eksemplar'), 'Kelas DDC', ['scope' => 'terkini']);
    }

    protected function sectionSerial(): void
    {
        [$start, $end] = $this->range();
        $data = $this->rows('SELECT k.date_expected, k.date_received, s.serial_id, COALESCE(b.title, s.period) title FROM kardex k JOIN serial s ON s.serial_id = k.serial_id LEFT JOIN biblio b ON b.biblio_id = s.biblio_id WHERE k.date_expected >= ? AND k.date_expected < ? ORDER BY k.date_expected', [$start, $end]);
        $buckets = $this->buckets();
        $keys = array_keys($buckets);
        $zero = array_fill(0, count($keys), 0);
        $state = ['Tepat waktu' => $zero, 'Terlambat datang' => $zero, 'Belum diterima' => $zero, 'Belum waktunya' => $zero];
        $format = ['day' => 'Y-m-d', 'month' => 'Y-m', 'year' => 'Y'][$this->granularity()];
        $per = [];
        $total = array_fill_keys(array_keys($state), 0);
        foreach ($data as $row) {
            $expected = new \DateTimeImmutable($row['date_expected']);
            $received = $row['date_received'] && $row['date_received'] > '1990-01-01' ? new \DateTimeImmutable($row['date_received']) : null;
            // toleransi 7 hari sebelum dianggap terlambat
            $status = $received ? ($received <= $expected->modify('+7 days') ? 'Tepat waktu' : 'Terlambat datang')
                : ($expected->modify('+7 days') < $this->today ? 'Belum diterima' : 'Belum waktunya');
            $i = array_search($expected->format($format), array_map('strval', $keys), true);
            if ($i !== false) $state[$status][$i]++;
            $total[$status]++;
            $title = html_entity_decode((string)$row['title'], ENT_QUOTES, 'UTF-8');
            $per[$row['serial_id']] ??= ['title' => $title] + array_fill_keys(array_keys($state), 0);
            $per[$row['serial_id']][$status]++;
        }
        $this->kpi('Langganan', $this->nf($this->count('SELECT COUNT(*) FROM serial')), 'tercatat');
        $this->kpi('Edisi dijadwalkan', $this->nf(count($data)), 'dalam periode');
        $this->kpi('Belum diterima', $this->nf($total['Belum diterima']), 'lewat jadwal >7 hari');

        $labels = array_values($buckets);
        $colors = ['Tepat waktu' => 'good', 'Terlambat datang' => 'warning', 'Belum diterima' => 'critical', 'Belum waktunya' => null];
        $series = [];
        foreach ($state as $name => $values) {
            $series[] = ['name' => $name, 'values' => $values] + ($colors[$name] ? ['status' => $colors[$name]] : ['muted' => true]);
        }
        $rows = [];
        foreach ($labels as $i => $label) $rows[] = array_merge([$label], array_column(array_values($state), $i));
        $due = count($data) - $total['Belum waktunya'];
        $this->chart('serial_kardex', 'Kedatangan terbitan berkala', 'stacked',
            $data ? "{$this->pct($total['Tepat waktu'], $due)} edisi yang sudah jatuh jadwal datang tepat waktu (toleransi 7 hari)." : 'Belum ada jadwal edisi pada periode ini.',
            ['labels' => $labels, 'series' => $series, 'vertical' => true],
            array_merge(['Periode'], array_keys($state)), $data ? $rows : [], ['wide' => true]);

        $names = array_column($per, 'title');
        $series = [];
        foreach (array_keys($state) as $name) {
            $series[] = ['name' => $name, 'values' => array_column($per, $name)] + ($colors[$name] ? ['status' => $colors[$name]] : ['muted' => true]);
        }
        $rows = [];
        foreach ($per as $entry) $rows[] = array_values($entry);
        $this->chart('serial_judul', 'Kelancaran tiap langganan', 'stacked', $rows ? 'Bagian merah menunjukkan edisi yang perlu ditagih ke penyedia.' : 'Belum ada data.',
            ['labels' => $names, 'series' => $series], array_merge(['Terbitan'], array_keys($state)), $rows, ['wide' => true]);
    }

    protected function sectionSistem(): void
    {
        [$start, $end] = $this->range();
        $buckets = $this->buckets();
        $labels = array_values($buckets);
        $where = 'log_date >= ? AND log_date < ?';
        $types = ['staff' => 'Petugas', 'member' => 'Anggota', 'system' => 'Sistem'];
        $series = [];
        $values = [];
        foreach ($types as $type => $name) {
            $values[$name] = $this->series("SELECT {$this->bucketSql('log_date')} k, COUNT(*) n FROM system_log WHERE $where AND log_type = '$type' GROUP BY k", [$start, $end], $buckets);
            $series[] = ['name' => $name, 'values' => $values[$name]];
        }
        $sum = [];
        foreach (array_keys($labels) as $i) $sum[] = array_sum(array_column(array_values($values), $i));
        $last = (string)$this->value('SELECT MAX(backup_time) FROM backup_log');
        $since = $last === '' ? null : (int)(new \DateTimeImmutable(substr($last, 0, 10)))->diff($this->today)->days;
        $this->kpi('Akun petugas', $this->nf($this->count('SELECT COUNT(*) FROM user')), 'posisi saat ini');
        $this->kpi('Catatan aktivitas', $this->nf(array_sum($sum)), 'dalam periode');
        $this->kpi('Backup terakhir', $since === null ? 'Belum pernah' : ($since === 0 ? 'Hari ini' : $this->nf($since) . ' hari lalu'), $last === '' ? 'segera buat backup' : substr($last, 0, 10));
        if ($since === null || $since > 7) $this->notes[] = 'Database belum di-backup lebih dari seminggu (menu Sistem > Database Backup).';

        $rows = [];
        foreach ($labels as $i => $label) $rows[] = [$label, $values['Petugas'][$i], $values['Anggota'][$i], $values['Sistem'][$i]];
        $this->chart('sistem_log', 'Aktivitas tercatat di log sistem', 'stacked', $this->peakText($labels, $sum, 'catatan'),
            ['labels' => $labels, 'series' => $series, 'vertical' => true], ['Periode', 'Petugas', 'Anggota', 'Sistem'], array_sum($sum) ? $rows : [], ['wide' => true]);

        $map = $this->labelMap($this->rows("SELECT log_location k, COUNT(*) n FROM system_log WHERE $where GROUP BY log_location ORDER BY n DESC LIMIT 12", [$start, $end]));
        $this->bars('sistem_modul', 'Aktivitas per bagian aplikasi', 'hbar', $map, 'Catatan', $this->topText(array_keys($map), array_values($map), 'catatan', (int)array_sum($sum)), 'Bagian');

        $users = [];
        foreach ($this->rows('SELECT user_id, realname, `groups` g FROM user') as $user) $users[$user['user_id']] = $user;
        $map = [];
        foreach ($this->rows("SELECT id k, COUNT(*) n FROM system_log WHERE $where AND log_type = 'staff' GROUP BY id ORDER BY n DESC LIMIT 10", [$start, $end]) as $row) {
            $map[$users[$row['k']]['realname'] ?? 'Akun terhapus (' . $row['k'] . ')'] = (int)$row['n'];
        }
        $this->bars('sistem_petugas', 'Aktivitas per petugas', 'hbar', $map, 'Catatan', $this->topText(array_keys($map), array_values($map), 'catatan petugas', (int)array_sum($values['Petugas'])), 'Petugas');

        $groups = [];
        foreach ($this->rows('SELECT group_id, group_name FROM user_group') as $group) $groups[(string)$group['group_id']] = $group['group_name'];
        $map = [];
        foreach ($users as $user) {
            $ids = @unserialize((string)$user['g'], ['allowed_classes' => false]);
            foreach (is_array($ids) && $ids ? $ids : [null] as $id) {
                $name = $groups[(string)$id] ?? 'Tanpa grup';
                $map[$name] = ($map[$name] ?? 0) + 1;
            }
        }
        arsort($map);
        $this->bars('sistem_grup', 'Akun petugas per grup', 'hbar', $map, 'Akun', 'Tinjau berkala: akun yang tidak dipakai sebaiknya dinonaktifkan.', 'Grup', ['scope' => 'terkini']);

        $months = $this->series("SELECT {$this->bucketSql('backup_time')} k, COUNT(*) n FROM backup_log WHERE backup_time >= ? AND backup_time < ? GROUP BY k", [$start, $end], $buckets);
        $this->bars('sistem_backup', 'Backup database', 'bar', array_sum($months) ? array_combine($labels, $months) : [], 'Backup',
            $since === null ? 'Belum ada backup.' : "Backup terakhir {$this->nf($since)} hari lalu.", 'Periode');
    }
}
