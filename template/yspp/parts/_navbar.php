<?php
# @Author: Waris Agung Widodo <user>
# @Date:   2018-01-25T10:25:29+07:00
# @Email:  ido.alit@gmail.com
# @Filename: _navbar.php
# @Last modified by:   user
# @Last modified time: 2018-01-25T10:29:27+07:00

$main_menus = [
  'home' => ['text' => 'Beranda', 'url' => 'index.php'],
  'visitor' => ['text' => 'Buku Tamu', 'url' => 'index.php?p=visitor'],
  'login' => ['text' => 'Masuk Petugas', 'url' => 'index.php?p=login'],
  'usulan_buku' => ['text' => 'Usulan Buku', 'url' => 'index.php?p=usulan_buku'],
  'libinfo' => ['text' => 'Informasi', 'url' => 'index.php?p=libinfo'],
  'news' => ['text' => 'Berita', 'url' => 'index.php?p=news'],
  'help' => ['text' => 'Bantuan', 'url' => 'index.php?p=help'],
  'librarian' => ['text' => 'Pustakawan', 'url' => 'index.php?p=librarian'],
];
?>
<nav class="navbar navbar-expand-xl navbar-dark bg-transparent">
    <a class="navbar-brand inline-flex items-center" href="index.php">
        <?php
        if(isset($sysconf['logo_image']) && $sysconf['logo_image'] != '' && $imagesDisk->isExists($path = 'default/'.$sysconf['logo_image'])){
            echo '<img alt="" class="h-10 w-15" src="'.SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $ysEsc($path).'&amp;width=350">';
        }
        elseif (file_exists(__DIR__ . '/../assets/images/logo.png')) {
            echo '<img alt="" class="h-8 w-8" src="'.assets('images/logo.png').'">';
        } else {
        ?>
        <svg viewBox="0 0 50 48" class="ys-logo" width="42" height="42" aria-hidden="true"><circle fill="#f7ae35" cx="25" cy="10" r="7"/><path fill="#1E40AF" d="M1 13q15 1 22 10v22Q15 37 1 37zM49 13q-15 1-22 10v22q8-8 22-8z"/><path fill="#4793ef" d="M6 6q13 3 17 14Q14 13 6 13zm38 0q-13 3-17 14 9-7 17-7z"/><path stroke="white" stroke-width="2.5" fill="none" d="M6 24q8 1 13 6m12 0q5-5 13-6"/></svg>
        <?php } ?>
        <div class="inline-flex flex-col leading-tight ml-2">
            <h1 class="text-lg m-0 p-0"><?= htmlspecialchars((string)$sysconf['library_name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if ($sysconf['template']['classic_library_subname']) : ?>
            <h2 class="text-sm lead m-0 p-0"><?= htmlspecialchars((string)$sysconf['library_subname'], ENT_QUOTES, 'UTF-8') ?></h2>
            <?php endif; ?>
        </div>
    </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Buka atau tutup menu">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ml-auto">
          <?php
          foreach ($main_menus as $key => $main_menu) {
            $active = '';
            if (isset($_GET['p'])) {
              if ($key === $_GET['p']) $active = 'active';
            } elseif ($key === 'home') {
              $active = 'active';
            }
            $menu_str = <<<HTML
<li class="nav-item {$active}">
    <a class="nav-link" href="{$main_menu['url']}">{$main_menu['text']}</a>
</li>
HTML;
            echo $menu_str;
          }
          ?>
          <?php
          $menu_member_active = isset($_GET['p']) && $_GET['p'] === 'member' ? 'active' : '';
          if ($is_login) {
            ?>
              <li class="nav-item <?= $menu_member_active; ?>">
                  <a class="nav-link" aria-label="Keranjang buku" href="index.php?p=member&amp;sec=title_basket">
                      <i class="fas fa-shopping-basket"></i>
                    <?php
                    $count_basket = count($_SESSION['m_mark_biblio']);
                    ?>
                      <sup id="count-basket" class="badge badge-primary"><?php echo $count_basket; ?></sup>
                  </a>
              </li>
              <li class="nav-item dropdown <?= $menu_member_active; ?>">
                  <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown"
                     aria-haspopup="true" aria-expanded="false">
                      <img class="w-6 h-6 rounded-full ml-2 mr-2"
                           src="<?= $ysEsc($member_image_path) ?>"
                           alt="">
                    <?= htmlspecialchars((string)$_SESSION['m_name'], ENT_QUOTES, 'UTF-8') ?>
                  </a>
                  <div class="dropdown-menu dropdown-menu-right">
                      <a class="dropdown-item" href="index.php?p=member"><i class="fas fa-user-circle mr-3"></i> <?= __('Profile');?></a>
                      <div class="dropdown-divider"></div>
                      <a class="dropdown-item" href="index.php?p=member&sec=bookmark"><i class="fas fa-bookmark mr-3"></i> <?= __('Bookmark');?></a>
                      <div class="dropdown-divider"></div>
                      <a class="dropdown-item" href="index.php?p=member&logout=1"><i class="fas fa-sign-out-alt mr-3"></i> <?= __('Logout'); ?></a>
                  </div>
              </li>
          <?php } else { ?>
              <li class="nav-item <?= $menu_member_active; ?>">
                  <a class="nav-link" href="index.php?p=member"><?= 'Akun Saya' ?></a>
              </li>
          <?php } ?>
            <li class="nav-item dropdown">
              <?php
              $langstr = '';
              $current_lang = '';
              $select_lang = $ysLocale;
              // require_once(LANG . 'localisation.php');
              foreach ($available_languages??[] AS $lang_index) {
                $selected = null;
                $lang_code = $lang_index[0];
                $lang_name = $lang_index[1];
                $code_arr = explode('_', $lang_code);
                $code_flag = strtolower($code_arr[1]);
                if ($lang_code == $select_lang) {
                  $current_lang = [
                    'name' => $lang_name,
                    'code' => $code_flag
                  ];
                }
                $lang_name = $ysEsc($lang_name);
                $lang_code = rawurlencode($lang_code);
                $code_flag = $ysEsc($code_flag);
                $langstr .= <<<HTML
    <a class="dropdown-item" href="index.php?select_lang={$lang_code}">
        <span class="flag-icon flag-icon-{$code_flag} mr-2" style="border-radius: 2px;"></span> {$lang_name}
    </a>
HTML;
              }
              ?>
                <button aria-label="Pilih bahasa" class="nav-link dropdown-toggle cursor-pointer" type="button" id="languageMenuButton"
                   data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="flag-icon flag-icon-<?= htmlspecialchars((string)($current_lang['code'] ?? 'id'), ENT_QUOTES, 'UTF-8') ?>" style="border-radius: 2px;"></span>
                </button>
                <div class="dropdown-menu bg-grey-lighter dropdown-menu-lg-right" aria-labelledby="languageMenuButton">
                    <h6 class="dropdown-header"><?= __('Select Language'); ?> : </h6>
                  <?= $langstr; ?>
                </div>
            </li>
        </ul>
    </div>
</nav>
