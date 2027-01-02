<?php
# @Author: Waris Agung Widodo <user>
# @Date:   2018-01-23T11:32:46+07:00
# @Email:  ido.alit@gmail.com
# @Filename: _result-search.php
# @Last modified by:   user
# @Last modified time: 2018-01-26T16:53:58+07:00

$ysCount = (int)$engine->getNumRows();
$ysQuery = ['search'=>'search'];
foreach (['keywords','title','author','subject','isbn','issn','callnumber'] as $field) {
    if (isset($_GET[$field]) && is_string($_GET[$field])) $ysQuery[$field] = $_GET[$field];
}
$ysReset = 'index.php?' . htmlspecialchars(http_build_query($ysQuery), ENT_QUOTES, 'UTF-8');
$ysTerm = trim(strip_tags((string)($keywords ?? '')));
?>

<div class="result-search">
    <section id="section1 container-fluid">
        <header class="c-header">
            <div class="mask"></div>
          <?php
          // ----------------------------------------------------------------------
          // include navbar part
          // ----------------------------------------------------------------------
          include '_navbar.php'; ?>
        </header>
      <?php
      // ------------------------------------------------------------------------
      // include search form part
      // ------------------------------------------------------------------------
      include '_search-form.php'; ?>
    </section>

    <section class="container ys-results">
        <div class="row">
            <div class="col-md-3">
                <h1 class="ys-heading d-md-none"><?= $ysCount ?> hasil pencarian</h1>
                <details id="ys-filters">
                    <summary>Filter pencarian</summary>
                    <?= $engine->getFilter($opac, true) ?>
                    <a class="btn btn-outline-primary ys-clear" href="<?= $ysReset ?>">Hapus filter</a>
                </details>
            </div>
            <div class="col-md-9">
                <div class="ys-toolbar">
                    <h1 class="d-none d-md-block search-found-info"><?= $ysCount ?> hasil pencarian
                      <?php if ($ysTerm !== ''): ?><span class="search-keyword-info"><?= $ysEsc($ysTerm) ?></span><?php endif; ?>
                    </h1>
                    <div class="form-inline ys-sort">
                        <label class="mr-2 font-weight-bold" for="search-order">Urutkan</label>
                        <select class="custom-select custom-select-sm" id="search-order" aria-label="Urutan hasil"><?= $sort_select ?></select>
                        <form class="ml-2" method="POST" action="index.php?<?= htmlspecialchars(http_build_query(array_diff_key($_GET, ['csrf_token'=>true])), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($opac->getCsrf(), ENT_QUOTES, 'UTF-8') ?>"/>
                            <?php if (($_SESSION['LIST_VIEW'] ?? 'list') === 'list'): ?>
                                <input type="hidden" name="view" value="grid" />
                                <button type="submit" aria-label="Ubah tampilan ke kisi" class="btn btn-sm btn-outline-secondary items-center flex py-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-grid" viewBox="0 0 16 16">
                                        <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3zM2.5 2a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3zm6.5.5A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5v-3zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3zM1 10.5A1.5 1.5 0 0 1 2.5 9h3A1.5 1.5 0 0 1 7 10.5v3A1.5 1.5 0 0 1 5.5 15h-3A1.5 1.5 0 0 1 1 13.5v-3zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3zm6.5.5A1.5 1.5 0 0 1 10.5 9h3a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 9 13.5v-3zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3z"/>
                                    </svg>
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="view" value="list" />
                                <button type="submit" aria-label="Ubah tampilan ke daftar" class="btn btn-sm btn-outline-secondary items-center flex py-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-view-list" viewBox="0 0 16 16">
                                        <path d="M3 4.5h10a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2zm0 1a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1H3zM1 2a.5.5 0 0 1 .5-.5h13a.5.5 0 0 1 0 1h-13A.5.5 0 0 1 1 2zm0 12a.5.5 0 0 1 .5-.5h13a.5.5 0 0 1 0 1h-13A.5.5 0 0 1 1 14z"/>
                                    </svg>
                                </button>
                            <?php endif; ?>
                            </form>
                    </div>
                </div>
                <div class="wrapper">
                    <?php
                    if (ENVIRONMENT === 'development' && !empty($engine->getError())) {
                        echo '<div class="alert alert-danger">' . $ysEsc($engine->getError()) . '</div>';
                    }
                    if (!$ysCount || trim(strip_tags($main_content)) === ''): ?>
                        <div class="ys-empty" role="status">
                            <h2>Data kosong.</h2>
                            <p>Coba kata kunci yang lebih singkat atau hapus filter pencarian.</p>
                            <button class="btn btn-primary" type="button" id="ys-edit">Ubah pencarian</button>
                            <a class="btn btn-outline-primary ys-clear" href="<?= $ysReset ?>">Hapus filter</a>
                        </div>
                    <?php else: ?>
                        <?= $main_content ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>
<?php if(($_SESSION['LIST_VIEW'] ?? 'list') === 'grid'): ?>
    <script>
        // This code modified from: https://www.seancdavis.com/posts/wait-until-all-images-loaded/
        $(document).ready(function () {
            // Images loaded is zero because we're going to process a new set of images.
            let imagesLoaded = 0;
            // Total images is still the total number of <img> elements on the page.
            let totalImages = $(".grid-item .img-thumbnail").length;

            // Step through each image in the DOM, clone it, attach an onload event
            // listener, then set its source to the source of the original image. When
            // that new image has loaded, fire the imageLoaded() callback.
            $(".grid-item .img-thumbnail").each(function (idx, img) {
                $("<img>").on("load", imageLoaded).attr("src", $(img).attr("src"));
            });

            // Do exactly as we had before -- increment the loaded count and if all are
            // loaded, call the allImagesLoaded() function.
            function imageLoaded() {
                imagesLoaded++;
                if (imagesLoaded == totalImages) {
                allImagesLoaded();
                }
            }

            function allImagesLoaded() {
                $('.biblioResult').addClass('row').masonry({ itemSelector: '.grid-item', columnWidth: '.grid-item' })
                $('.dropdown-toggle').dropdown()
            }
        });
    </script>
<?php endif; ?>