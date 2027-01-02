<?php
/**
 * Penyusun data dan insight untuk Visualisasi Data.
 * Semua query hanya membaca. Nilai dari pengguna selalu lewat prepared statement.
 */
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('can not access this file directly');

require_once __DIR__ . '/VisBase.php';

class VisReport extends VisBase
{
    use VisKoleksi, VisSirkulasi, VisAnggota, VisLainnya;

    public function build(string $section): array
    {
        $this->kpis = $this->charts = $this->notes = [];
        $this->{'section' . ucfirst($section)}();

        return [
            'section' => $section,
            'period'  => [
                'from'  => $this->from->format('Y-m-d'),
                'to'    => $this->to->format('Y-m-d'),
                'label' => $this->dateLabel($this->from) . ' s.d. ' . $this->dateLabel($this->to),
            ],
            'kpis'   => $this->kpis,
            'notes'  => $this->notes,
            'charts' => $this->charts,
        ];
    }
}
