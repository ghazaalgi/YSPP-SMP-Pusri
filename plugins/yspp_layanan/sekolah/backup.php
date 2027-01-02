<?php
// Proses CLI terpisah dari Apache. Tidak memuat halaman login, cookie atau konfigurasi rahasia aplikasi.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Jakarta');
umask(0077);
set_error_handler(static function($n,$msg,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($msg,0,$n,$f,$l);
    return true;
});

final class CadanganSekolah
{
    private string $app;
    private string $dir;
    private int $retensi;
    private int $jam;
    public function __construct()
    {
        $this->app=dirname(__DIR__,3);
        $dir=getenv('YSPP_BACKUP_DIR') ?: '/var/backups/yspp';
        if (!is_dir($dir)) mkdir($dir,0700,true);
        $this->dir=realpath($dir);
        if (!$this->dir || $this->dir==='/' || str_starts_with($this->dir.'/',$this->app.'/')) throw new RuntimeException('lokasi');
        $this->retensi=$this->angka('YSPP_BACKUP_DAYS',30,1,3650);
        $this->jam=$this->angka('YSPP_BACKUP_HOUR',2,0,23);
    }
    private function angka(string $k,int $dasar,int $min,int $max): int
    {
        $v=getenv($k);
        if ($v===false || $v==='') return $dasar;
        $n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
        if ($n===false) throw new RuntimeException('parameter');
        return $n;
    }
    private function koneksi(): PDO
    {
        $name=getenv('DB_NAME');
        $host=getenv('DB_HOST') ?: 'db';
        if (!preg_match('/^[a-zA-Z0-9_.-]+$/D',(string)$name) || !preg_match('/^[a-zA-Z0-9_.:-]+$/D',$host)) throw new RuntimeException('konfigurasi');
        $port=$this->angka('DB_PORT',3306,1,65535);
        $db=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",getenv('DB_USER'),getenv('DB_PASS'),[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_STRINGIFY_FETCHES=>true,PDO::ATTR_TIMEOUT=>8,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY=>false
        ]);
        $db->exec("SET SESSION lock_wait_timeout=20, SESSION sql_mode='', SESSION time_zone='+00:00'");
        return $db;
    }

    /** Salinan tabel SLiMS standar termasuk MyISAM. Gagal secara terbuka bila ada objek tambahan. */
    private function salinSQL(PDO $db,string $path): array
    {
        $meta=$db->query("SELECT TABLE_NAME,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (array_diff(['member','item','loan','biblio','setting'],$t=array_keys($meta)) || array_diff($meta,['BASE TABLE'])) throw new RuntimeException('tabel');
        foreach (['TRIGGERS'=>'TRIGGER_SCHEMA','ROUTINES'=>'ROUTINE_SCHEMA','EVENTS'=>'EVENT_SCHEMA'] as $k=>$skema) {
            if ((int)$db->query("SELECT COUNT(*) FROM information_schema.$k WHERE $skema=DATABASE()")->fetchColumn()) throw new RuntimeException('objek');
        }
        $nama=static fn($s)=>'`'.str_replace('`','``',$s).'`';
        $fp=fopen($path,'xb');
        $tulis=static function(string $teks) use ($fp) {
            if (fwrite($fp,$teks)!==strlen($teks)) throw new RuntimeException('kapasitas');
        };
        $tulis("-- Perpustakaan sekolah, pulihkan pada basis data kosong\nSET NAMES utf8mb4;\nSET time_zone='+00:00';\nSET sql_mode='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n");
        $total=[];
        // LOCK TABLES READ menahan penulisan selama penyalinan SQL. Arsip media dibuat setelah UNLOCK.
        $db->exec('LOCK TABLES '.implode(', ',array_map(fn($s)=>$nama($s).' READ',$t)));
        try {
            foreach ($t as $key) {
                $name=$nama($key);
                $schema=$db->query("SHOW CREATE TABLE $name")->fetchAll(PDO::FETCH_NUM)[0][1];
                $tulis($schema.";\n");
                $cols=$db->query("SHOW FULL COLUMNS FROM $name")->fetchAll(PDO::FETCH_ASSOC);
                $list=[];
                foreach ($cols as $col) {
                    if (preg_match('/(STORED|VIRTUAL) GENERATED/i',$col['Extra'])) continue;
                    $list[]=$nama($col['Field']);
                }
                $names=implode(',',$list);
                $stmt=$db->query("SELECT $names FROM $name");
                $total[$key]=0;
                while ($vals=$stmt->fetch(PDO::FETCH_NUM)) {
                    $encoded=array_map(static fn($s)=>$s===null?'NULL':"X'".bin2hex($s)."'", $vals);
                    $tulis("INSERT INTO $name ($names) VALUES (".implode(',',$encoded).");\n");
                    $total[$key]++;
                }
                $stmt->closeCursor();
            }
            $tulis("SET FOREIGN_KEY_CHECKS=1;\n");
            if (!fflush($fp)) throw new RuntimeException('simpan');
        } finally {
            $db->exec('UNLOCK TABLES');
            fclose($fp);
        }
        return $total;
    }
    private function arsip(string $path,string $sql,array $tabel): void
    {
        $zip=new ZipArchive();
        if ($zip->open($path,ZipArchive::CREATE|ZipArchive::EXCL)!==true) throw new RuntimeException('arsip');
        if (!$zip->addFile($sql,'database.sql')) throw new RuntimeException('sql');
        $manifest=['waktu'=>date('c'),'baris'=>$tabel,'sha256'=>['database.sql'=>hash_file('sha256',$sql)]];
        foreach (['files','images','repository'] as $top) {
            $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->app.'/'.$top,FilesystemIterator::SKIP_DOTS));
            foreach ($files as $f) {
                $rel=substr($f->getPathname(),strlen($this->app)+1);
                if (!$f->isFile() || $f->isLink() || str_starts_with($rel,'files/backup/') ||
                    str_starts_with($rel,'images/cache/') || in_array($f->getFilename(),['.env','.admin_initialized'],true)) continue;
                if (!$zip->addFile($f->getPathname(),$rel)) throw new RuntimeException('berkas');
                $manifest['sha256'][$rel]=hash_file('sha256',$f->getPathname());
            }
        }
        if (!$zip->addFromString('manifest.json',json_encode($manifest,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT)) || !$zip->close()) throw new RuntimeException('tutup');
        $ver=new ZipArchive();
        if ($ver->open($path,ZipArchive::CHECKCONS)!==true || $ver->numFiles!==count($manifest['sha256'])+1) throw new RuntimeException('verifikasi');
        foreach ($manifest['sha256'] as $file=>$sum) {
            $fp=$ver->getStream($file);
            $hash=hash_init('sha256');
            hash_update_stream($hash,$fp);
            fclose($fp);
            if (!hash_equals($sum,hash_final($hash))) throw new RuntimeException('isi');
        }
        $ver->close();
    }

    public function proses(bool $paksa): void
    {
        $hari=date('Y-m-d');
        if (!$paksa && (int)date('G')<$this->jam) return;
        $lock=fopen($this->dir.'/.jadwal.lock','c');
        if (!flock($lock,LOCK_EX|LOCK_NB)) return;
        $file=$this->dir.'/yspp-'.$hari.'.zip';
        if (!$paksa && is_file($file) && filesize($file)>0) return;
        if (!$paksa && !is_file($this->app.'/files/.admin_initialized')) throw new RuntimeException('inisialisasi');
        $sql=$this->dir.'/.sementara.sql';
        $zip=$this->dir.'/.sementara.zip';
        foreach ([$sql,$zip] as $tmp) if (is_file($tmp)) unlink($tmp);
        $db=$this->koneksi();
        try {
            $data=$this->salinSQL($db,$sql);
            $this->arsip($zip,$sql,$data);
            rename($zip,$file);
            $db->prepare("INSERT INTO setting(setting_name,setting_value) VALUES ('yspp_backup',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")->execute([serialize(date('Y-m-d H:i').' WIB')]);
            $db->prepare("INSERT INTO system_log(log_type,id,log_location,action,log_msg,log_date) VALUES ('system','jadwal','yspp_sekolah','Cadangan',?,?)")->execute([basename($file),date('Y-m-d H:i:s')]);
            $batas=date('Y-m-d',strtotime('-'.($this->retensi-1).' days'));
            foreach (glob($this->dir.'/yspp-*.zip') ?: [] as $old) {
                if (preg_match('/^yspp-(\d{4}-\d\d-\d\d)\.zip$/D',basename($old),$m) && $m[1]<$batas && !is_link($old)) unlink($old);
            }
            echo date('c').' · '.basename($file).' tersimpan dan terverifikasi.'.PHP_EOL;
        } finally {
            foreach ([$sql,$zip] as $tmp) if (is_file($tmp)) unlink($tmp);
            flock($lock,LOCK_UN);
            fclose($lock);
        }
    }
}
$mode=$argv[1] ?? '';
if (!in_array($mode,['--once','--due','--watch'],true)) {fwrite(STDERR,"Gunakan --once, --due atau --watch\n");exit(2);}
do {
    try {
        (new CadanganSekolah())->proses($mode==='--once');
    } catch (Throwable $e) {
        $sebab=get_class($e)===RuntimeException::class ? $e->getMessage() : get_class($e).' '.$e->getCode();
        fwrite(STDERR,date('c').' · Cadangan gagal ('.$sebab.', baris '.$e->getLine().").\n");
        if ($mode!=='--watch') exit(1);
    }
    if ($mode==='--watch') sleep(300);
} while ($mode==='--watch');
