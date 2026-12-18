<?php
// Gerekli: $siteName, $waNum  (çağıran sayfa tanımlar)
$navHome = ($navHome ?? '');  // '' = aynı sayfa (anchor), '/' = ana sayfaya git
?>
<nav class="nav" id="nav">
  <div class="wrap nav-in">
    <a href="/" class="brand" aria-label="<?= e($siteName) ?>"><img src="/img/logo-dark.png?v=<?= ASSET_VER ?>" alt="<?= e($siteName) ?>"></a>
    <div class="nav-right">
      <button class="nav-toggle" id="navToggle" aria-label="Menü"><span></span><span></span><span></span></button>
      <div class="nav-links" id="navLinks">
        <div class="nav-dd" id="navDd">
          <button type="button" class="nav-dd-t" id="navDdT" aria-haspopup="true" aria-expanded="false"><?= t('nav_services') ?>
            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
          </button>
          <div class="nav-dd-menu" id="navDdMenu">
            <a href="<?= $navHome ?>#galeri"><?= t('dd_wedding') ?></a>
            <a href="<?= $navHome ?>#galeri"><?= t('dd_engagement') ?></a>
            <a href="<?= $navHome ?>#galeri"><?= t('dd_henna') ?></a>
          </div>
        </div>
        <a href="<?= $navHome ?>#hakkimizda"><?= t('nav_about') ?></a>
        <a href="<?= $navHome ?>#isler"><?= t('nav_works') ?></a>
        <a href="/blog.php"><?= t('nav_blog') ?></a>
        <a href="<?= $navHome ?>#iletisim"><?= t('nav_contact') ?></a>
        <a href="<?= $navHome ?>#iletisim" class="navcta"><?= t('nav_quote') ?></a>
        <div class="nav-lang">
          <a href="<?= e(lang_url('tr')) ?>"<?= cur_lang()==='tr' ? ' class="on"' : '' ?>>TR</a>
          <span class="nav-lang-sep">/</span>
          <a href="<?= e(lang_url('en')) ?>"<?= cur_lang()==='en' ? ' class="on"' : '' ?>>EN</a>
        </div>
      </div>
    </div>
  </div>
</nav>
