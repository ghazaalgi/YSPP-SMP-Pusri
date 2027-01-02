<?php
defined('INDEX_AUTH') or exit;
trait KelolaSekolah
{
    private const TIPE=['Kelas 7','Kelas 8','Kelas 9','Guru','Alumni'];
    private function simpanTipe(): void
    {
        $jumlah=0;
        foreach (self::TIPE as $tipe) {
            if ($this->angka('SELECT COUNT(*) FROM mst_member_type WHERE member_type_name=?',[$tipe])) continue;
            $kuota=match($tipe){'Alumni'=>0,'Guru'=>5,default=>2};
            $durasi=$tipe==='Guru'?14:7;
            $this->query('INSERT INTO mst_member_type(member_type_name,loan_limit,loan_periode,enable_reserve,reserve_limit,member_periode,reborrow_limit,fine_each_day,grace_periode,input_date,last_update) VALUES (?,?,?,0,0,365,?,0,0,?,?)',[$tipe,$kuota,$durasi,$tipe==='Alumni'?0:1,$this->hari,$this->hari]);
            $jumlah++;
        }
        $this->log('Tipe anggota',"$jumlah tipe baru");
        $this->selesai("$jumlah tipe ditambahkan. Aturan lama tetap berlaku.");
    }
    private function grup(): void
    {
        $jumlah=0;
        foreach (['Kepala Perpustakaan','Petugas Perpustakaan'] as $nama) {
            if ($this->angka('SELECT COUNT(*) FROM user_group WHERE group_name=?',[$nama])) continue;
            $petugas=$nama==='Petugas Perpustakaan';
            $menus=[
                'bibliography'=>['bibliography-list','item-list','checkout-items'],
                'membership'=>['view-member-list'],
                'circulation'=>['loan-history','overdued-list','due-date-warning'],
                'reporting'=>['collection-statistic','loan-report','membership-report']
            ];
            if ($petugas) {
                array_push($menus['bibliography'],'bibliography-add','labels-printing','item-barcodes-printing','biblio-data-import','biblio-item-import');
                array_push($menus['membership'],'add-new-member','member-card-printing','member-data-import');
                array_push($menus['circulation'],'start-transaction','quick-return','reserve-list');
            }
            $this->query('INSERT INTO user_group(group_name,input_date,last_update) VALUES (?,?,?)',[$nama,$this->hari,$this->hari]);
            $grup=$this->db->insert_id;
            foreach ($menus as $mod=>$daftar) {
                $id=$this->angka('SELECT module_id FROM mst_module WHERE module_path=?',[$mod]);
                if (!$id) throw new DomainException('Periksa daftar modul SLiMS dan kelompok pengguna sebelum menetapkan akun.');
                $akses=array_map(static fn($k)=>$mod.'.'.$k,$daftar);
                // ID plugin mengikuti lokasi instalasi. Hanya menu plugin sekolah yang aktif.
                foreach (\SLiMS\Plugins::getInstance()->getMenus($mod) as $hash=>$item) {
                    if (in_array($item[0],['Usulan Buku','Visualisasi Data','Dashboard Perpustakaan'],true)) $akses[]=$hash;
                }
                $this->query('INSERT INTO group_access(group_id,module_id,menus,r,w) VALUES (?,?,?,1,?)',[$grup,$id,json_encode($akses,JSON_THROW_ON_ERROR),(int)($petugas && $mod!=='reporting')]);
            }
            $jumlah++;
            $this->log('Grup dibuat',$nama);
        }
        $this->selesai("$jumlah grup baru. Periksa hak grup di Sistem, lalu tetapkan akun secara manual.");
    }
    private function aturan(string $aksi): void
    {
        global $sysconf;
        if ($aksi==='tipe') $this->simpanTipe();
        if ($aksi==='grup') $this->grup();
        if ($aksi==='jeda') {
            $n=filter_var(self::nilai($_POST,'menit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1440]]);
            if (!$n) throw new DomainException('Masukkan jeda mulai 1 sampai 1.440 menit.');
            $this->query("INSERT INTO setting(setting_name,setting_value) VALUES ('yspp_jeda',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[serialize($n)]);
            $this->log('Jeda kunjungan',"$n menit");
            $this->selesai("Jeda sekolah disimpan selama $n menit.");
        }
        echo '<section class="yp-box"><h2>Aturan peminjaman</h2><p>Untuk instalasi lama, buat hanya tipe yang belum ada. Nilai awal siswa 2 buku selama 7 hari, guru 5 buku selama 14 hari. Alumni ditangguhkan. Tidak ada denda harian uang pada tipe baru.</p>';
        $this->tabel(['Tipe','Batas buku','Hari pinjam','Denda per hari'],$this->rows("SELECT member_type_name,loan_limit,loan_periode,fine_each_day FROM mst_member_type ORDER BY member_type_name"));
        echo '<p>Ubah nilai di Keanggotaan → Tipe Keanggotaan. Cek juga Aturan Peminjaman di Sirkulasi karena aturan yang lebih khusus bisa berlaku.</p>';
        $this->form('tipe');
        echo '<button>Tambahkan tipe sekolah yang belum ada</button></form></section>
            <section class="yp-box"><h2>Hak pengguna</h2><p>Aktifkan plugin laporan dan usulan terlebih dahulu. Kepala Perpustakaan bisa membaca empat modul. Petugas Perpustakaan bisa mengelola buku, anggota dan sirkulasi serta membaca laporan. Admin mengatur sistem dan grup.</p>
            <p>Grup yang sudah ada dan penugasan akun tidak diubah. Tinjau izin gabungan setiap akun melalui Sistem.</p>';
        $this->form('grup');
        echo '<button>Buat grup yang belum ada</button></form></section>
            <section class="yp-box"><h2>Absensi</h2><p>Jika pembatasan kunjungan SLiMS aktif, batas yang lebih panjang berlaku untuk anggota.</p>';
        $this->form('jeda');
        echo '<label>Jeda per ID (menit)<input type="number" min="1" max="1440" required name="menit" value="'.(int)($sysconf['yspp_jeda'] ?? 15).'"></label>
            <button>Simpan jeda</button></form></section>
            <section class="yp-box"><h2>Cadangan otomatis</h2><p>Jadwal dan masa simpan diatur melalui berkas .env pada layanan cadangan. Cadangan manual tetap tersedia di menu Sistem. Periksa hasil pemulihan sebelum mengandalkan salinan.</p></section>';
    }
    private function aktivitas(): void
    {
        $s=self::nilai($_GET,'sumber');
        $q=self::nilai($_GET,'cari');
        $filter=[''=>'Semua','yspp_sekolah'=>'Portal sekolah','yspp_naik'=>'Perpindahan kelas','circulation'=>'Sirkulasi','membership'=>'Keanggotaan','bibliography'=>'Bibliografi'];
        if (!isset($filter[$s])) $s='';
        echo '<form method="get" class="yp-form"><input type="hidden" name="ys" value="aktivitas">
            <label>Sumber<select name="sumber">';
        foreach ($filter as $k=>$label) echo '<option value="'.$k.'"'.($k===$s?' selected':'').'>'.$label.'</option>';
        echo '</select></label><label>ID, aktivitas atau keterangan<input name="cari" value="'.self::h($q).'"></label><button>Cari riwayat</button></form>
            <p>Menampilkan paling banyak 200 catatan terbaru yang cocok dari log SLiMS. Pencarian ini tidak mengubah data.</p>';
        $r=$this->rows("SELECT log_date,log_type,id,log_location,sub_module,action,log_msg FROM system_log
            WHERE (?='' OR log_location=?) AND (?='' OR LOCATE(?,CONCAT_WS(' ',id,sub_module,action,log_msg))>0) ORDER BY log_id DESC LIMIT 200",[$s,$s,$q,$q]);
        $this->tabel(['Waktu','Jenis','Pelaku','Modul','Submodul atau ID','Aksi','Keterangan'],$r);
    }
    private function periksa(): void
    {
        $cek=[
            'Judul tanpa eksemplar'=>["SELECT b.biblio_id kode,b.title detail FROM biblio b LEFT JOIN item i ON i.biblio_id=b.biblio_id WHERE i.item_id IS NULL",'Bibliografi → Daftar Eksemplar'],
            'Eksemplar tanpa judul induk'=>["SELECT i.item_code,i.biblio_id FROM item i LEFT JOIN biblio b ON b.biblio_id=i.biblio_id WHERE b.biblio_id IS NULL",'Bibliografi → Daftar Eksemplar'],
            'Judul atau kode eksemplar kosong'=>["SELECT COALESCE(i.item_code,'—'),b.biblio_id FROM biblio b JOIN item i ON i.biblio_id=b.biblio_id WHERE COALESCE(TRIM(b.title),'')='' OR COALESCE(TRIM(i.item_code),'')=''",'Bibliografi'],
            'Kode eksemplar berulang'=>["SELECT TRIM(item_code),COUNT(*) FROM item GROUP BY TRIM(item_code) HAVING COUNT(*)>1",'Bibliografi'],
            'ID anggota kosong atau berulang'=>["SELECT TRIM(member_id) kode,COUNT(*) FROM member GROUP BY kode HAVING COUNT(*)>1 OR kode=''",'Keanggotaan'],
            'Anggota tanpa nama atau tipe valid'=>["SELECT m.member_id,m.member_name FROM member m LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id WHERE t.member_type_id IS NULL OR COALESCE(TRIM(m.member_name),'')=''",'Keanggotaan'],
            'Alumni belum ditangguhkan'=>["SELECT m.member_id,m.member_name FROM member m JOIN mst_member_type t ON t.member_type_id=m.member_type_id WHERE t.member_type_name='Alumni' AND m.is_pending=0",'Keanggotaan'],
            'Pinjaman aktif tanpa anggota atau buku'=>["SELECT l.loan_id,l.item_code FROM loan l LEFT JOIN member m ON l.member_id=m.member_id LEFT JOIN item i ON i.item_code=l.item_code WHERE l.is_return=0 AND (i.item_id IS NULL OR m.member_id IS NULL)",'Sirkulasi'],
            'Eksemplar dipinjam bersamaan'=>["SELECT item_code,COUNT(*) FROM loan WHERE is_return=0 GROUP BY item_code HAVING COUNT(*)>1",'Sirkulasi'],
            'Tanggal atau status pinjaman janggal'=>["SELECT loan_id,item_code FROM loan WHERE due_date<loan_date OR (is_return=1 AND (return_date IS NULL OR return_date<loan_date)) OR (is_return=0 AND (return_date IS NOT NULL OR is_lent<>1))",'Sirkulasi'],
            'Riwayat pinjaman tidak cocok'=>["SELECT l.loan_id,l.item_code FROM loan l LEFT JOIN loan_history h ON h.loan_id=l.loan_id WHERE h.loan_id IS NULL OR h.is_return<>l.is_return OR NOT (h.return_date<=>l.return_date) OR NOT (h.due_date<=>l.due_date)",'Sirkulasi'],
            'Barang pengganti tanpa anggota'=>["SELECT f.fines_id,f.member_id FROM fines f LEFT JOIN member m ON m.member_id=f.member_id WHERE f.description LIKE 'YSPP | Menunggu | %' AND m.member_id IS NULL",'Sirkulasi → Denda']
        ];
        echo '<p class="yp-note">Pemeriksaan hanya membaca data. Buka setiap hasil untuk melihat contoh. Periksa catatan fisik sebelum memperbaikinya melalui modul terkait.</p>';
        foreach ($cek as $judul=>[$sql,$mod]) {
            $n=$this->angka("SELECT COUNT(*) FROM ($sql) hasil");
            echo '<details class="yp-box"><summary>'.$judul.' · '.$n.'</summary><p>'.self::h($mod).' · maksimal 50 contoh</p>';
            $this->tabel(['Kode atau ID','Rincian'],$n?$this->rows($sql.' LIMIT 50'):[],'Tidak ada temuan untuk pemeriksaan ini.');
            echo '</details>';
        }
    }

    private const KOLOM=['id','nama','kelas','jenis_kelamin','tanggal_lahir','instansi'];
    private function bacaCSV(): array
    {
        $file=$_FILES['daftar'] ?? [];
        if (($file['error']??-1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) ||
            $file['size']>2097152 || strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='csv') {
            throw new DomainException('Pilih satu berkas CSV hingga 2 MB.');
        }
        $fp=fopen($file['tmp_name'],'rb');
        $pertama=preg_replace('/^\xEF\xBB\xBF/','',(string)fgets($fp));
        $sep=str_contains($pertama,';')?';':',';
        if (array_map('trim',str_getcsv($pertama,$sep,'"',''))!==self::KOLOM) throw new DomainException('Judul kolom tidak sesuai. Gunakan contoh CSV yang disediakan.');
        $rows=[];
        while (($row=fgetcsv($fp,0,$sep,'"',''))!==false) {
            if ($row===[null]) continue;
            if (count($rows)>=1000 || count($row)!==6 || !mb_check_encoding($row,'UTF-8') || str_contains(implode('',$row),"\0")) {
                throw new DomainException('Periksa data ke-'.(count($rows)+1).'. Pakai 6 kolom UTF-8 dan maksimal 1.000 data.');
            }
            $rows[]=array_map('trim',$row);
        }
        fclose($fp);
        if (!$rows) throw new DomainException('CSV masih kosong.');
        return $rows;
    }
    private function validasiCSV(array $rows): array
    {
        $tipe=array_column($this->rows('SELECT member_type_id,member_type_name,member_periode FROM mst_member_type'),null,'member_type_name');
        $seen=array_count_values(array_map('strtoupper',array_column($rows,0)));
        $sah=$lihat=[];
        foreach ($rows as $k=>[$id,$nama,$kelas,$jk,$lahir,$instansi]) {
            $masalah=[];
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,19}$/D',$id) || preg_match('/^\d+(\.\d+)?e[+-]?\d+$/iD',$id)) $masalah[]='Periksa ID sebagai teks';
            elseif ($seen[strtoupper($id)]>1) $masalah[]='ID ganda dalam CSV';
            elseif ($this->angka('SELECT COUNT(*) FROM member WHERE member_id=?',[$id])) $masalah[]='ID sudah terdaftar';
            if ($nama==='' || mb_strlen($nama)>100 || mb_strlen($instansi)>100) $masalah[]='Nama wajib, maksimal 100 karakter per isian';
            if (preg_match('/[<>\x00-\x1F]|^[=+@-]/u',$nama) || preg_match('/[<>\x00-\x1F]|^[=+@-]/u',$instansi)) $masalah[]='Periksa karakter nama atau instansi';
            if (!in_array($kelas,['Kelas 7','Kelas 8','Kelas 9','Guru'],true) || empty($tipe[$kelas]) || (int)$tipe[$kelas]['member_periode']<1) $masalah[]='Tipe atau masa berlaku tidak sesuai';
            if (!in_array($jk,['L','P'],true)) $masalah[]='Isi L atau P';
            $date=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$lahir) ? DateTimeImmutable::createFromFormat('!Y-m-d',$lahir) : false;
            if ($lahir!=='' && (!$date || $date->format('Y-m-d')!==$lahir || $lahir>=$this->hari || $lahir<'1900-01-01')) $masalah[]='Tanggal lahir tidak valid';
            if (!$masalah) {
                $akhir=date('Y-m-d',strtotime('+'.(int)$tipe[$kelas]['member_periode'].' days'));
                $sah[]=[$id,$nama,$tipe[$kelas]['member_type_id'],(int)($jk==='L'),$lahir?:null,$instansi,$this->hari,$this->hari,$akhir,$this->hari,$this->hari];
            }
            $lihat[]=[$k+1,$id,$nama,$kelas,$jk,$lahir,$instansi,$masalah?implode('. ',$masalah):'Siap'];
        }
        return [$sah,$lihat];
    }
    private function impor(string $aksi): void
    {
        if (self::nilai($_GET,'contoh')==='1') {
            ob_clean();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="contoh-anggota-sekolah.csv"');
            echo implode(',',self::KOLOM)."\r\n0000123,Siswa Contoh,Kelas 7,P,2013-03-20,Sekolah Contoh\r\n";
            exit;
        }
        if ($aksi==='simpan') {
            [$rows,$cek]=$this->ambil();
            TransaksiYspp::jalankan($this->db,function() use ($rows,$cek) {
                [$sah]=$this->validasiCSV($rows);
                if (!$sah || count($sah)!==count($rows) || $sah!==$cek) throw new DomainException('Data berubah setelah pratinjau. Periksa ulang CSV.');
                $blok=implode(',',array_fill(0,count($sah),'(?,?,?,?,?,?,?,?,?,?,?)'));
                try {
                    $this->query('INSERT INTO member(member_id,member_name,member_type_id,gender,birth_date,inst_name,member_since_date,register_date,expire_date,input_date,last_update) VALUES '.$blok,array_merge(...$sah));
                    $n=$this->db->affected_rows;
                    if ($n!==count($rows)) throw new RuntimeException('Jumlah belum sesuai');
                } catch (Throwable $e) {
                    $ada=0;
                    foreach ($rows as $row) $ada+=$this->angka('SELECT COUNT(*) FROM member WHERE member_id=?',[$row[0]]);
                    throw new DomainException("Impor berhenti. $ada ID dari pratinjau kini ada di database. Periksa sebelum mencoba lagi.");
                }
                $this->log('Impor CSV',"$n anggota baru");
            });
            $this->selesai(count($rows).' anggota baru ditambahkan. Atur kata sandi individual sebelum anggota masuk.');
        }
        echo '<section class="yp-box"><h2>Periksa sebelum mengimpor</h2>
            <p>Masukkan NIS atau NIP sebagai teks agar nol awal tetap ada. Pilih Kelas 7, Kelas 8, Kelas 9, atau Guru. Gunakan L atau P. Tanggal lahir boleh kosong atau berupa tahun-bulan-hari.</p>
            <p>Gunakan CSV UTF-8 dengan pemisah koma atau titik koma. Maksimal 2 MB dan 1.000 data. Hapus baris contoh sebelum digunakan. Data lama tidak ditimpa.</p>
            <a class="notAJAX" href="index.php?ys=impor&amp;contoh=1" download>Unduh contoh CSV</a>';
        $this->form('tinjau','','enctype="multipart/form-data"');
        echo '<label>CSV anggota<input type="file" name="daftar" accept=".csv,text/csv" required></label><button>Periksa CSV</button></form></section>';
        if ($aksi!=='tinjau') return;
        unset($_SESSION['ys_preview']['impor']);
        $rows=$this->bacaCSV();
        [$sah,$lihat]=$this->validasiCSV($rows);
        $n=count($sah);
        echo '<section class="yp-box"><h2>'.$n.' dari '.count($rows).' data siap</h2>';
        $this->tabel(['Data','ID','Nama','Tipe','L/P','Lahir','Instansi','Validasi'],$lihat);
        if ($n===count($rows)) {
            $this->form('simpan',$this->pratinjau([$rows,$sah]));
            echo '<button>Impor '.$n.' anggota baru</button></form>';
        } else {
            $this->pesan('Belum ada data disimpan. Perbaiki semua baris bermasalah lalu periksa ulang.',true);
        }
        echo '</section>';
    }
}
