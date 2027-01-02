<?php
# @Author: Waris Agung Widodo <user>
# @Date:   2018-01-23T11:27:04+07:00
# @Email:  ido.alit@gmail.com
# @Filename: _home.php
# @Last modified by:   user
# @Last modified time: 2018-01-26T18:43:45+07:00

?>

<section id="section1 container-fluid">
    <header class="c-header ys-home">
        <div class="mask"></div>
      <?php
      // ------------------------------------------------------------------------
      // include navbar
      // ------------------------------------------------------------------------
      include '_navbar.php'; ?>
    <h2 class="ys-heading">Mau baca apa <em>hari ini?</em></h2>
    </header>
  <?php
  // --------------------------------------------------------------------------
  // include search form part
  // --------------------------------------------------------------------------
  include '_search-form.php'; ?>
</section>

<div id="slims-home" v-pre>
<div class="container yspp">
  <nav class="yspp-aksi" aria-label="Jalan pintas">
    <a href="index.php?search=search">Jelajahi Buku</a>
    <a href="index.php?p=visitor">Buku Tamu</a>
    <a href="index.php?p=login">Masuk Petugas</a>
    <a href="index.php?p=usulan_buku">Usulkan Buku</a>
    <a href="index.php?p=member">Pinjaman Saya</a>
  </nav>
  <h2>Buku Terbaru</h2>
  <?php
  $q = \SLiMS\DB::getInstance()->prepare(
      'SELECT b.biblio_id, b.title, b.image, COUNT(i.item_id) total,
          SUM(CASE WHEN i.item_id IS NOT NULL AND COALESCE(s.no_loan,0)=0
          AND m.location_id IS NOT NULL AND LOWER(TRIM(c.coll_type_name)) NOT IN (\'reference\',\'referensi\')
          AND NOT EXISTS (SELECT 1 FROM loan l WHERE l.item_code=i.item_code AND l.is_return=0 AND l.is_lent=1)
          THEN 1 ELSE 0 END) ada
       FROM biblio b LEFT JOIN item i ON i.biblio_id=b.biblio_id
       LEFT JOIN mst_item_status s ON s.item_status_id=i.item_status_id
       LEFT JOIN mst_location m ON m.location_id=i.location_id
       LEFT JOIN mst_coll_type c ON c.coll_type_id=i.coll_type_id
       WHERE b.opac_hide=0 GROUP BY b.biblio_id,b.title,b.image,b.input_date
       ORDER BY b.input_date DESC,b.biblio_id DESC LIMIT 12'
  );
  $q->execute();
  $books = $q->fetchAll(\PDO::FETCH_ASSOC);
  $e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
  <?php if (!$books) : ?><p>Belum ada buku di katalog.</p><?php endif; ?>
  <div class="yspp-rak">
  <?php foreach ($books as $b) : ?>
    <a href="index.php?p=show_detail&id=<?= (int)$b['biblio_id'] ?>">
      <?php if ($b['image']) : ?><img loading="lazy" alt="" src="images/docs/<?= $e(rawurlencode($b['image'])) ?>"><?php else : ?><span class="kosong" aria-hidden="true"><?= $e($b['title']) ?></span><?php endif; ?>
      <strong><?= $e($b['title']) ?></strong>
      <small><?= $b['ada'] > 0 ? '&#10003; Tersedia' : ($b['total'] ? 'Belum bisa dipinjam' : 'Belum ada eksemplar') ?></small>
    </a>
  <?php endforeach; ?>
  </div>
</div>
</div>
