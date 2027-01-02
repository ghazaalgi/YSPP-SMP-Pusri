<?php
/**
 * Alat bantu bersama: periode, query, format angka, bentuk grafik.
 */
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

require_once __DIR__ . '/sections/VisKoleksi.php';
require_once __DIR__ . '/sections/VisSirkulasi.php';
require_once __DIR__ . '/sections/VisAnggota.php';
require_once __DIR__ . '/sections/VisLainnya.php';

abstract class VisBase
{
    protected const MONTHS = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    protected const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    protected const DDC = [
        0 => '000 Umum & Komputer', 1 => '100 Filsafat & Psikologi', 2 => '200 Agama',
        3 => '300 Ilmu Sosial', 4 => '400 Bahasa', 5 => '500 Sains & Matematika',
        6 => '600 Teknologi', 7 => '700 Seni & Olahraga', 8 => '800 Sastra', 9 => '900 Sejarah & Geografi',
    ];

    protected \PDO $db;
    protected \DateTimeImmutable $from;
    protected \DateTimeImmutable $to;
    protected \DateTimeImmutable $today;
    protected bool $anon;
    /** @var callable */
    protected $can;
    protected array $kpis = [];
    protected array $charts = [];
    protected array $notes = [];
    private array $tables = [];

    public function __construct(\PDO $db, string $from, string $to, bool $anon, callable $can)
    {
        $this->db = $db;
        $this->anon = $anon;
        $this->can = $can;
        $this->today = new \DateTimeImmutable('today');
        $this->to = $to === '' ? $this->today : $this->parseDate($to);
        if ($from === 'semua') {
            $this->from = $this->earliestDate();
        } else {
            $this->from = $from === '' ? $this->to->modify('-364 days') : $this->parseDate($from);
        }
        if ($this->from > $this->to) throw new \InvalidArgumentException('Tanggal awal harus sebelum tanggal akhir.');
    }

    private function parseDate(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value || $value < '1990-01-01' || $value > '2100-12-31') {
            throw new \InvalidArgumentException('Format tanggal tidak valid.');
        }
        return $date;
    }

    private function earliestDate(): \DateTimeImmutable
    {
        $min = null;
        $sources = [['loan', 'loan_date'], ['visitor_count', 'checkin_date'], ['biblio', 'input_date'], ['member', 'register_date'], ['fines', 'fines_date']];
        foreach ($sources as [$table, $column]) {
            $value = (string)$this->value("SELECT MIN($column) FROM $table WHERE $column > '1990-01-01'");
            if ($value !== '') {
                $value = substr($value, 0, 10);
                if ($min === null || $value < $min) $min = $value;
            }
        }
        $date = new \DateTimeImmutable($min ?? $this->today->format('Y-m-d'));
        return min($date, $this->to);
    }

    /* ---------- query ---------- */

    protected function rows(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    protected function value(string $sql, array $params = [])
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchColumn();
    }

    protected function count(string $sql, array $params = []): int
    {
        return (int)$this->value($sql, $params);
    }

    /** [awal, sehari setelah akhir] supaya berlaku untuk kolom DATE dan DATETIME */
    protected function range(): array
    {
        return [$this->from->format('Y-m-d'), $this->to->modify('+1 day')->format('Y-m-d')];
    }

    protected function hasTable(string $table): bool
    {
        if (!isset($this->tables[$table])) {
            $this->tables[$table] = (bool)$this->count(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
                [$table]
            );
        }
        return $this->tables[$table];
    }

    protected function may(string $module): bool
    {
        return (bool)($this->can)($module);
    }

    /* ---------- waktu ---------- */

    protected function granularity(): string
    {
        $days = (int)$this->from->diff($this->to)->days + 1;
        return $days <= 45 ? 'day' : ($days <= 1100 ? 'month' : 'year');
    }

    protected function bucketWord(): string
    {
        return ['day' => 'hari', 'month' => 'bulan', 'year' => 'tahun'][$this->granularity()];
    }

    protected function bucketSql(string $column): string
    {
        $format = ['day' => '%Y-%m-%d', 'month' => '%Y-%m', 'year' => '%Y'][$this->granularity()];
        return "DATE_FORMAT($column, '$format')";
    }

    /** @return array<string,string> kunci periode => label */
    protected function buckets(): array
    {
        $grain = $this->granularity();
        $cursor = $grain === 'day' ? $this->from : ($grain === 'month'
            ? $this->from->modify('first day of this month')
            : $this->from->setDate((int)$this->from->format('Y'), 1, 1));
        $out = [];
        while ($cursor <= $this->to) {
            if ($grain === 'day') {
                $out[$cursor->format('Y-m-d')] = $cursor->format('j') . ' ' . self::MONTHS[(int)$cursor->format('n')];
                $cursor = $cursor->modify('+1 day');
            } elseif ($grain === 'month') {
                $out[$cursor->format('Y-m')] = $this->monthLabel($cursor->format('Y-m'));
                $cursor = $cursor->modify('+1 month');
            } else {
                $out[$cursor->format('Y')] = $cursor->format('Y');
                $cursor = $cursor->modify('+1 year');
            }
        }
        return $out;
    }

    protected function monthLabel(string $ym): string
    {
        return self::MONTHS[(int)substr($ym, 5, 2)] . ' ' . substr($ym, 2, 2);
    }

    protected function dateLabel(\DateTimeInterface $date): string
    {
        return $date->format('j') . ' ' . self::MONTHS[(int)$date->format('n')] . ' ' . $date->format('Y');
    }

    /** Deret angka per periode, periode kosong diisi 0 */
    protected function series(string $sql, array $params, array $buckets): array
    {
        $found = [];
        foreach ($this->rows($sql, $params) as $row) $found[$row['k']] = (float)$row['n'];
        $out = [];
        foreach (array_keys($buckets) as $key) $out[] = $found[(string)$key] ?? 0;
        return $out;
    }

    /* ---------- format & insight ---------- */

    protected function nf($number, int $decimals = 0): string
    {
        return number_format((float)$number, $decimals, ',', '.');
    }

    protected function rp($number): string
    {
        return 'Rp' . $this->nf($number);
    }

    protected function pct($part, $total, int $decimals = 0): string
    {
        return $total ? $this->nf($part / $total * 100, $decimals) . '%' : '0%';
    }

    protected function peakText(array $labels, array $values, string $unit): string
    {
        if (!$values || max($values) <= 0) return 'Belum ada data pada periode ini.';
        $i = array_search(max($values), $values);
        return "Tertinggi pada {$labels[$i]}: {$this->nf($values[$i])} $unit.";
    }

    /** $total diisi bila $values hanya sebagian teratas, supaya persentasenya tetap benar */
    protected function topText(array $labels, array $values, string $unit, ?int $total = null): string
    {
        $total ??= array_sum($values);
        if ($total <= 0) return 'Belum ada data.';
        $i = array_search(max($values), $values);
        return "{$labels[$i]} paling besar: {$this->nf($values[$i])} dari {$this->nf($total)} $unit ({$this->pct($values[$i], $total)}).";
    }

    /** Jumlah periode ini dibanding periode sama panjang sebelumnya */
    protected function compare(string $table, string $column, string $where = '1=1'): array
    {
        [$start, $end] = $this->range();
        $now = $this->count("SELECT COUNT(*) FROM $table WHERE $column >= ? AND $column < ? AND $where", [$start, $end]);
        $days = (int)$this->from->diff($this->to)->days + 1;
        $prevStart = $this->from->modify("-$days days")->format('Y-m-d');
        $first = substr((string)$this->value("SELECT MIN($column) FROM $table WHERE $column > '1990-01-01'"), 0, 10);
        // pembanding hanya sah bila pencatatan sudah berjalan sejak awal periode sebelumnya
        if ($first === '' || $first > $this->from->modify('-' . (int)($days * 0.9) . ' days')->format('Y-m-d')) {
            return [$now, null];
        }
        $before = $this->count("SELECT COUNT(*) FROM $table WHERE $column >= ? AND $column < ? AND $where", [$prevStart, $start]);
        if (!$before) return [$now, null];
        $change = ($now - $before) / $before * 100;
        return [$now, ['text' => ($change >= 0 ? '+' : '') . $this->nf($change, 1) . '% dari periode sebelumnya', 'up' => $change >= 0]];
    }

    /* ---------- bentuk keluaran ---------- */

    protected function kpi(string $label, string $value, string $note = '', ?array $delta = null): void
    {
        $this->kpis[] = compact('label', 'value', 'note', 'delta');
    }

    protected function chart(string $id, string $title, string $type, string $insight, array $data, array $columns, array $rows, array $extra = []): void
    {
        $this->charts[] = array_merge([
            'id' => $id, 'title' => $title, 'type' => $type, 'insight' => $insight, 'data' => $data,
            'table' => ['columns' => $columns, 'rows' => $rows],
            'empty' => !$rows,
            'scope' => 'periode',
        ], $extra);
    }

    /** Grafik batang satu deret dari pasangan label => nilai */
    protected function bars(string $id, string $title, string $type, array $map, string $name, string $insight, string $labelColumn, array $extra = []): void
    {
        if (!array_sum($map)) {
            $map = [];
            $insight = 'Belum ada data.';
        }
        $labels = array_map('strval', array_keys($map));
        $values = array_values($map);
        $rows = array_map(null, $labels, $values);
        $data = ['labels' => $labels, 'series' => [['name' => $name, 'values' => $values]]];
        if (isset($extra['unit'])) {
            $data['unit'] = $extra['unit'];
            unset($extra['unit']);
        }
        $this->chart($id, $title, $type, $insight, $data, [$labelColumn, $name], $rows, $extra);
    }

    protected function labelMap(array $rows, string $fallback = 'Tidak diisi'): array
    {
        $out = [];
        foreach ($rows as $row) {
            $label = trim((string)$row['k']) === '' ? $fallback : html_entity_decode((string)$row['k'], ENT_QUOTES, 'UTF-8');
            $out[$label] = ($out[$label] ?? 0) + (int)$row['n'];
        }
        return $out;
    }

    protected function person(?string $name, int $rank): string
    {
        if ($this->anon) return 'Anggota ' . $rank;
        return $name === null || $name === '' ? '(anggota terhapus)' : html_entity_decode($name, ENT_QUOTES, 'UTF-8');
    }

    protected function ddc(?string $classification): ?int
    {
        return preg_match('/^\s*(?:[A-Za-z]{1,3}[.\s]\s*)?([0-9])/', (string)$classification, $m) ? (int)$m[1] : null;
    }
}
