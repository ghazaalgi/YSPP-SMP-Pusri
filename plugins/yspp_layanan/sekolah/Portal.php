<?php
defined('INDEX_AUTH') or exit;
require_once __DIR__.'/../Transaksi.php';
require_once __DIR__.'/Beranda.php';
require_once __DIR__.'/Layanan.php';
require_once __DIR__.'/Kelola.php';

/** Halaman admin melalui pintu masuk SLiMS. Setiap jalur diperiksa lagi pada POST. */
final class PortalSekolah
{
    use BerandaSekolah, LayananSekolah, KelolaSekolah;
    public string $halaman;
    public bool $klasik = false;
    private string $hari;
    private string $tahun;
    private string $token;
    private const HAK = [
        'buku'=>['bibliography','bibliography-list'],
        'judul'=>['bibliography','bibliography-add','w'],
        'anggota'=>['membership','view-member-list'],
        'baru'=>['membership','add-new-member','w'],
        'impor'=>['membership','member-data-import','w'],
        'pinjam'=>['circulation','start-transaction','w'],
        'kembali'=>['circulation','quick-return','w'],
        'telat'=>['circulation','overdued-list'],
        'lapor'=>['reporting','loan-report'],
        'log'=>['system','system-log'],
        'sistem'=>['system','database-backup','w']
    ];
    private const MENU = [
        'hari'=>['Beranda','home'],
        'absensi'=>['Absensi barcode','barcode','anggota','baru'],
        'terlambat'=>['Terlambat per kelas','clock-o','telat','anggota'],
        'koleksi'=>['Kondisi koleksi','book','buku'],
        'kelas'=>['Kenaikan kelas','graduation-cap','anggota','baru','telat'],
        'alumni'=>['Arsip alumni','archive','anggota'],
        'surat'=>['Bebas pustaka','file-text-o','anggota','pinjam'],
        'impor'=>['Impor anggota','upload','impor','anggota'],
        'periksa'=>['Pemeriksaan data','check-square-o','anggota','telat','buku','lapor'],
        'aktivitas'=>['Riwayat aktivitas','history','log'],
        'aturan'=>['Pengaturan sekolah','cog','root'],
        'klasik'=>['Beranda SLiMS','th-large']
    ];
    public function __construct(private mysqli $db)
    {
        $this->hari = date('Y-m-d');
        $y = (int)date('Y') - ((int)date('n') < 7 ? 1 : 0);
        $this->tahun = $y.'/'.($y+1);
        $this->halaman = self::nilai($_GET,'ys','hari');
        $this->token = $_SESSION['yspp_sekolah'] ??= bin2hex(random_bytes(32));
    }

    private static function nilai(array $a, string $k, string $awal=''): string
    {
        return is_string($a[$k] ?? null) ? trim($a[$k]) : $awal;
    }

    private static function h($s): string
    {
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
    }

    public function izin(string $k): bool
    {
        global $sysconf;
        $admin = (int)($_SESSION['uid'] ?? 0) === 1;
        if ($k==='root') return $admin && $this->izin('sistem');
        [$mod,$menu] = self::HAK[$k];
        if (!utility::havePrivilege($mod,'r') || !utility::havePrivilege($mod,self::HAK[$k][2] ?? 'r')
            || (!$admin && !utility::haveAccess($mod.'.'.$menu))) return false;
        // Sama dengan do_checkIP. Kartu yang tidak boleh dibaca cukup disembunyikan.
        $rules = $sysconf['ipaccess']['smc-'.$mod] ?? [];
        if ($rules==='all') return true;
        foreach ((array)$rules as $prefix) {
            if (preg_match('/^'.$prefix.'/i', (string)ip())) return true;
        }
        return false;
    }
    private function pluginAktif(string $mod,string $nama): bool
    {
        foreach (\SLiMS\Plugins::getInstance()->getMenus($mod) as $id=>$menu) {
            if ($menu[0]===$nama && ((int)$_SESSION['uid']===1 ||
                in_array($id,$_SESSION['priv'][$mod]['menus'] ?? [],true))) return true;
        }
        return false;
    }
    private function boleh(string $k): bool
    {
        if (!isset(self::MENU[$k]) || empty($_SESSION['uid'])) return false;
        foreach (array_slice(self::MENU[$k],2) as $hak) {
            if (!$this->izin($hak)) return false;
        }
        return true;
    }

    private function query(string $sql,array $data=[]): mysqli_result|bool
    {
        $r = $this->db->execute_query($sql,$data);
        if ($r === false) throw new RuntimeException('Kueri gagal');
        return $r;
    }
    private function rows(string $sql,array $data=[]): array
    {
        return $this->query($sql,$data)->fetch_all(MYSQLI_ASSOC);
    }
    private function angka(string $sql,array $data=[]): int
    {
        return (int)($this->query($sql,$data)->fetch_row()[0] ?? 0);
    }
    private function log(string $aksi,string $pesan,string $sub='',string $lokasi='yspp_sekolah'): void
    {
        $this->query("INSERT INTO system_log(log_type,id,log_location,sub_module,action,log_msg,log_date) VALUES ('staff',?,?,?,?,?,?)",
            [$_SESSION['uid'],$lokasi,$sub,$aksi,$pesan,date('Y-m-d H:i:s')]);
    }
    private function selesai(string $pesan): never
    {
        $_SESSION['yspp_pesan']=$pesan;
        header('Location: index.php?ys='.$this->halaman,true,303);
        exit;
    }
    private function pratinjau(array $data): string
    {
        $nonce = bin2hex(random_bytes(18));
        $_SESSION['ys_preview'][$this->halaman] = [$nonce,time()+900,$data];
        return $nonce;
    }
    private function ambil(): array
    {
        [$nonce,$akhir,$data] = $_SESSION['ys_preview'][$this->halaman] ?? ['',0,[]];
        unset($_SESSION['ys_preview'][$this->halaman]);
        if ($akhir < time() || !hash_equals($nonce,self::nilai($_POST,'nonce'))) {
            throw new DomainException('Pratinjau sudah tidak berlaku. Periksa ulang data.');
        }
        return $data;
    }
    private function form(string $aksi,string $nonce='',string $atribut=''): void
    {
        echo '<form method="post" class="yp-form" action="index.php?ys='.$this->halaman.'" '.$atribut.'>
            <input type="hidden" name="token" value="'.$this->token.'"><input type="hidden" name="aksi" value="'.$aksi.'">
            <input type="hidden" name="nonce" value="'.$nonce.'">';
    }
    private function tabel(array $kepala,array $isi,string $kosong='Belum ada data.'): void
    {
        if (!$isi) { echo '<p class="yp-note">'.self::h($kosong).'</p>';return; }
        echo '<small class="yp-hint">Geser tabel untuk melihat semua kolom.</small><div class="yp-scroll" tabindex="0" role="region" aria-label="Tabel '.self::h($kepala[0]).'"><table><thead><tr>';
        foreach ($kepala as $k) echo '<th scope="col">'.self::h($k).'</th>';
        echo '</tr></thead><tbody>';
        foreach ($isi as $row) {
            echo '<tr>';
            foreach ($row as $v) echo '<td>'.self::h($v).'</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }
    private function pesan(string $s,bool $galat=false): void
    {
        echo '<p role="'.($galat?'alert':'status').'" class="yp-note '.($galat?'yp-err':'yp-ok').'">'.self::h($s).'</p>';
    }
    private function link(string $k,?string $judul=null): string
    {
        if (!$this->boleh($k)) return '';
        [$label,$ico]=self::MENU[$k];
        return '<a class="notAJAX" href="index.php?ys='.$k.'"'.($k===$this->halaman?' aria-current="page"':'').'><i aria-hidden="true" class="fa fa-'.$ico.'"></i>'.self::h($judul ?? $label).'</a>';
    }
    public function navigasi(): void
    {
        echo '<div class="yp-nav">';
        foreach (self::MENU as $k=>$m) echo $this->link($k);
        echo '</div>';
    }

    public function tampil(): void
    {
        if (!$this->boleh($this->halaman)) {
            http_response_code(403);
            echo '<p class="errorBox" role="alert">Halaman tidak tersedia untuk akun ini.</p>';
            return;
        }
        $post = $_SERVER['REQUEST_METHOD']==='POST';
        if ($post && !hash_equals($this->token,self::nilai($_POST,'token'))) {
            http_response_code(403);
            echo '<p class="errorBox" role="alert">Sesi formulir sudah habis. Muat ulang halaman.</p>';
            return;
        }
        if ($this->halaman==='klasik') { $this->klasik=true;return; }
        header('Cache-Control: private, no-store');
        $aksi = $post ? self::nilai($_POST,'aksi') : '';
        echo '<section class="yp" aria-labelledby="yp-title"><div class="yp-top"><div><span class="yp-over">Perpustakaan SMP Pusri</span><h1 id="yp-title">'.
            ($this->halaman==='hari'?'Ringkasan hari ini':self::MENU[$this->halaman][0]).'</h1></div>';
        echo $this->halaman==='hari'?'<span class="yp-date">'.$this->tanggal().'</span>':$this->link('hari','Ke beranda');
        echo '</div>';
        if (isset($_SESSION['yspp_pesan'])) {
            $this->pesan($_SESSION['yspp_pesan']);
            unset($_SESSION['yspp_pesan']);
        }
        try {
            match ($this->halaman) {
                'hari'=>$this->beranda(),
                'koleksi'=>$this->koleksi(),
                'terlambat'=>$this->terlambat(),
                'absensi'=>$this->absensi($aksi),
                'kelas'=>$this->kelas($aksi),
                'alumni'=>$this->alumni(),
                'surat'=>$this->surat($aksi),
                'periksa'=>$this->periksa(),
                'impor'=>$this->impor($aksi),
                'aktivitas'=>$this->aktivitas(),
                'aturan'=>$this->aturan($aksi)
            };
        } catch (DomainException $e) {
            $this->pesan($e->getMessage(),true);
        } catch (Throwable $e) {
            error_log('Portal sekolah '.get_class($e).' '.basename($e->getFile()).' baris '.$e->getLine());
            $this->pesan('Proses terhenti. Periksa data yang sudah tersimpan dan catatan server sebelum mengulang.',true);
        }
        echo '</section>';
    }
}
