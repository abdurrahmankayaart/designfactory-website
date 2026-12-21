<?php
// Gerekli: $siteName, $tagline, $phone, $ig, $addr  (çağıran sayfa tanımlar)
$fsocs = social_channels();
$lq = lang_q();   // EN ise ?lang=en (sayfa-değiştiren linklerde dili taşı)
?>
<footer class="footer">
  <div class="wrap">
    <div class="footer-top">
      <div>
        <div class="brand"><img src="/img/logo-light.png?v=<?= ASSET_VER ?>" alt="<?= e($siteName) ?>"></div>
        <p><?= e(cur_lang() === 'en' ? t('footer_tagline') : ($tagline ?: t('footer_tagline'))) ?></p>
        <?php if ($fsocs): ?>
        <div class="socials footer-socials">
          <?php foreach ($fsocs as $s): ?>
            <a href="<?= e($s['url']) ?>"<?= $s['type']==='whatsapp'?'':' target="_blank"' ?> rel="noopener" class="soc soc-<?= e($s['type']) ?>" title="<?= e($s['label']) ?>" aria-label="<?= e($s['label']) ?>"><?= social_svg($s['type']) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <div>
        <h4><?= t('foot_menu') ?></h4>
        <div class="footer-links">
          <a href="/<?= $lq ?>#hakkimizda"><?= t('nav_about') ?></a><a href="/<?= $lq ?>#hizmetler"><?= t('nav_services') ?></a>
          <a href="/<?= $lq ?>#surec"><?= t('foot_process') ?></a><a href="/<?= $lq ?>#galeri"><?= t('nav_gallery') ?></a>
          <a href="/blog.php<?= $lq ?>"><?= t('nav_blog') ?></a><a href="/<?= $lq ?>#iletisim"><?= t('nav_contact') ?></a>
        </div>
      </div>
      <div>
        <h4><?= t('nav_contact') ?></h4>
        <div class="footer-links">
          <?php if ($phone): ?><a href="tel:<?= e(phone_raw($phone)) ?>"><?= e($phone) ?></a><?php endif; ?>
          <?php if (get_setting('email','')): ?><a href="mailto:<?= e(get_setting('email')) ?>"><?= e(get_setting('email')) ?></a><?php endif; ?>
          <?php if ($ig): ?><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e($ig) ?></a><?php endif; ?>
          <?php if ($addr): ?><span style="color:rgba(255,255,255,.5)"><?= e($addr) ?></span><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="footer-bot">
      <span>© <?= date('Y') ?> <?= e($siteName) ?> · <a href="/gizlilik.php<?= $lq ?>"><?= t('kvkk') ?></a></span>
      <a href="/admin/login.php"><?= t('foot_admin') ?> ↗</a>
    </div>
  </div>
</footer>

<?php $waFloat = preg_replace('/\D+/', '', get_setting('whatsapp', '')); if ($waFloat): ?>
<a class="wa-float" href="https://wa.me/<?= e($waFloat) ?>?text=<?= rawurlencode(t('wa_text')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= social_svg('whatsapp') ?></a>
<?php endif; ?>
