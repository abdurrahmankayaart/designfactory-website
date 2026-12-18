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
        $site = get_setting('site_name', 'Design Factory');
        $body = "<h3>Yeni teklif talebi — $site</h3><ul>"
              . "<li><b>Ad:</b> " . e($name) . "</li><li><b>Telefon:</b> " . e($phone) . "</li>"
              . "<li><b>E-posta:</b> " . e($email) . "</li><li><b>Organizasyon:</b> " . e($etype) . "</li>"
              . "<li><b>Tarih:</b> " . e($edate) . "</li><li><b>Mesaj:</b> " . nl2br(e($msg)) . "</li></ul>";
        @send_mail("Yeni teklif talebi — $site", $body, $email ?: null);
        $formOk = true;
        $formMsg = 'Talebiniz alındı. En kısa sürede dönüş yapacağız.';
    }
}

$siteName = get_setting('site_name', 'Design Factory');
$tagline  = get_setting('site_tagline', '');
$services = db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
$gallery  = db()->query('SELECT * FROM gallery ORDER BY featured DESC, sort_order, id DESC')->fetchAll();
try { $blogPosts = db()->query('SELECT * FROM posts WHERE published=1 ORDER BY created_at DESC, id DESC LIMIT 3')->fetchAll(); }
catch (Throwable) { $blogPosts = []; }
try { $events = db()->query('SELECT e.*, (SELECT COUNT(*) FROM event_images ei WHERE ei.event_id=e.id) AS photo_count FROM events e ORDER BY e.featured DESC, e.sort_order, e.id DESC')->fetchAll(); }
catch (Throwable) { $events = []; }
$heroVideo = get_setting('hero_video', '');

$faqs = [
  ['Hangi şehir ve mekanlarda hizmet veriyorsunuz?', 'İstanbul başta olmak üzere düğün salonları, oteller, kır bahçeleri ve açık alanlarda kurulum yapıyoruz. Biz bir mekan değil, mekanınıza gelen tasarım ekibiyiz.'],
  ['Fiyatlar nasıl belirleniyor?', 'Fiyat; etkinlik türü, konsept, davetli sayısı ve seçilen dekor kapsamına göre kişiye özel çıkarılır. Ücretsiz keşif sonrası net bir teklif sunuyoruz.'],
  ['Ne kadar önceden görüşmeliyiz?', 'Yoğun sezonda tarihler hızla dolduğu için 1–3 ay önceden iletişime geçmenizi öneririz. Yine de kısa sürede de çözüm üretebiliyoruz.'],
  ['Kurulum ve söküm size mi ait?', 'Evet. Etkinlikten önce tüm kurulumu biz yapıyor, etkinlik bitiminde sökümü de biz üstleniyoruz. Siz yalnızca anın tadını çıkarıyorsunuz.'],
  ['Sadece tek bir bölümü (ör. sahne) yaptırabilir miyim?', 'Elbette. Komple organizasyon da yapıyoruz; yalnızca arka plan, sahne, masa dekoru veya zemin gibi tek bir kalemi de üstlenebiliyoruz.'],
];
$usedCats = [];
$catFirst = [];           // kategori -> ilk görsel (showcase için)
foreach ($gallery as $g) {
    $usedCats[$g['category']] = true;
    if (!isset($catFirst[$g['category']])) $catFirst[$g['category']] = $g['image'];
}
$heroImg = get_setting('hero_image', '');
if (!$heroImg) { foreach ($gallery as $g) { if ($g['featured']) { $heroImg = $g['image']; break; } } }
if (!$heroImg && $gallery) $heroImg = $gallery[0]['image'];
if (!$heroImg) $heroImg = '/img/hero-default.jpg';   // varsayılan hero görseli (repoda gömülü)

$ig    = ig_handle(get_setting('instagram', ''));
$phone = get_setting('phone', '');
$waNum = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
$addr  = get_setting('address', '');
$mapEmbed = get_setting('maps_embed', '');

// Marka monogramı (DF)
$mono = '';
foreach (preg_split('/\s+/', trim($siteName)) as $w) { if ($w!=='') $mono .= mb_strtoupper(mb_substr($w,0,1)); }
$mono = mb_substr($mono, 0, 2) ?: 'DF';

// Hero başlığı — ~3 satır
$ht = get_setting('hero_title', 'Hayalinizdeki Etkinliği Tasarlıyoruz');
$words = preg_split('/\s+/', trim($ht));
$n = count($words);
$lines = $n <= 2 ? [implode(' ', $words)] : array_map(fn($c)=>implode(' ',$c), array_chunk($words, (int)ceil($n/3)));
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($siteName) ?> — <?= e($tagline ?: 'Etkinlik Tasarım Stüdyosu') ?></title>
  <meta name="description" content="<?= e(get_setting('hero_subtitle','Düğün, nişan ve özel davetleriniz için anahtar teslim etkinlik tasarımı.')) ?>">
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
  <meta name="twitter:image" content="<?= e(SITE_URL) ?>/og-image.jpg?v=<?= ASSET_VER ?>">
  <meta name="theme-color" content="#E4E4EC">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <script type="application/ld+json">
  <?= json_encode([
    '@context'=>'https://schema.org','@type'=>'LocalBusiness','name'=>$siteName,
    'description'=>get_setting('hero_subtitle',''),'url'=>SITE_URL.'/','image'=>SITE_URL.'/og-image.jpg',
    'telephone'=>$phone,'email'=>get_setting('email','') ?: null,
    'address'=>['@type'=>'PostalAddress','addressLocality'=>$addr,'addressCountry'=>'TR'],
    'areaServed'=>'İstanbul','priceRange'=>'₺₺₺','sameAs'=>$ig?['https://instagram.com/'.$ig]:[],
  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT) ?>
  </script>
  <script type="application/ld+json">
  <?= json_encode([
    '@context'=>'https://schema.org','@type'=>'FAQPage',
    'mainEntity'=>array_map(fn($f)=>[
      '@type'=>'Question','name'=>$f[0],
      'acceptedAnswer'=>['@type'=>'Answer','text'=>$f[1]],
    ], $faqs),
  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
  </script>
  <?= ga_snippet() ?>
</head>
<body class="hero-dark">

<!-- ── Nav ── -->
<?php include __DIR__ . '/partials/nav.php'; ?>

<!-- ── Hero ── -->
<header class="hero" id="top">
  <?php if ($heroVideo): ?>
    <video class="hero-media" id="heroVideo" autoplay muted loop playsinline preload="metadata"<?= $heroImg ? ' poster="'.e($heroImg).'"' : '' ?>>
      <source src="<?= e($heroVideo) ?>" type="<?= str_ends_with($heroVideo, '.webm') ? 'video/webm' : 'video/mp4' ?>">
    </video>
    <button class="hero-mute" id="heroMute" type="button" data-muted="1" aria-label="Sesi aç / kapat">
      <svg class="ic ic-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="m22 9-6 6M16 9l6 6"/></svg>
      <svg class="ic ic-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
    </button>
  <?php else: ?>
    <img class="hero-media" src="<?= e($heroImg) ?>" alt="<?= e($siteName) ?>">
  <?php endif; ?>
  <span class="hero-scrim"></span>
  <span class="frame"></span>
  <div class="hero-inner">
    <span class="kicker"><?= e($tagline ?: 'Etkinlik Tasarımı & Organizasyonu') ?></span>
    <h1 class="hero-title">
      <?php foreach ($lines as $ln): ?><span class="ln"><span><?= e($ln) ?></span></span><?php endforeach; ?>
    </h1>
    <p class="hero-sub"><?= e(get_setting('hero_subtitle', '')) ?></p>
    <div class="hero-actions">
      <a href="#iletisim" class="btn btn-fill">Teklif Al <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
      <a href="#isler" class="btn btn-light">İşlerimiz</a>
    </div>
  </div>
  <a href="#hizmetler" class="scroll-cue" aria-label="Aşağı"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v14M6 13l6 6 6-6"/></svg></a>
</header>

<!-- ── Hakkımızda ── -->
<section class="about" id="hakkimizda">
  <div class="wrap about-grid">
    <div class="about-txt rv">
      <span class="kicker">Hakkımızda</span>
      <h2>Mekânı değil, <em>atmosferi</em> kuruyoruz</h2>
      <p><?= e($siteName) ?>; düğün, nişan ve kına gecelerinizde konsept tasarımından kuruluma uzanan uçtan uca bir dekor stüdyosudur. Her etkinliği, çiftin tarzına ve mekânın ruhuna göre sıfırdan tasarlıyoruz.</p>
      <p>Arka plan ve sahneden zemin kaplamasına, masa dekorundan aydınlatmaya kadar her yüzeyi tek elden hazırlıyor; kurulum ve sökümü biz üstleniyoruz. Size yalnızca anın tadını çıkarmak kalıyor.</p>
      <div class="about-stats">
        <div><b>2015</b><span>Bu yıldan beri</span></div>
        <div><b>500+</b><span>Tamamlanan etkinlik</span></div>
        <div><b>İstanbul</b><span>&amp; Türkiye geneli</span></div>
      </div>
    </div>
    <ul class="about-feats rv rv-d1">
      <li><span class="af-n">01</span><div class="af-t"><b>Tek elden çözüm</b><p>Konsept, tasarım, kurulum ve söküm — hepsi tek ekipte.</p></div></li>
      <li><span class="af-n">02</span><div class="af-t"><b>Mekâna özel tasarım</b><p>Salon, otel, kır bahçesi ya da açık alan; her mekâna uyarlanır.</p></div></li>
      <li><span class="af-n">03</span><div class="af-t"><b>Zamanında, kusursuz kurulum</b><p>Etkinlik öncesi eksiksiz kurulum, sonrası sorunsuz söküm.</p></div></li>
    </ul>
  </div>
</section>

<!-- ── Hizmetler ── -->
<section class="services" id="hizmetler">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(01)</span> Ne Yapıyoruz</span>
        <h2 style="margin-top:1.2rem">Uçtan uca <em>dekor</em></h2>
      </div>
      <p>Konsept tasarımından kuruluma, etkinliğinizin her yüzeyini tek elden hazırlıyoruz.</p>
    </div>
    <div class="srv-list">
      <?php foreach ($services as $i => $sv): ?>
      <article class="srv rv">
        <span class="s-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
        <h3><?= e($sv['title']) ?></h3>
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

<!-- ── İŞLER (koyu sinematik showcase) ── -->
<section class="work" id="isler">
  <div class="wrap">
    <div class="work-head rv">
      <span class="kicker"><span class="num">(03)</span> Portföy</span>
      <h2>Seçili <em>işlerimiz</em></h2>
    </div>
    <?php if ($events): ?>
    <div class="ev-grid rv">
      <?php foreach ($events as $ev):
        $meta = trim(($ev['venue'] ?: '') . ($ev['venue'] && $ev['event_year'] ? ' · ' : '') . ($ev['event_year'] ?: '')); ?>
      <a class="ev-card" href="<?= e(event_url($ev['slug'])) ?>">
        <div class="ev-cover">
          <?php if ($ev['cover']): ?><img src="<?= e($ev['cover']) ?>" alt="<?= e($ev['title']) ?>" loading="lazy"><?php endif; ?>
          <span class="ev-frame"></span>
        </div>
        <div class="ev-info">
          <h3><?= e($ev['title']) ?></h3>
          <?php if ($meta): ?><span class="ev-sub"><?= e($meta) ?></span><?php endif; ?>
          <span class="ev-go"><?= (int)$ev['photo_count'] ? ((int)$ev['photo_count'].' kare') : 'Detay' ?> <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php elseif ($gallery): ?>
    <div class="work-body rv">
      <div class="work-cats">
        <?php $ci=0; foreach (CATEGORIES as $slug => $label): $img = $catFirst[$slug] ?? ''; ?>
          <button class="work-cat<?= $ci===0?' active':'' ?>" data-img="<?= e($img) ?>" data-cat="<?= e($slug) ?>">
            <span class="idx"><?= str_pad($ci+1,2,'0',STR_PAD_LEFT) ?></span><?= e($label) ?>
          </button>
        <?php $ci++; endforeach; ?>
      </div>
      <div>
        <div class="work-stage" id="workStage">
          <?php $first = reset($catFirst); ?>
          <img class="ws-img<?= $first?' show':'' ?>" id="wsImg" src="<?= e($first ?: '') ?>" alt="" <?= $first?'':'style="display:none"' ?>>
          <div class="ws-ph" id="wsPh" <?= $first?'style="display:none"':'' ?>>Görseller panelden yüklendiğinde<br>işlerimiz burada görünecek</div>
          <span class="ws-frame"></span>
          <a href="#galeri" class="ws-go" aria-label="Galeriye git"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>
        <div class="work-foot">
          <span class="wf-label" id="wfLabel"><?= e($first ? cat_label(array_key_first($catFirst)) : 'Portföy hazırlanıyor') ?></span>
          <div class="work-nav">
            <button id="workPrev" aria-label="Önceki">‹</button>
            <button id="workNext" aria-label="Sonraki">›</button>
          </div>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="work-empty rv">
      <span class="we-quote">“Her etkinlik kendi hikâyesiyle tasarlanır.”</span>
      <p>Yeni kurulumlarımızın kareleri çok yakında burada olacak. Dilerseniz hemen ücretsiz keşif için bize ulaşın.</p>
      <div class="we-actions">
        <a href="#iletisim" class="btn btn-gold">Teklif Al <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
        <?php if ($ig): ?><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener" class="btn">Instagram</a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ── Galeri grid ── -->
<section class="gallery" id="galeri">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(04)</span> Galeri</span>
        <h2 style="margin-top:1.2rem">Tüm <em>kareler</em></h2>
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
        <figcaption class="g-meta"><b><?= e($g['caption'] ?: cat_label($g['category'])) ?></b><span><?= e(cat_label($g['category'])) ?></span></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="g-empty rv"><b>Kareler çok yakında</b><p>Yeni kurulumlarımızı yakında burada paylaşacağız.</p></div>
    <?php endif; ?>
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
      <?php foreach ($faqs as $i => $f): ?>
        <details class="faq-item rv"<?= $i===0?' open':'' ?>>
          <summary><?= e($f[0]) ?><span class="fi-plus">+</span></summary>
          <div class="faq-a"><p><?= e($f[1]) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (!empty($blogPosts)): ?>
<!-- ── Blog ── -->
<section class="blog-home" id="blog">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker">Blog</span>
        <h2 style="margin-top:1.2rem">Güncel <em>yazılar</em></h2>
      </div>
      <p><a href="/blog.php" class="linkline">Tüm yazılar →</a></p>
    </div>
    <div class="blog-grid">
      <?php foreach ($blogPosts as $p): ?>
      <a href="<?= e(post_url($p['slug'])) ?>" class="blog-card rv">
        <div class="bc-img"><?php if($p['image']):?><img src="<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy"><?php endif;?></div>
        <div class="bc-body">
          <time><?= e(date('d.m.Y', strtotime($p['created_at']))) ?></time>
          <h3><?= e($p['title']) ?></h3>
          <p><?= e($p['excerpt'] ?: excerpt_of($p['content'],120)) ?></p>
          <span class="bc-more">Devamını oku →</span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($ig):
  $igLive  = ig_media(8);                         // canlı gönderiler (token varsa)
  $igShots = $igLive ?: array_map(fn($g) => [     // yoksa galeriden
      'image'     => $g['image'],
      'permalink' => 'https://instagram.com/' . $ig,
      'caption'   => $g['caption'] ?? '',
  ], array_slice($gallery, 0, 8));
?>
<!-- ── Instagram ── -->
<section class="ig-section<?= $igShots ? '' : ' ig-empty' ?>" id="instagram">
  <div class="wrap">
    <div class="ig-head rv">
      <span class="kicker">Instagram</span>
      <h2 style="margin-top:1rem">@<?= e($ig) ?><em> bizi takip edin</em></h2>
      <p>En yeni kurulumlarımızı, sahne arkasını ve mutlu anları Instagram'da paylaşıyoruz.</p>
      <a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener" class="btn btn-gold ig-follow"><?= social_svg('instagram') ?> Takip Et</a>
    </div>
    <?php if ($igShots): ?>
    <div class="ig-grid rv">
      <?php foreach ($igShots as $g): ?>
      <a href="<?= e($g['permalink'] ?? ('https://instagram.com/' . $ig)) ?>" target="_blank" rel="noopener" class="ig-cell" aria-label="Instagram'da görüntüle">
        <img src="<?= e($g['image']) ?>" alt="<?= e(($g['caption'] ?? '') ?: $siteName) ?>" loading="lazy">
        <span class="ig-ov"><?= social_svg('instagram') ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ── CTA ── -->
<section class="cta">
  <div class="wrap cta-in rv">
    <span class="kicker">Başlayalım</span>
    <h2>Hayalinizi <em>kuralım</em></h2>
    <p><?= e(get_setting('cta_text', 'Etkinliğiniz için ücretsiz keşif ve konsept görüşmesi alın.')) ?></p>
    <div class="hero-actions" style="justify-content:center">
      <a href="#iletisim" class="btn btn-gold">Teklif Al <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
      <?php if ($waNum): ?><a href="<?= e(whatsapp_link('Merhaba, etkinlik tasarımı için bilgi almak istiyorum.')) ?>" target="_blank" rel="noopener" class="btn">WhatsApp</a><?php endif; ?>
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
        <?php $socs = social_channels(); if ($socs): ?>
        <div class="c-row">
          <span class="lbl">Sosyal Medya & Hızlı İletişim</span>
          <div class="socials">
            <?php foreach ($socs as $s): ?>
              <a href="<?= e($s['url']) ?>"<?= $s['type']==='whatsapp'?'':' target="_blank"' ?> rel="noopener" class="soc soc-<?= e($s['type']) ?>" title="<?= e($s['label']) ?>" aria-label="<?= e($s['label']) ?>"><?= social_svg($s['type']) ?></a>
            <?php endforeach; ?>
            <?php if ($phone): ?><a href="tel:<?= e(phone_raw($phone)) ?>" class="soc soc-phone" title="Telefon" aria-label="Telefon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6 19.8 19.8 0 01-3.1-8.7A2 2 0 014.1 2h3a2 2 0 012 1.7c.1.9.3 1.8.7 2.7a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.4-1.2a2 2 0 012.1-.5c.9.4 1.8.6 2.7.7a2 2 0 011.7 2z"/></svg></a><?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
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
<?php include __DIR__ . '/partials/footer.php'; ?>

<div class="lb" id="lb">
  <button class="lb-x" id="lbClose">(kapat)</button>
  <button class="lb-nav lb-prev" id="lbPrev" aria-label="Önceki">‹</button>
  <img src="" alt="" id="lbImg">
  <button class="lb-nav lb-next" id="lbNext" aria-label="Sonraki">›</button>
</div>

<script src="/js/main.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
