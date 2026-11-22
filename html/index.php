<?php
require_once __DIR__ . '/config.php';
session_start();
ensure_schema();

// ── İletişim formu ─────────────────────────────────────────────
$formMsg = ''; $formOk = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'contact') {
    csrf_verify();
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $etype = trim($_POST['event_type'] ?? '');
    $edate = trim($_POST['event_date'] ?? '');
    $msg   = trim($_POST['message'] ?? '');
    if (!empty($_POST['website'])) { redirect('/#iletisim'); }
    if ($name === '' || ($phone === '' && $email === '')) {
        $formMsg = 'Lütfen adınızı ve en az bir iletişim bilgisi (telefon veya e-posta) girin.';
    } else {
        db()->prepare('INSERT INTO messages (name,phone,email,event_type,event_date,message) VALUES (?,?,?,?,?,?)')
            ->execute([mb_substr($name,0,120), mb_substr($phone,0,40), mb_substr($email,0,190),
                       mb_substr($etype,0,60), mb_substr($edate,0,30), mb_substr($msg,0,2000)]);
        $site = get_setting('site_name', 'Atelier');
        $body = "<h3>Yeni teklif talebi — $site</h3><ul>"
              . "<li><b>Ad:</b> " . e($name) . "</li><li><b>Telefon:</b> " . e($phone) . "</li>"
              . "<li><b>E-posta:</b> " . e($email) . "</li><li><b>Organizasyon:</b> " . e($etype) . "</li>"
              . "<li><b>Tarih:</b> " . e($edate) . "</li><li><b>Mesaj:</b> " . nl2br(e($msg)) . "</li></ul>";
        @send_mail("Yeni teklif talebi — $site", $body, $email ?: null);
        $formOk = true;
        $formMsg = 'Talebiniz alındı. En kısa sürede dönüş yapacağız.';
    }
}

$siteName = get_setting('site_name', 'Düğün Organizasyon');
$tagline  = get_setting('site_tagline', '');
$services = db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
$gallery  = db()->query('SELECT * FROM gallery ORDER BY featured DESC, sort_order, id DESC')->fetchAll();
$usedCats = [];
foreach ($gallery as $g) $usedCats[$g['category']] = true;
$heroImg = '';
foreach ($gallery as $g) { if ($g['featured']) { $heroImg = $g['image']; break; } }
if (!$heroImg && $gallery) $heroImg = $gallery[0]['image'];

$ig    = ig_handle(get_setting('instagram', ''));
$phone = get_setting('phone', '');
$waNum = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
$addr  = get_setting('address', '');
$mapEmbed = get_setting('maps_embed', '');

// Hero başlığını editoryal yığın için ~3 satıra böl
$ht = get_setting('hero_title', 'Unutulmayacak Bir Gün Tasarlıyoruz');
$words = preg_split('/\s+/', trim($ht));
$n = count($words); $lines = [];
if ($n <= 2) { $lines = [implode(' ', $words)]; }
else { $per = (int)ceil($n/3); $lines = array_map(fn($c)=>implode(' ',$c), array_chunk($words, max(1,$per))); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($siteName) ?> — <?= e($tagline ?: 'Düğün Dekor Stüdyosu') ?></title>
  <meta name="description" content="<?= e(get_setting('hero_subtitle','Arka plan, sahne, zemin, masa ve sandalye dekorundan ışık ve çiçek süslemeye düğün dekor stüdyosu.')) ?>">
  <link rel="canonical" href="<?= e(SITE_URL) ?>/">
  <meta property="og:title" content="<?= e($siteName) ?> — <?= e($tagline) ?>">
  <meta property="og:description" content="<?= e(get_setting('hero_subtitle','')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="tr_TR">
  <meta property="og:url" content="<?= e(SITE_URL) ?>/">
  <meta property="og:image" content="<?= e(SITE_URL) ?>/og-image.jpg?v=<?= ASSET_VER ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($siteName) ?> — <?= e($tagline) ?>">
  <meta name="twitter:description" content="<?= e(get_setting('hero_subtitle','')) ?>">
  <meta name="twitter:image" content="<?= e(SITE_URL) ?>/og-image.jpg?v=<?= ASSET_VER ?>">
  <meta name="theme-color" content="#F7F2EA">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="/favicon.svg">
  <script type="application/ld+json">
  <?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'LocalBusiness',
    'name' => $siteName,
    'description' => get_setting('hero_subtitle',''),
    'url' => SITE_URL . '/',
    'image' => SITE_URL . '/og-image.jpg',
    'telephone' => $phone,
    'email' => get_setting('email','') ?: null,
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => $addr, 'addressCountry' => 'TR'],
    'areaServed' => 'İstanbul',
    'priceRange' => '₺₺₺',
    'sameAs' => $ig ? ['https://instagram.com/' . $ig] : [],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..600;1,6..96,400..600&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <?= ga_snippet() ?>
</head>
<body>

<!-- ── Nav ── -->
<nav class="nav" id="nav">
  <div class="wrap nav-in">
    <a href="#top" class="brand"><?= e($siteName) ?><?php if($tagline):?><small><?= e(mb_substr($tagline,0,38)) ?></small><?php endif;?></a>
    <button class="nav-toggle" id="navToggle" aria-label="Menü"><span></span><span></span><span></span></button>
    <div class="nav-links" id="navLinks">
      <a href="#hizmetler">Hizmetler</a>
      <a href="#galeri">Galeri</a>
      <a href="#hakkimizda">Stüdyo</a>
      <a href="#iletisim">İletişim</a>
      <a href="#iletisim" class="navcta">Teklif Al</a>
    </div>
  </div>
</nav>

<!-- ── Hero ── -->
<header class="hero" id="top">
  <div class="wrap hero-grid">
    <div class="hero-in">
      <span class="kicker"><span class="num">(00)</span> <?= e($tagline ?: 'Etkinlik Tasarımı & Organizasyonu') ?></span>
      <h1>
        <?php foreach ($lines as $ln): ?><span class="ln"><span><?= e($ln) ?></span></span><?php endforeach; ?>
      </h1>
      <p class="hero-sub"><?= e(get_setting('hero_subtitle', '')) ?></p>
      <div class="hero-actions">
        <a href="#iletisim" class="btn btn-fill">Teklif Al <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
        <a href="#galeri" class="btn">İşlerimiz</a>
      </div>
    </div>
    <div class="hero-media<?= $heroImg ? '' : ' is-empty' ?>">
      <?php if ($heroImg): ?><img src="<?= e($heroImg) ?>" alt="<?= e($siteName) ?>"><?php else: ?>
      <span class="hero-mono"><?= e(mb_strtoupper(mb_substr($siteName,0,1))) ?><?php
        $parts = preg_split('/\s+/', trim($siteName));
        echo isset($parts[1]) ? e(mb_strtoupper(mb_substr($parts[1],0,1))) : '';
      ?></span>
      <?php endif; ?>
      <span class="hero-side"><?= e($siteName) ?> — İstanbul</span>
    </div>
  </div>
  <?php $marq = array_values(CATEGORIES); ?>
  <div class="marquee">
    <div class="marquee-track">
      <span><?php foreach($marq as $m) echo e($m).' '; ?></span>
      <span><?php foreach($marq as $m) echo e($m).' '; ?></span>
    </div>
  </div>
</header>

<!-- ── Hizmetler ── -->
<section class="services" id="hizmetler">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(01)</span> Ne Yapıyoruz</span>
        <h2 style="margin-top:1.2rem">Uçtan uca <em>dekor</em></h2>
      </div>
      <p>Konsept tasarımından kuruluma, düğününüzün her yüzeyini tek elden hazırlıyoruz.</p>
    </div>
    <div class="srv-list">
      <?php foreach ($services as $i => $sv): ?>
      <article class="srv rv">
        <span class="s-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
        <h3><span class="s-ico"><?= e($sv['icon'] ?: '✦') ?></span><?= e($sv['title']) ?></h3>
        <p><?= e($sv['description']) ?></p>
        <span class="s-plus">+</span>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Süreç ── -->
<section class="process" id="surec">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(02)</span> Nasıl Çalışıyoruz</span>
        <h2 style="margin-top:1.2rem">Dört adımda <em>kusursuz</em></h2>
      </div>
      <p>İlk görüşmeden etkinlik gününe kadar her aşamada yanınızdayız.</p>
    </div>
    <div class="steps">
      <?php
      $steps = [
        ['Keşif & Görüşme', 'Tarihinizi, mekanınızı ve beklentilerinizi dinliyor; ücretsiz keşif yapıyoruz.'],
        ['Konsept & Tasarım', 'Zevkinize ve bütçenize uygun konsepti, renk ve dekor planını birlikte netleştiriyoruz.'],
        ['Kurulum', 'Arka plan, sahne, zemin, masa ve aydınlatmayı etkinlikten önce eksiksiz kuruyoruz.'],
        ['Etkinlik Günü', 'Gün boyunca akışı yönetiyor, etkinlik sonunda sökümü biz üstleniyoruz.'],
      ];
      foreach ($steps as $i => $st): ?>
        <article class="step rv rv-d<?= $i ?>">
          <span class="step-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
          <h3><?= e($st[0]) ?></h3>
          <p><?= e($st[1]) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Galeri ── -->
<section class="gallery" id="galeri">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(03)</span> Portföy</span>
        <h2 style="margin-top:1.2rem">Seçili <em>işler</em></h2>
      </div>
      <p>Arka plan, sahne, zemin, masa ve sandalye dekorlarımızdan bir seçki.</p>
    </div>

    <?php if ($gallery): ?>
    <div class="g-filter rv">
      <button class="active" data-cat="all">Tümü</button>
      <?php foreach (CATEGORIES as $slug => $label): if (!isset($usedCats[$slug])) continue; ?>
        <button data-cat="<?= e($slug) ?>"><?= e($label) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="g-grid" id="galleryGrid">
      <?php foreach ($gallery as $g): ?>
      <figure class="g-item rv" data-cat="<?= e($g['category']) ?>" data-full="<?= e($g['image']) ?>">
        <img src="<?= e($g['image']) ?>" alt="<?= e($g['caption'] ?: cat_label($g['category'])) ?>" loading="lazy">
        <figcaption class="g-meta">
          <b><?= e($g['caption'] ?: cat_label($g['category'])) ?></b>
          <span><?= e(cat_label($g['category'])) ?></span>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="g-empty rv">
      <b>Galeri yakında dolacak</b>
      <p>Yönetim panelinden görseller yüklendiğinde seçili işlerimiz burada görünecek.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ── Stüdyo / Hakkımızda ── -->
<section class="about" id="hakkimizda">
  <div class="wrap about-grid">
    <div class="about-txt rv">
      <span class="kicker"><span class="num">(04)</span> Stüdyo</span>
      <h2><?= e(get_setting('about_title', 'Biz Kimiz?')) ?></h2>
      <?php foreach (preg_split('/\n+/', get_setting('about_text','')) as $para): if(trim($para)==='')continue; ?>
        <p><?= e(trim($para)) ?></p>
      <?php endforeach; ?>
      <div class="about-stats">
        <div><b><?= (int)get_setting('stat_events','500') ?>+</b><span>Organizasyon</span></div>
        <div><b><?= (int)get_setting('stat_years','10') ?>+</b><span>Yıl deneyim</span></div>
        <div><b><?= count(CATEGORIES) ?></b><span>Dekor alanı</span></div>
      </div>
    </div>
    <div class="about-img rv rv-d1">
      <?php if (get_setting('about_image','')): ?><img src="<?= e(get_setting('about_image')) ?>" alt="<?= e($siteName) ?>"><?php endif; ?>
      <span class="tag"><?= e($siteName) ?></span>
    </div>
  </div>
</section>

<!-- ── SSS ── -->
<section class="faq" id="sss">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(05)</span> Sık Sorulanlar</span>
        <h2 style="margin-top:1.2rem">Aklınızdaki <em>sorular</em></h2>
      </div>
      <p>İlk merak edilenlere kısa yanıtlar. Dahası için bize yazın.</p>
    </div>
    <div class="faq-list">
      <?php
      $faqs = [
        ['Hangi şehir ve mekanlarda hizmet veriyorsunuz?', 'İstanbul başta olmak üzere düğün salonları, oteller, kır bahçeleri ve açık alanlarda kurulum yapıyoruz. Biz bir mekan değil, mekanınıza gelen tasarım ekibiyiz.'],
        ['Fiyatlar nasıl belirleniyor?', 'Fiyat; etkinlik türü, konsept, davetli sayısı ve seçilen dekor kapsamına göre kişiye özel çıkarılır. Ücretsiz keşif sonrası net bir teklif sunuyoruz.'],
        ['Ne kadar önceden görüşmeliyiz?', 'Yoğun sezonda tarihler hızla dolduğu için 1–3 ay önceden iletişime geçmenizi öneririz. Yine de kısa sürede de çözüm üretebiliyoruz.'],
        ['Kurulum ve söküm size mi ait?', 'Evet. Etkinlikten önce tüm kurulumu biz yapıyor, etkinlik bitiminde sökümü de biz üstleniyoruz. Siz yalnızca anın tadını çıkarıyorsunuz.'],
        ['Sadece tek bir bölümü (ör. sahne) yaptırabilir miyim?', 'Elbette. Komple organizasyon da yapıyoruz; yalnızca arka plan, sahne, masa dekoru veya zemin gibi tek bir kalemi de üstlenebiliyoruz.'],
      ];
      foreach ($faqs as $i => $f): ?>
        <details class="faq-item rv"<?= $i===0?' open':'' ?>>
          <summary><?= e($f[0]) ?><span class="fi-plus">+</span></summary>
          <div class="faq-a"><p><?= e($f[1]) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── CTA ── -->
<section class="cta">
  <div class="wrap cta-in rv">
    <span class="kicker" style="justify-content:center">Başlayalım</span>
    <h2 style="margin-top:1.4rem">Hayalinizi <em>kuralım</em></h2>
    <p><?= e(get_setting('cta_text', 'Düğününüz için ücretsiz keşif ve fiyat teklifi alın.')) ?></p>
    <div class="hero-actions" style="justify-content:center">
      <a href="#iletisim" class="btn btn-fill">Teklif Al <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
      <?php if ($waNum): ?><a href="<?= e(whatsapp_link('Merhaba, etkinlik tasarımı için bilgi almak istiyorum.')) ?>" target="_blank" rel="noopener" class="btn btn-light">WhatsApp</a><?php endif; ?>
    </div>
  </div>
</section>

<!-- ── İletişim ── -->
<section class="contact" id="iletisim">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(06)</span> İletişim</span>
        <h2 style="margin-top:1.2rem">Konuşalım</h2>
      </div>
      <p>Formu doldurun, en kısa sürede dönelim. Telefon ve WhatsApp'tan da ulaşabilirsiniz.</p>
    </div>
    <div class="contact-grid">
      <div class="c-info rv">
        <?php if ($phone): ?><div class="c-row"><span class="lbl">Telefon</span><a href="tel:<?= e(phone_raw($phone)) ?>"><?= e($phone) ?></a></div><?php endif; ?>
        <?php if (get_setting('email','')): ?><div class="c-row"><span class="lbl">E-posta</span><a href="mailto:<?= e(get_setting('email')) ?>"><?= e(get_setting('email')) ?></a></div><?php endif; ?>
        <?php if ($ig): ?><div class="c-row"><span class="lbl">Instagram</span><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e($ig) ?></a></div><?php endif; ?>
        <?php if ($addr): ?><div class="c-row"><span class="lbl">Konum</span><span><?= e($addr) ?></span></div><?php endif; ?>
        <div class="c-row"><span class="lbl">Çalışma</span><span style="font-size:1.1rem"><?= e(get_setting('working_hours','Her gün 09:00 – 20:00')) ?></span></div>
        <?php if ($mapEmbed): ?><div class="c-map"><?= $mapEmbed ?></div><?php endif; ?>
      </div>

      <div class="form rv rv-d1">
        <?php if ($formMsg): ?><div class="alert alert-<?= $formOk ? 'success':'danger' ?>"><?= e($formMsg) ?></div><?php endif; ?>
        <form method="POST" action="#iletisim">
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="contact">
          <div style="position:absolute;left:-9999px"><label>Web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="fg"><label>Adınız Soyadınız *</label><input type="text" name="name" class="ctrl" required value="<?= e($_POST['name'] ?? '') ?>"></div>
          <div class="form-row">
            <div class="fg"><label>Telefon</label><input type="tel" name="phone" class="ctrl" value="<?= e($_POST['phone'] ?? '') ?>"></div>
            <div class="fg"><label>E-posta</label><input type="email" name="email" class="ctrl" value="<?= e($_POST['email'] ?? '') ?>"></div>
          </div>
          <div class="form-row">
            <div class="fg"><label>Organizasyon Türü</label>
              <select name="event_type" class="ctrl">
                <option value="">Seçiniz</option>
                <option>Düğün</option><option>Nişan</option><option>Söz / İsteme</option>
                <option>Kına Gecesi</option><option>Doğum Günü</option><option>Kurumsal</option><option>Diğer</option>
              </select>
            </div>
            <div class="fg"><label>Organizasyon Tarihi</label><input type="date" name="event_date" class="ctrl" value="<?= e($_POST['event_date'] ?? '') ?>"></div>
          </div>
          <div class="fg"><label>Mesajınız</label><textarea name="message" class="ctrl" placeholder="Hayalinizdeki dekoru kısaca anlatın..."><?= e($_POST['message'] ?? '') ?></textarea></div>
          <button type="submit" class="btn btn-fill btn-block">Teklif Talebi Gönder <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></button>
          <p class="form-note">Göndererek, iletişim bilgilerinizin size dönüş yapılması amacıyla işlenmesini kabul etmiş olursunuz. Detay: <a href="/gizlilik.php">Gizlilik &amp; KVKK</a>.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ── Footer ── -->
<footer class="footer">
  <div class="wrap">
    <div class="footer-top">
      <div>
        <div class="brand"><?= e($siteName) ?></div>
        <p><?= e($tagline ?: 'Düğün, nişan ve özel günleriniz için anahtar teslim dekor stüdyosu.') ?></p>
      </div>
      <div>
        <h4>Menü</h4>
        <div class="footer-links">
          <a href="#hizmetler">Hizmetler</a><a href="#surec">Süreç</a>
          <a href="#galeri">Galeri</a><a href="#hakkimizda">Stüdyo</a>
          <a href="#sss">S.S.S.</a><a href="#iletisim">İletişim</a>
        </div>
      </div>
      <div>
        <h4>İletişim</h4>
        <div class="footer-links">
          <?php if ($phone): ?><a href="tel:<?= e(phone_raw($phone)) ?>"><?= e($phone) ?></a><?php endif; ?>
          <?php if (get_setting('email','')): ?><a href="mailto:<?= e(get_setting('email')) ?>"><?= e(get_setting('email')) ?></a><?php endif; ?>
          <?php if ($ig): ?><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e($ig) ?></a><?php endif; ?>
          <?php if ($addr): ?><span style="color:var(--faint)"><?= e($addr) ?></span><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="footer-bot">
      <span>© <?= date('Y') ?> <?= e($siteName) ?> · <a href="/gizlilik.php">Gizlilik &amp; KVKK</a></span>
      <a href="/admin/login.php">Yönetim ↗</a>
    </div>
  </div>
</footer>

<?php if ($waNum): ?>
<a class="wa" href="<?= e(whatsapp_link('Merhaba, etkinlik tasarımı için bilgi almak istiyorum.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 018.413 3.488 11.82 11.82 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.5 5.245l-.999 3.648 3.998-1.001zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.074-.149-.669-1.611-.916-2.206-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
</a>
<?php endif; ?>

<div class="lb" id="lb">
  <button class="lb-x" id="lbClose">(kapat)</button>
  <button class="lb-nav lb-prev" id="lbPrev" aria-label="Önceki">‹</button>
  <img src="" alt="" id="lbImg">
  <button class="lb-nav lb-next" id="lbNext" aria-label="Sonraki">›</button>
</div>

<script src="/js/main.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
