<?php
defined('INDEX_AUTH') or exit;

trait BerandaSekolah
{
    private function tanggal(): string
    {
        $hari=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        $bulan=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        return $hari[date('w')].', '.date('j').' '.$bulan[(int)date('n')].' '.date('Y');
    }

    private function pintas(string $mod,string $teks,string $ikon,string $tujuan=''): string
    {
        return '<a class="notAJAX" href="index.php?mod='.$mod.($tujuan?'&amp;tujuan='.$tujuan:'').'"><i class="fa fa-'.$ikon.'" aria-hidden="true"></i>'.self::h($teks).'</a>';
    }
    private function dataHari(string $tabel,string $kolom,string $syarat='1'): array
    {
        // Nama tabel, kolom, syarat hanya ditentukan di dalam kelas ini.
        $awal = date('Y-m-d',strtotime('-6 days'));
        $akhir = date('Y-m-d',strtotime('+1 day'));
        $r=$this->rows("SELECT DATE($kolom) t, COUNT(*) n FROM $tabel WHERE $syarat AND $kolom>=? AND $kolom<? GROUP BY DATE($kolom)",[$awal,$akhir]);
        $n=array_column($r,'n','t');
        $seri=[];
        for ($i=6;$i>=0;$i--) $seri[]=(int)($n[date('Y-m-d',strtotime("-$i days"))] ?? 0);
        return $seri;
    }
    private function kartu(string $label,int $nilai,string $rincian,string $ikon): void
    {
        echo '<article class="yp-box yp-metric"><div><i class="fa fa-'.$ikon.'" aria-hidden="true"></i>'.self::h($label).'</div><strong>'.number_format($nilai,0,',','.').'</strong><small>'.self::h($rincian).'</small></article>';
    }
    private function beranda(): void
    {
        $buku=$this->izin('buku');
        $anggota=$this->izin('anggota');
        $lapor=$this->izin('lapor');
        $sirkulasi=$this->izin('telat') || $this->izin('pinjam');
        $pinjam=$kembali=$kunjung=array_fill(0,7,0);
        $besok=date('Y-m-d',strtotime('+1 day'));
        $hari=[$this->hari,$besok];
        echo '<div class="yp-actions">';
        if ($this->izin('pinjam')) echo $this->pintas('circulation','Peminjaman','exchange');
        if ($this->izin('kembali')) echo $this->pintas('circulation','Pengembalian kilat','reply','kilat');
        echo $this->link('absensi');
        if ($buku) echo $this->pintas('bibliography','Daftar buku','book');
        if ($anggota) echo $this->pintas('membership','Anggota','users');
        if ($lapor) echo $this->pintas('reporting','Laporan','bar-chart');
        echo '</div><div class="yp-grid">';
        if ($sirkulasi) {
            $pinjam=$this->dataHari('loan','loan_date');
            $kembali=$this->dataHari('loan','return_date','is_return=1');
            $aktif=$this->angka('SELECT COUNT(*) FROM loan WHERE is_return=0');
            $this->kartu('Dipinjam',$pinjam[6],"$aktif pinjaman aktif",'arrow-up');
            $this->kartu('Dikembalikan',$kembali[6],array_sum($kembali).' dalam 7 hari','arrow-down');
        }
        if ($lapor || $this->boleh('absensi')) {
            $kunjung=$this->dataHari('visitor_count','checkin_date');
            $this->kartu('Kunjungan',$kunjung[6],array_sum($kunjung).' dalam 7 hari','users');
        }
        if ($anggota) {
            $baru=$this->angka('SELECT COUNT(*) FROM member WHERE register_date>=? AND register_date<?',$hari);
            $this->kartu('Anggota baru',$baru,$this->angka('SELECT COUNT(*) FROM member WHERE is_pending=0 AND expire_date>=?',[$this->hari]).' anggota aktif','user');
        }
        echo '</div><div class="yp-split">';
        $seri=[];
        if ($lapor || $this->boleh('absensi')) $seri['Kunjungan']=$kunjung;
        if ($sirkulasi) { $seri['Pinjam']=$pinjam;$seri['Kembali']=$kembali; }
        if ($seri) {
            $max=max(1,...array_merge(...array_values($seri)));
            echo '<section class="yp-box"><h2>Aktivitas 7 hari</h2><div class="yp-key">';
            foreach ($seri as $k=>$v) echo '<span>'.$k.' <b>'.array_sum($v).'</b></span>';
            echo '</div><div class="yp-chart">';
            for ($j=0;$j<7;$j++) {
                $t=date('d/m',strtotime('-'.(6-$j).' days'));
                $alt=[$t];
                foreach ($seri as $k=>$v) $alt[]=$k.' '.$v[$j];
                echo '<div role="img" aria-label="'.implode(', ',$alt).'" title="'.implode(', ',$alt).'"><div>';
                foreach ($seri as $v) echo '<i style="height:'.(100*$v[$j]/$max).'%"></i>';
                echo '</div><small>'.$t.'</small></div>';
            }
            echo '</div><details><summary>Lihat angka per hari</summary>';
            $data=[];
            for ($j=0;$j<7;$j++) $data[]=array_merge([date('d/m',strtotime('-'.(6-$j).' days'))],array_column($seri,$j));
            $this->tabel(array_merge(['Tanggal'],array_keys($seri)),$data);
            echo '</details></section>';
        }
        echo '<section class="yp-box yp-list"><h2>Perlu diperhatikan</h2>';
        if ($this->boleh('terlambat')) {
            $lewat=$this->angka('SELECT COUNT(*) FROM loan WHERE is_return=0 AND due_date<?',[$this->hari]);
            $tempo=$this->angka('SELECT COUNT(*) FROM loan WHERE is_return=0 AND due_date=?',[$this->hari]);
            echo $this->link('terlambat',"$lewat terlambat · $tempo jatuh tempo hari ini");
        }
        if ($buku) {
            $rusak=$this->angka("SELECT COUNT(*) FROM item WHERE item_status_id IN ('MIS','R')");
            echo $this->link('koleksi',"$rusak hilang atau diperbaiki");
            if ($this->pluginAktif('bibliography','Usulan Buku') && $this->angka("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='book_suggestion'")) {
                $usul=$this->angka("SELECT COUNT(*) FROM book_suggestion WHERE status='diajukan'");
                echo $this->pintas('bibliography',"$usul usulan menunggu",'lightbulb-o','usulan');
            }
        }
        if ($this->izin('sistem')) {
            $backup=$this->rows("SELECT setting_value FROM setting WHERE setting_name='yspp_backup'")[0]['setting_value'] ?? '';
            $waktu=$backup ? @unserialize($backup,['allowed_classes'=>false]) : null;
            echo $this->pintas('system',is_string($waktu)?'Cadangan otomatis · '.$waktu:'Belum ada cadangan otomatis','database','cadangan');
        }
        if (!$buku && !$this->boleh('terlambat') && !$this->izin('sistem')) echo '<p>Gunakan menu modul sesuai hak akses akun.</p>';
        echo '</section></div>';
        if ($buku) {
            $judul=$this->angka('SELECT COUNT(*) FROM biblio');
            $br=$this->angka('SELECT COUNT(*) FROM biblio WHERE input_date>=? AND input_date<?',$hari);
            $ek=$this->angka('SELECT COUNT(*) FROM item');
            echo '<div class="yp-box yp-title"><div><h2>Koleksi perpustakaan</h2><p>'.$judul.' judul · '.$ek.' eksemplar · '.$br.' judul baru hari ini</p></div>'.$this->link('koleksi').'</div>';
        }
        if ($sirkulasi && $anggota && $buku) {
            echo '<details class="yp-box"><summary>Transaksi dan jatuh tempo hari ini</summary>';
            foreach (['Peminjaman'=>'l.loan_date=?','Pengembalian'=>'l.is_return=1 AND l.return_date=?',
                'Masih harus dikembalikan'=>'l.due_date=? AND l.is_return=0'] as $label=>$syarat) {
                echo '<h2>'.$label.'</h2>';
                $this->tabel(['ID anggota','Nama','Kode','Judul','Jatuh tempo'],
                    $this->rows("SELECT l.member_id,m.member_name,l.item_code,b.title,l.due_date FROM loan l
                        LEFT JOIN member m ON m.member_id=l.member_id
                        LEFT JOIN item i ON i.item_code=l.item_code LEFT JOIN biblio b ON b.biblio_id=i.biblio_id
                        WHERE $syarat ORDER BY l.loan_id DESC",[$this->hari]));
            }
            echo '</details>';
        }
        echo '<div class="yp-box"><h2>Layanan sekolah</h2><div class="yp-actions yp-more">';
        foreach (array_keys(self::MENU) as $k) if ($k!=='hari') echo $this->link($k);
        if ($this->izin('judul')) echo $this->pintas('bibliography','Tambah buku','plus','tambahbuku');
        if ($this->izin('baru')) echo $this->pintas('membership','Tambah anggota','plus','tambahanggota');
        if ($lapor && $this->pluginAktif('reporting','Visualisasi Data')) echo $this->pintas('reporting','Visualisasi Data','bar-chart','visualisasi');
        if ($lapor && $this->pluginAktif('reporting','Dashboard Perpustakaan')) echo $this->pintas('reporting','Dashboard Perpustakaan','line-chart','dashboard');
        echo '</div></div>';
    }
}
