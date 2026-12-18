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
          <button type="button" class="nav-dd-t" id="navDdT" aria-haspopup="true" aria-expanded="false">Hizmetler
            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
          </button>
          <div class="nav-dd-menu" id="navDdMenu">
            <a href="<?= $navHome ?>#galeri">Düğün</a>
            <a href="<?= $navHome ?>#galeri">Nişan</a>
            <a href="<?= $navHome ?>#galeri">Kına</a>
          </div>
        </div>
        <a href="<?= $navHome ?>#hakkimizda">Hakkımızda</a>
        <a href="<?= $navHome ?>#isler">İşler</a>
        <a href="/blog.php">Blog</a>
        <a href="<?= $navHome ?>#iletisim">İletişim</a>
        <a href="<?= $navHome ?>#iletisim" class="navcta">Teklif Al</a>
      </div>
    </div>
  </div>
</nav>
