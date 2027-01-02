<?php
defined('INDEX_AUTH') or exit;
// Hanya kartu milik pemegang sesi anggota. Tidak ada ID dari URL.
if (!isset($_SESSION['mid']) || (string)$_SESSION['mid']==='') return;
$ysCard = $dbs->execute_query('SELECT m.member_id,m.member_name,m.expire_date,m.is_pending,t.member_type_name FROM member m LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id WHERE m.member_id=?',[$_SESSION['mid']])->fetch_assoc();
if (!$ysCard) return;
$ysH = static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
$ysId = $ysCard['member_id'];
?>
<details class="ys-card-digital">
    <summary>Kartu digital saya</summary>
    <div>
        <strong><?= $ysH($ysCard['member_name']) ?></strong>
        <p><?= $ysH($ysCard['member_type_name']) ?> · <?= $ysCard['is_pending'] ? 'Ditangguhkan' :
            ($ysCard['expire_date']<date('Y-m-d')?'Sudah kedaluwarsa':'Berlaku sampai '.$ysH($ysCard['expire_date'])) ?></p>
        <?php if (preg_match('/^[\x20-\x7E]{1,20}$/D',$ysId)):
            $ysBars = (new \Mpdf\Barcode\Code128($ysId,'B'))->getData();
            $ysX=12; ?>
            <svg xmlns="http://www.w3.org/2000/svg" aria-label="Barcode anggota <?= $ysH($ysId) ?>" role="img"
                 viewBox="0 0 <?= (int)$ysBars['maxw']+24 ?> 56" preserveAspectRatio="none" shape-rendering="crispEdges">
                <rect width="100%" height="100%" fill="white"/>
                <?php foreach ($ysBars['bcode'] as $ysBar):
                    if ($ysBar['t'] && $ysBar['w']>0): ?>
                        <rect x="<?= $ysX ?>" y="3" width="<?= (int)$ysBar['w'] ?>" height="50" fill="#000"/>
                    <?php endif;
                    $ysX+=(int)$ysBar['w'];
                endforeach; ?>
            </svg>
        <?php else: ?><p>Perlihatkan nomor kepada petugas untuk diketik.</p><?php endif; ?>
        <b><?= $ysH($ysId) ?></b>
        <p>Tunjukkan hanya kepada petugas. Tutup kartu setelah dipindai.</p>
    </div>
</details>
