<?php
// Gerekli: $siteName, $tagline, $phone, $ig, $addr  (çağıran sayfa tanımlar)
$fsocs = social_channels();
?>
<footer class="footer">
  <div class="wrap">
    <div class="footer-top">
      <div>
        <div class="brand"><img src="/img/logo-light.png?v=<?= ASSET_VER ?>" alt="<?= e($siteName) ?>"></div>
        <p><?= e($tagline ?: 'Düğün, nişan ve özel günleriniz için anahtar teslim dekor stüdyosu.') ?></p>
        <?php if ($fsocs): ?>
        <div class="socials footer-socials">
          <?php foreach ($fsocs as $s): ?>
            <a href="<?= e($s['url']) ?>"<?= $s['type']==='whatsapp'?'':' target="_blank"' ?> rel="noopener" class="soc soc-<?= e($s['type']) ?>" title="<?= e($s['label']) ?>" aria-label="<?= e($s['label']) ?>"><?= social_svg($s['type']) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <div>
        <h4>Menü</h4>
        <div class="footer-links">
          <a href="/#hakkimizda">Hakkımızda</a><a href="/#hizmetler">Hizmetler</a>
          <a href="/#surec">Süreç</a><a href="/#isler">İşler</a>
          <a href="/blog.php">Blog</a><a href="/#iletisim">İletişim</a>
        </div>
      </div>
      <div>
        <h4>İletişim</h4>
        <div class="footer-links">
          <?php if ($phone): ?><a href="tel:<?= e(phone_raw($phone)) ?>"><?= e($phone) ?></a><?php endif; ?>
          <?php if (get_setting('email','')): ?><a href="mailto:<?= e(get_setting('email')) ?>"><?= e(get_setting('email')) ?></a><?php endif; ?>
          <?php if ($ig): ?><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e($ig) ?></a><?php endif; ?>
          <?php if ($addr): ?><span style="color:rgba(255,255,255,.5)"><?= e($addr) ?></span><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="footer-bot">
      <span>© <?= date('Y') ?> <?= e($siteName) ?> · <a href="/gizlilik.php">Gizlilik &amp; KVKK</a></span>
      <a href="/admin/login.php">Yönetim ↗</a>
    </div>
  </div>
</footer>

<?php $waFloat = preg_replace('/\D+/', '', get_setting('whatsapp', '')); if ($waFloat): ?>
<a class="wa-float" href="https://wa.me/<?= e($waFloat) ?>?text=<?= rawurlencode('Merhaba, etkinlik dekoru için bilgi almak istiyorum.') ?>" target="_blank" rel="noopener" aria-label="WhatsApp'tan yazın"><?= social_svg('whatsapp') ?></a>
<?php endif; ?>
