<?php
// Gerekli: $siteName, $waNum  (çağıran sayfa tanımlar)
$navHome = ($navHome ?? '');  // '' = aynı sayfa (anchor), '/' = ana sayfaya git
?>
<nav class="nav" id="nav">
  <div class="wrap nav-in">
    <a href="/" class="brand" aria-label="<?= e($siteName) ?>"><img src="/img/logo-dark.png?v=<?= ASSET_VER ?>" alt="<?= e($siteName) ?>"></a>
    <div class="nav-mid"><span>İstanbul</span><span class="dot"></span><span id="clock">--:--</span></div>
    <div class="nav-right">
      <?php if (!empty($waNum)): ?><a class="nav-wa" href="<?= e(whatsapp_link('Merhaba, etkinlik tasarımı için bilgi almak istiyorum.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp'tan yaz"><?= social_svg('whatsapp') ?><span>WhatsApp</span></a><?php endif; ?>
      <button class="nav-toggle" id="navToggle" aria-label="Menü"><span></span><span></span><span></span></button>
      <div class="nav-links" id="navLinks">
        <a href="<?= $navHome ?>#hizmetler">Hizmetler</a>
        <a href="<?= $navHome ?>#isler">İşler</a>
        <a href="/blog.php">Blog</a>
        <a href="<?= $navHome ?>#hakkimizda">Stüdyo</a>
        <a href="<?= $navHome ?>#iletisim">İletişim</a>
        <a href="<?= $navHome ?>#iletisim" class="navcta">Teklif Al</a>
      </div>
    </div>
  </div>
</nav>
