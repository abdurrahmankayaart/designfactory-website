<?php
require_once __DIR__ . '/config.php';
ensure_schema();
$siteName = get_setting('site_name', 'Design Factory');
$email = get_setting('email', '');
$phone = get_setting('phone', '');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gizlilik &amp; KVKK — <?= e($siteName) ?></title>
  <meta name="robots" content="index,follow">
  <link rel="canonical" href="<?= e(SITE_URL) ?>/gizlilik.php">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..600;1,6..96,400..600&family=Mulish:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <style>
    .legal{max-width:820px;margin:0 auto;padding:7rem 0 5rem}
    .legal .back{font-family:var(--sans);font-size:.74rem;letter-spacing:.16em;text-transform:uppercase;color:var(--gold-dk);font-weight:600}
    .legal h1{font-size:clamp(2.2rem,5vw,3.4rem);margin:1.2rem 0 .4rem}
    .legal .upd{font-family:var(--sans);font-size:.8rem;color:var(--muted);margin-bottom:2.6rem}
    .legal h2{font-family:var(--display);font-size:1.5rem;font-weight:500;margin:2.4rem 0 .8rem;color:var(--ink)}
    .legal p,.legal li{color:var(--ink-soft);font-weight:300;margin-bottom:.7rem}
    .legal ul{padding-left:1.2rem}
    .legal a{color:var(--gold-dk);text-decoration:underline}
  </style>
</head>
<body>
<div class="wrap legal">
  <a href="/" class="back">← <?= e($siteName) ?></a>
  <h1>Gizlilik &amp; KVKK Aydınlatma Metni</h1>
  <p class="upd">Son güncelleme: <?= date('d.m.Y') ?></p>

  <h2>1. Veri Sorumlusu</h2>
  <p><?= e($siteName) ?>, bu internet sitesi üzerinden ilettiğiniz kişisel verilerin işlenmesinde 6698 sayılı Kişisel Verilerin Korunması Kanunu (KVKK) kapsamında veri sorumlusudur.</p>

  <h2>2. Hangi Verileri Topluyoruz?</h2>
  <p>İletişim/teklif formunu doldurduğunuzda yalnızca size dönüş yapabilmek için gerekli bilgileri topluyoruz:</p>
  <ul>
    <li>Ad soyad</li>
    <li>Telefon numarası ve/veya e-posta adresi</li>
    <li>Organizasyon türü, tarihi ve mesajınızda paylaştığınız bilgiler</li>
  </ul>

  <h2>3. Verileri Hangi Amaçla İşliyoruz?</h2>
  <ul>
    <li>Talebinize dönüş yapmak, keşif ve fiyat teklifi sunmak</li>
    <li>Hizmetlerimiz hakkında bilgilendirme ve organizasyon sürecini yürütmek</li>
    <li>Yasal yükümlülüklerimizi yerine getirmek</li>
  </ul>

  <h2>4. Verilerin Aktarımı</h2>
  <p>Kişisel verileriniz, pazarlama amacıyla üçüncü kişilerle paylaşılmaz. Yalnızca hizmetin sunulması için gerekli olduğunda (ör. e-posta altyapısı) ve yasal zorunluluk hâlinde yetkili kurumlarla paylaşılabilir.</p>

  <h2>5. Saklama Süresi</h2>
  <p>Verileriniz, işleme amacının gerektirdiği süre boyunca ve ilgili mevzuattaki süreler kadar saklanır; amaç ortadan kalktığında silinir veya anonim hâle getirilir.</p>

  <h2>6. Çerezler</h2>
  <p>Site, temel işlevler ve (etkinleştirilmişse) anonim ziyaret istatistikleri için çerez kullanabilir. Tarayıcı ayarlarınızdan çerezleri yönetebilirsiniz.</p>

  <h2>7. Haklarınız</h2>
  <p>KVKK'nın 11. maddesi uyarınca; verilerinize erişme, düzeltilmesini veya silinmesini isteme ve işlenmesine itiraz etme haklarına sahipsiniz. Taleplerinizi aşağıdaki iletişim kanallarından iletebilirsiniz:</p>
  <ul>
    <?php if ($phone): ?><li>Telefon: <?= e($phone) ?></li><?php endif; ?>
    <?php if ($email): ?><li>E-posta: <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
    <li>WhatsApp üzerinden de ulaşabilirsiniz.</li>
  </ul>

  <p style="margin-top:2.4rem"><a href="/">← Ana sayfaya dön</a></p>
</div>
</body>
</html>
