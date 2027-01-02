<?php
defined('INDEX_AUTH') or exit;
trait LayananSekolah
{
    private function json(array $data): never
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function absensi(string $aksi): void
    {
        global $sysconf;
        $opac = new \SLiMS\Opac([], $sysconf, $this->db);
        $v = new \SLiMS\Visitor($sysconf['allowed_counter_ip'],(string)$sysconf['time_visitor_limitation'],$opac);
        if ($sysconf['enable_counter_by_ip'] && !$v->accessCheck()->isAccessAllow()) {
            throw new DomainException('Pencatatan kunjungan tidak diizinkan dari jaringan ini.');
        }
        if ($aksi==='pindai') {
            $id=self::nilai($_POST,'id');
            $m = $id!=='' && mb_strlen($id)<=20 ? $this->anggota($id) : null;
            if (!$m) $this->json(['galat'=>'ID tidak ditemukan. Periksa kartu atau ketik ulang.']);
            $_POST['institution']='';
            $_POST['visitKind']='member';
            unset($_GET['room']);
            $v->record($m['member_id']);
            if (!$v->getResult() || !$v->isMember()) $this->json(['galat'=>'Belum tercatat. Coba lagi.']);
            $foto=(string)$m['member_image'];
            if (!preg_match('/^[\w.-]+\.(jpg|jpeg|png|gif|webp)$/iD',$foto) || !is_file(IMGBS.'persons/'.$foto)) $foto='person.png';
            $lama=$v->isAlreadyCheckIn();
            $waktu=$this->rows('SELECT checkin_date FROM visitor_count WHERE member_id=? ORDER BY checkin_date DESC LIMIT 1',[$m['member_id']])[0]['checkin_date'] ?? '';
            $pesan=$lama?'Sudah tercatat. Kunjungan tidak dihitung dua kali.':'Kunjungan tercatat.';
            if ($m['is_pending'] || $m['expire_date']<$this->hari) $pesan.=' Status anggota perlu diperiksa.';
            $this->json(['pesan'=>$pesan,'lama'=>$lama,'nama'=>$m['member_name'],'kelas'=>$m['tipe'] ?? 'Tanpa tipe',
                'waktu'=>$waktu,'foto'=>SWB.'images/persons/'.rawurlencode($foto)]);
        }
        $jeda=max((int)($sysconf['yspp_jeda'] ?? 15),$sysconf['enable_visitor_limitation']?(int)$sysconf['time_visitor_limitation']:0);
        echo '<div class="yp-box" id="yp-kios"><h2>Selamat datang di perpustakaan</h2>
            <p>Pindai kartu dengan pembaca barcode atau ketik ID lalu tekan Enter.</p>';
        $this->form('pindai','','id="yp-scan" autocomplete="off"');
        echo '<label>NIS, NIP, atau ID anggota<input required autofocus name="id" maxlength="20" spellcheck="false" autocapitalize="none"></label>
            <button>Catat kunjungan</button></form>
            <div id="yp-hasil" role="status" aria-live="polite" aria-atomic="true">Siap memindai</div>
            <small>Jeda pencatatan ulang '.$jeda.' menit per anggota. Hasil hilang setelah 5 detik.</small>
            <button id="yp-full" type="button">Layar penuh</button></div>
            <p class="yp-note">Khusus meja petugas. Jangan tinggalkan sesi admin tanpa pengawasan. Untuk pemakaian mandiri gunakan buku tamu publik.</p>';
    }

    private function koleksi(): void
    {
        echo '<div class="yp-grid">';
        foreach (['MIS'=>['Hilang','search'],'R'=>['Dalam perbaikan','wrench']] as $kode=>[$nama,$ikon]) {
            $this->kartu($nama,$this->angka('SELECT COUNT(*) FROM item WHERE item_status_id=?',[$kode]),'Status '.$kode.' saat ini',$ikon);
        }
        if ($this->izin('telat')) {
            foreach (['Menunggu','Diterima'] as $status) {
                $this->kartu('Pengganti '.strtolower($status),$this->angka('SELECT COUNT(*) FROM fines WHERE description LIKE ?',["YSPP | $status | Buku | %"]),'Catatan buku sepanjang waktu','book');
            }
        }
        echo '</div><section class="yp-box"><h2>Buku yang perlu ditindaklanjuti</h2>
            <p>Status hilang dan perbaikan berasal dari eksemplar. Penerimaan pengganti merupakan riwayat terpisah. Angkanya bisa tumpang tindih.</p>';
        $this->tabel(['Kode','Judul','Status'],$this->rows("SELECT i.item_code,COALESCE(b.title,'Tanpa judul'), IF(i.item_status_id='MIS','Hilang','Dalam perbaikan') status FROM item i LEFT JOIN biblio b ON b.biblio_id=i.biblio_id WHERE i.item_status_id IN ('MIS','R') ORDER BY i.item_code"));
        echo '</section>';
    }
    private function filterTipe(): string
    {
        $tipe=self::nilai($_GET,'tipe');
        $opsi=$this->rows('SELECT member_type_id,member_type_name FROM mst_member_type ORDER BY member_type_name');
        echo '<form class="yp-form" action="index.php" method="get"><input type="hidden" name="ys" value="terlambat">
            <label>Kelas atau tipe<select name="tipe"><option value="">Semua kelas</option>';
        foreach ($opsi as $o) {
            $id=(int)$o['member_type_id'];
            echo '<option value="'.$id.'"'.($tipe===(string)$id?' selected':'').'>'.self::h($o['member_type_name']).'</option>';
        }
        echo '</select></label><button>Terapkan</button></form>';
        if ($tipe!=='' && !in_array($tipe,array_map('strval',array_column($opsi,'member_type_id')),true)) throw new DomainException('Pilih kelas yang tersedia.');
        return $tipe;
    }
    private function terlambat(): void
    {
        $tipe=$this->filterTipe();
        $data=$this->rows("SELECT COALESCE(t.member_type_name,'Tanpa tipe') kelas,l.member_id,m.member_name,l.item_code,b.title,l.due_date,DATEDIFF(?,l.due_date) hari
            FROM loan l LEFT JOIN member m ON m.member_id=l.member_id LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id
            LEFT JOIN item i ON i.item_code=l.item_code LEFT JOIN biblio b ON b.biblio_id=i.biblio_id
            WHERE l.is_return=0 AND l.due_date<? AND (?='' OR t.member_type_id=?) ORDER BY kelas,hari DESC,l.item_code",[$this->hari,$this->hari,$tipe,$tipe]);
        echo '<section class="yp-box"><h2>'.count($data).' eksemplar terlambat</h2><p>Kelas anggota saat ini. Jatuh tempo hari ini belum dihitung terlambat.</p>';
        foreach (array_count_values(array_column($data,'kelas')) as $k=>$j) echo '<span class="yp-note" style="display:inline-block">'.self::h($k).' · '.$j.'</span> ';
        $this->tabel(['Kelas','ID','Nama','Kode','Judul','Jatuh tempo','Hari terlambat'],$data,'Tidak ada keterlambatan untuk pilihan ini.');
        echo '</section>';
    }
    private function anggota(string $id): ?array
    {
        return $this->rows("SELECT m.member_id,m.member_name,m.member_image,m.member_type_id,m.is_pending,m.expire_date,t.member_type_name tipe
            FROM member m LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id WHERE m.member_id=?",[$id])[0] ?? null;
    }
    private function kewajiban(string $id): array
    {
        $t=[];
        $n=$this->angka('SELECT COUNT(*) FROM loan WHERE member_id=? AND is_return=0',[$id]);
        if ($n) $t[]="$n pinjaman aktif";
        $n=$this->angka("SELECT COUNT(*) FROM fines WHERE member_id=? AND description LIKE 'YSPP | Menunggu | %'",[$id]);
        if ($n) $t[]="$n pengganti belum diterima";
        if ($this->angka('SELECT SUM(COALESCE(debet,0)-COALESCE(credit,0)) FROM fines WHERE member_id=?',[$id])>0) $t[]='saldo denda belum selesai';
        return $t;
    }

    private function surat(string $aksi): void
    {
        global $sysconf;
        if ($aksi==='pdf') {
            [$id,$nama,$tipe]=$this->ambil();
            $m=TransaksiYspp::jalankan($this->db,function() use ($id,$nama,$tipe) {
                $m=$this->anggota($id);
                if (!$m || $m['member_name']!==$nama || $m['tipe']!==$tipe || $this->kewajiban($id)) {
                    throw new DomainException('Data atau kewajiban berubah. Periksa anggota sekali lagi.');
                }
                return $m;
            });
            $waktu=date('Y-m-d H:i:s');
            $ref='BP-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $pdf=new \Mpdf\Mpdf(['tempDir'=>sys_get_temp_dir().'/yspp-surat','default_font'=>'dejavusans','format'=>'A4','margin_left'=>24,'margin_right'=>24]);
            $pdf->SetTitle('Surat Bebas Pustaka');
            $pdf->WriteHTML('<div style="color:#142b45;font-size:11pt;line-height:1.65"><h2>'.self::h($sysconf['library_name']).'</h2><hr>
              <h1 style="text-align:center;font-size:18pt">Surat Bebas Pustaka</h1>
              <p style="text-align:center">Referensi '.$ref.'</p><p>Petugas perpustakaan menerangkan bahwa anggota berikut telah menyelesaikan kewajiban yang tercatat di sistem.</p>
              <p>Nama &nbsp; <b>'.self::h($nama).'</b><br>ID anggota &nbsp; '.self::h($id).'<br>Kelas atau tipe &nbsp; '.self::h($tipe).'</p>
              <p>Pada pemeriksaan tanggal '.$waktu.' WIB tidak ada pinjaman aktif, barang pengganti yang masih ditunggu, atau tunggakan denda.</p>
              <p>Surat ini berlaku setelah diverifikasi dan ditandatangani petugas yang berwenang.</p><br>
              <p style="text-align:right">Palembang, '.$this->tanggal().'<br>Petugas perpustakaan<br><br><br><br>____________________________</p></div>');
            $bytes=$pdf->Output('','S');
            $this->log('Bebas pustaka','PDF dibuat · '.$ref,$id);
            ob_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="'.$ref.'.pdf"');
            echo $bytes;
            exit;
        }
        $id=self::nilai($_POST,'id');
        $this->form('cek');
        echo '<label>ID anggota<input name="id" maxlength="20" required value="'.self::h($id).'"></label><button>Periksa kewajiban</button></form>';
        if ($aksi!=='cek') return;
        $m=$this->anggota($id);
        if (!$m) throw new DomainException('ID anggota tidak ditemukan.');
        $t=$this->kewajiban($m['member_id']);
        echo '<div class="yp-box"><h2>'.self::h($m['member_name']).' · '.self::h($m['tipe']).'</h2>';
        if ($t) {
            $this->pesan('Belum bebas pustaka. '.implode(', ',$t).'.',true);
        } else {
            $this->pesan('Tidak ada kewajiban yang tertunda. Surat harus ditandatangani petugas.');
            $this->form('pdf',$this->pratinjau([$m['member_id'],$m['member_name'],$m['tipe']]));
            echo '<button>Unduh surat PDF</button></form>';
        }
        echo '</div>';
    }
    private const NAIK=['Kelas 7'=>'Kelas 8','Kelas 8'=>'Kelas 9','Kelas 9'=>'Alumni'];
    private function tipe(string $nama): array
    {
        $tipe=$this->rows("SELECT member_type_id,member_periode,member_type_name FROM mst_member_type WHERE member_type_name=?",[$nama]);
        if (count($tipe)!==1 || $tipe[0]['member_type_name']!==$nama) {
            throw new DomainException('Pastikan ada tepat satu tipe '.$nama.' di Keanggotaan. Admin dapat menyiapkan tipe di Pengaturan sekolah.');
        }
        return $tipe[0];
    }
    private function kelompok(string $asal,string $kecuali): array
    {
        if (!isset(self::NAIK[$asal])) throw new DomainException('Pilih kelas asal.');
        $sebelum=$this->tipe($asal);
        $akhir=self::NAIK[$asal];
        $tujuan=$this->tipe($akhir);
        $lewati=preg_split('/[\s,;]+/u',$kecuali,-1,PREG_SPLIT_NO_EMPTY);
        $rows=$this->rows("SELECT m.member_id,m.member_name,m.is_pending,m.expire_date,
                EXISTS (SELECT 1 FROM system_log g WHERE g.log_location='yspp_naik' AND g.sub_module=m.member_id AND g.log_msg LIKE ?) pindah
                FROM member m WHERE m.member_type_id=? ORDER BY m.member_id",[$this->tahun.' %',$sebelum['member_type_id']]);
        $beda=array_diff($lewati,array_column($rows,'member_id'));
        if ($beda) throw new DomainException('ID pengecualian tidak ada di kelas ini. Periksa '.implode(', ',array_slice($beda,0,4)).'.');
        $daftar=$siap=[];
        foreach ($rows as $row) {
            $id=$row['member_id'];
            $alasan=match(true) {
                in_array($id,$lewati,true)=>'Dikecualikan',
                (bool)$row['pindah']=>'Sudah dipindah tahun ini',
                $akhir==='Alumni'=>implode(', ',$this->kewajiban($id)),
                default=>''
            };
            $daftar[]=[$id,$row['member_name'],$row['expire_date'],$row['is_pending']?'Ditangguhkan':'Tetap',$alasan?:'Siap ke '.$akhir];
            if (!$alasan) $siap[]=$id;
        }
        return [$sebelum['member_type_id'],$tujuan['member_type_id'],$daftar,$siap];
    }

    private function kelas(string $aksi): void
    {
        $asal=self::nilai($_POST,'asal','Kelas 9');
        $kecuali=self::nilai($_POST,'kecuali');
        if ($aksi==='proses') {
            [$asal,$kecuali,$cek]=$this->ambil();
            $jumlah=0;
            try {
                TransaksiYspp::jalankan($this->db,function() use ($asal,$kecuali,$cek,&$jumlah) {
                    $data=$this->kelompok($asal,$kecuali);
                    if ($data!==$cek || !$data[3]) throw new DomainException('Ada perubahan pada kelas ini. Tinjau lagi sebelum menyimpan.');
                    [$dari,$ke,,$ids]=$data;
                    $akhir=self::NAIK[$asal];
                    foreach ($ids as $id) {
                        $batas=$this->angka('SELECT COALESCE(MAX(visitor_id),0) FROM visitor_count');
                        $this->query("UPDATE member SET member_type_id=?, is_pending=IF(?='Alumni',1,is_pending),last_update=?
                            WHERE member_id=? AND member_type_id=?",[$ke,$akhir,$this->hari,$id,$dari]);
                        if ($this->db->affected_rows!==1) throw new RuntimeException('Kelas berubah');
                        $jumlah++;
                        $this->log($asal,$this->tahun.' · '.$asal.' → '.$akhir.' · kunjungan sampai #'.$batas,$id,'yspp_naik');
                    }
                });
            } catch (DomainException $e) {
                throw $e;
            } catch (Throwable $e) {
                throw new DomainException("Terhenti sesudah $jumlah perubahan. Periksa daftar kelas dan riwayat aktivitas sebelum mengulang.");
            }
            $this->selesai($jumlah.' anggota dipindah ke '.self::NAIK[$asal].'.');
        }
        echo '<section class="yp-box"><h2>Tahun ajaran '.$this->tahun.'</h2><p>Proses kelas 9 dahulu, lalu 8 dan 7. Tahun berganti 1 Juli. Setiap ID hanya boleh naik sekali per tahun melalui menu ini.</p>
              <p>Anggota yang lulus ditangguhkan dan diarsipkan tanpa menghapus riwayat. Kewajiban harus selesai sebelum lulus. Masa berlaku tidak diperpanjang otomatis.</p>';
        $this->form('tinjau');
        echo '<label>Perpindahan<select name="asal">';
        foreach (array_reverse(self::NAIK,true) as $s=>$t) echo '<option value="'.$s.'"'.($asal===$s?' selected':'').'>'.$s.' → '.$t.'</option>';
        echo '</select></label><label>ID yang dilewati (pisahkan dengan koma)<input name="kecuali" value="'.self::h($kecuali).'"></label>
            <button>Tinjau kelas</button></form></section>';
        if ($aksi!=='tinjau') return;
        $data=$this->kelompok($asal,$kecuali);
        $jumlah=count($data[3]);
        echo '<section class="yp-box"><h2>'.$jumlah.' dari '.count($data[2]).' anggota siap dipindah</h2>';
        $this->tabel(['ID','Nama','Berlaku sampai','Penangguhan awal','Tindakan'],$data[2]);
        if ($jumlah) {
            $this->form('proses',$this->pratinjau([$asal,$kecuali,$data]));
            echo '<button>Konfirmasi pemindahan '.$jumlah.' anggota ke '.self::NAIK[$asal].'</button></form>';
        }
        echo '</section>';
    }

    private function alumni(): void
    {
        $q=self::nilai($_GET,'cari');
        echo '<form class="yp-form" method="get"><input type="hidden" name="ys" value="alumni"><label>ID atau nama alumni<input name="cari" value="'.self::h($q).'"></label><button>Cari alumni</button></form>';
        $r=$this->rows("SELECT m.member_id,m.member_name,IF(m.is_pending,'Ditangguhkan','Periksa status'),
            (SELECT MAX(g.log_date) FROM system_log g WHERE g.sub_module=m.member_id AND g.log_location='yspp_naik' AND g.action='Kelas 9') lulus
            FROM member m JOIN mst_member_type t ON t.member_type_id=m.member_type_id WHERE t.member_type_name='Alumni'
            AND (LOCATE(?,m.member_id)>0 OR LOCATE(?,m.member_name)>0) ORDER BY lulus DESC,m.member_name",[$q,$q]);
        $this->tabel(['ID','Nama','Status','Waktu arsip melalui portal'],$r,'Belum ada alumni yang sesuai.');
    }
}
