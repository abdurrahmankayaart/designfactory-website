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
        $formMsg = t('form_err');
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
        $formMsg = t('form_ok');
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
  [t('faq1_q'), t('faq1_a')],
  [t('faq2_q'), t('faq2_a')],
  [t('faq3_q'), t('faq3_a')],
  [t('faq4_q'), t('faq4_a')],
  [t('faq5_q'), t('faq5_a')],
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
$ht = tset('hero_title', 'We Design the Event of Your Dreams');
$words = preg_split('/\s+/', trim($ht));
$n = count($words);
$lines = $n <= 2 ? [implode(' ', $words)] : array_map(fn($c)=>implode(' ',$c), array_chunk($words, (int)ceil($n/3)));
?>
<!DOCTYPE html>
<html lang="<?= cur_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($siteName) ?> — <?= e(cur_lang()==='en' ? t('meta_title_suffix') : ($tagline ?: t('meta_title_suffix'))) ?></title>
  <meta name="description" content="<?= e(tset('hero_subtitle','Turn-key event décor for weddings, engagements and special celebrations.')) ?>">
  <link rel="canonical" href="<?= e(SITE_URL) ?>/">
  <meta property="og:title" content="<?= e($siteName) ?> — <?= e($tagline) ?>">
  <meta property="og:description" content="<?= e(tset('hero_subtitle','Turn-key event décor for weddings, engagements and special celebrations.')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="<?= cur_lang()==='en' ? 'en_US' : 'tr_TR' ?>">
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
    <span class="kicker"><?= e(cur_lang()==='en' ? t('tagline_default') : ($tagline ?: t('tagline_default'))) ?></span>
    <h1 class="hero-title">
      <?php foreach ($lines as $ln): ?><span class="ln"><span><?= e($ln) ?></span></span><?php endforeach; ?>
    </h1>
    <p class="hero-sub"><?= e(tset('hero_subtitle','Turn-key event décor for weddings, engagements and special celebrations.')) ?></p>
    <div class="hero-actions">
      <a href="#iletisim" class="btn btn-fill"><?= t('hero_cta') ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
      <a href="#isler" class="btn btn-light"><?= t('hero_works') ?></a>
    </div>
  </div>
  <a href="#hizmetler" class="scroll-cue" aria-label="<?= e(t('scroll_down')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v14M6 13l6 6 6-6"/></svg></a>
</header>

<!-- ── Hakkımızda ── -->
<section class="about" id="hakkimizda">
  <div class="wrap about-grid">
    <div class="about-txt rv">
      <span class="kicker"><?= t('about_kicker') ?></span>
      <h2><?= t('about_h2') ?></h2>
      <p><?= sprintf(t('about_p1'), e($siteName)) ?></p>
      <p><?= t('about_p2') ?></p>
      <div class="about-stats">
        <div><b>2015</b><span><?= t('stat1_lbl') ?></span></div>
        <div><b><?= t('stat2_num') ?></b><span><?= t('stat2_lbl') ?></span></div>
        <div><b><?= t('stat3_num') ?></b><span><?= t('stat3_lbl') ?></span></div>
      </div>
    </div>
    <ul class="about-feats rv rv-d1">
      <li><span class="af-n">01</span><div class="af-t"><b><?= t('feat1_t') ?></b><p><?= t('feat1_d') ?></p></div></li>
      <li><span class="af-n">02</span><div class="af-t"><b><?= t('feat2_t') ?></b><p><?= t('feat2_d') ?></p></div></li>
      <li><span class="af-n">03</span><div class="af-t"><b><?= t('feat3_t') ?></b><p><?= t('feat3_d') ?></p></div></li>
    </ul>
  </div>
</section>

<!-- ── Hizmetler ── -->
<section class="services" id="hizmetler">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(01)</span> <?= t('svc_kicker') ?></span>
        <h2 style="margin-top:1.2rem"><?= t('svc_h2') ?></h2>
      </div>
      <p><?= t('svc_intro') ?></p>
    </div>
    <div class="srv-list">
      <?php foreach ($services as $i => $sv): ?>
      <article class="srv rv">
        <span class="s-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
        <h3><?= e(tsvc($sv['title'])) ?></h3>
        <p><?= e(tsvc($sv['description'])) ?></p>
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
        <span class="kicker"><span class="num">(02)</span> <?= t('proc_kicker') ?></span>
        <h2 style="margin-top:1.2rem"><?= t('proc_h2') ?></h2>
      </div>
      <p><?= t('proc_intro') ?></p>
    </div>
    <div class="steps">
      <?php
      $steps = [
        [t('step1_t'), t('step1_d')],
        [t('step2_t'), t('step2_d')],
        [t('step3_t'), t('step3_d')],
        [t('step4_t'), t('step4_d')],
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
      <span class="kicker"><span class="num">(03)</span> <?= t('works_kicker') ?></span>
      <h2><?= t('works_h2') ?></h2>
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
          <span class="ev-go"><?= (int)$ev['photo_count'] ? ((int)$ev['photo_count'].' '.t('works_photos')) : t('works_detail') ?> <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php elseif ($gallery): ?>
    <div class="work-body rv">
      <div class="work-cats">
        <?php $ci=0; foreach (CATEGORIES as $slug => $label): $img = $catFirst[$slug] ?? ''; ?>
          <button class="work-cat<?= $ci===0?' active':'' ?>" data-img="<?= e($img) ?>" data-cat="<?= e($slug) ?>">
            <span class="idx"><?= str_pad($ci+1,2,'0',STR_PAD_LEFT) ?></span><?= e(tcat($slug)) ?>
          </button>
        <?php $ci++; endforeach; ?>
      </div>
      <div>
        <div class="work-stage" id="workStage">
          <?php $first = reset($catFirst); ?>
          <img class="ws-img<?= $first?' show':'' ?>" id="wsImg" src="<?= e($first ?: '') ?>" alt="" <?= $first?'':'style="display:none"' ?>>
          <div class="ws-ph" id="wsPh" <?= $first?'style="display:none"':'' ?>><?= t('gal_empty_t') ?></div>
          <span class="ws-frame"></span>
          <a href="#galeri" class="ws-go" aria-label="Galeriye git"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>
        <div class="work-foot">
          <span class="wf-label" id="wfLabel"><?= e($first ? tcat(array_key_first($catFirst)) : t('works_prep')) ?></span>
          <div class="work-nav">
            <button id="workPrev" aria-label="Önceki">‹</button>
            <button id="workNext" aria-label="Sonraki">›</button>
          </div>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="work-empty rv">
      <span class="we-quote"><?= t('works_quote') ?></span>
      <p><?= t('works_empty_p') ?></p>
      <div class="we-actions">
        <a href="#iletisim" class="btn btn-gold"><?= t('works_cta') ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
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
        <span class="kicker"><span class="num">(04)</span> <?= t('gal_kicker') ?></span>
        <h2 style="margin-top:1.2rem"><?= t('gal_h2') ?></h2>
      </div>
      <p><?= t('gal_intro') ?></p>
    </div>
    <?php if ($gallery): ?>
    <div class="g-filter rv">
      <button class="active" data-cat="all"><?= t('gal_all') ?></button>
      <?php foreach (CATEGORIES as $slug => $label): if (!isset($usedCats[$slug])) continue; ?>
        <button data-cat="<?= e($slug) ?>"><?= e(tcat($slug)) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="g-grid" id="galleryGrid">
      <?php foreach ($gallery as $g): ?>
      <figure class="g-item rv" data-cat="<?= e($g['category']) ?>" data-full="<?= e($g['image']) ?>">
        <img src="<?= e($g['image']) ?>" alt="<?= e($g['caption'] ?: tcat($g['category'])) ?>" loading="lazy">
        <figcaption class="g-meta"><b><?= e($g['caption'] ?: tcat($g['category'])) ?></b><span><?= e(tcat($g['category'])) ?></span></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="g-empty rv"><b><?= t('gal_empty_t') ?></b><p><?= t('gal_empty_p') ?></p></div>
    <?php endif; ?>
  </div>
</section>

<!-- ── SSS ── -->
<section class="faq" id="sss">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(05)</span> <?= t('faq_kicker') ?></span>
        <h2 style="margin-top:1.2rem"><?= t('faq_h2') ?></h2>
      </div>
      <p><?= t('faq_intro') ?></p>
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
        <span class="kicker"><?= t('nav_blog') ?></span>
        <h2 style="margin-top:1.2rem"><?= cur_lang()==='en' ? 'Latest <em>posts</em>' : 'Güncel <em>yazılar</em>' ?></h2>
      </div>
      <p><a href="/blog.php" class="linkline"><?= cur_lang()==='en' ? 'All posts →' : 'Tüm yazılar →' ?></a></p>
    </div>
    <div class="blog-grid">
      <?php foreach ($blogPosts as $p): ?>
      <a href="<?= e(post_url($p['slug'])) ?>" class="blog-card rv">
        <div class="bc-img"><?php if($p['image']):?><img src="<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy"><?php endif;?></div>
        <div class="bc-body">
          <time><?= e(date('d.m.Y', strtotime($p['created_at']))) ?></time>
          <h3><?= e($p['title']) ?></h3>
          <p><?= e($p['excerpt'] ?: excerpt_of($p['content'],120)) ?></p>
          <span class="bc-more"><?= cur_lang()==='en' ? 'Read more →' : 'Devamını oku →' ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($ig):
  $igShots  = ig_media(8);   // canlı IG gönderileri (Graph API token'ı varsa); yoksa resmi embed'ler gösterilir
  $igVenues = ['Elite World Hotel', 'Sheraton Esenyurt', 'Livia', 'Lionel Hotel', 'Henna Night'];
  // Tokensız: Instagram resmi gönderi embed kodları (yeni gönderi çıkınca buradan güncelle)
  $igPosts  = ['De2rAC1DTjU', 'DbZMVqCsLG4', 'Deyl5-VjUlG', 'DexX_1djQx9', 'DeWvGcnjK-O', 'DdreHq5DEAY', 'Ddrdr5mjHYx', 'DdrdCeHDE-8', 'DcuA-3XDYTY'];
?>
<!-- ── Instagram ── -->
<section class="ig-section" id="instagram">
  <div class="wrap">
    <div class="ig-head rv">
      <span class="kicker"><?= t('ig_kicker') ?></span>
      <h2 style="margin-top:1rem">@<?= e($ig) ?><em> <?= t('ig_follow_suffix') ?></em></h2>
      <p><?= t('ig_intro') ?></p>
      <a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener" class="btn btn-gold ig-follow"><?= social_svg('instagram') ?> <?= t('ig_follow') ?></a>
    </div>
    <?php if ($igShots): ?>
    <div class="ig-grid rv">
      <?php foreach ($igShots as $g): ?>
      <a href="<?= e($g['permalink'] ?? ('https://instagram.com/' . $ig)) ?>" target="_blank" rel="noopener" class="ig-cell" aria-label="Instagram">
        <img src="<?= e($g['image']) ?>" alt="<?= e(($g['caption'] ?? '') ?: $siteName) ?>" loading="lazy">
        <span class="ig-ov"><?= social_svg('instagram') ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php elseif ($igPosts): ?>
    <div class="ig-embeds rv">
      <?php foreach ($igPosts as $code): ?>
      <blockquote class="instagram-media ig-embed" data-instgrm-permalink="https://www.instagram.com/p/<?= e($code) ?>/" data-instgrm-version="14"></blockquote>
      <?php endforeach; ?>
    </div>
    <script async src="https://www.instagram.com/embed.js"></script>
    <div class="ig-venues rv rv-d1">
      <span class="ig-venues-lbl"><?= t('ig_venues_lbl') ?></span>
      <div class="ig-venues-row">
        <?php foreach ($igVenues as $v): ?><span class="ig-chip"><?= e($v) ?></span><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ── CTA ── -->
<section class="cta">
  <div class="wrap cta-in rv">
    <span class="kicker"><?= t('cta_kicker') ?></span>
    <h2><?= t('cta_h2') ?></h2>
    <p><?= e(tset('cta_text', 'Get a free consultation and concept session for your event.')) ?></p>
    <div class="hero-actions" style="justify-content:center">
      <a href="#iletisim" class="btn btn-gold"><?= t('cta_quote') ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></a>
      <?php if ($waNum): ?><a href="<?= e(whatsapp_link(t('wa_text'))) ?>" target="_blank" rel="noopener" class="btn"><?= t('cta_wa') ?></a><?php endif; ?>
    </div>
  </div>
</section>

<!-- ── İletişim ── -->
<section class="contact" id="iletisim">
  <div class="wrap">
    <div class="sec-head rv">
      <div>
        <span class="kicker"><span class="num">(06)</span> <?= t('con_kicker') ?></span>
        <h2 style="margin-top:1.2rem"><?= t('con_h2') ?></h2>
      </div>
      <p><?= t('con_intro') ?></p>
    </div>
    <div class="contact-grid">
      <div class="c-info rv">
        <?php if ($phone): ?><div class="c-row"><span class="lbl"><?= t('lbl_phone') ?></span><a href="tel:<?= e(phone_raw($phone)) ?>"><?= e($phone) ?></a></div><?php endif; ?>
        <?php if (get_setting('email','')): ?><div class="c-row"><span class="lbl"><?= t('lbl_email') ?></span><a href="mailto:<?= e(get_setting('email')) ?>"><?= e(get_setting('email')) ?></a></div><?php endif; ?>
        <?php if ($ig): ?><div class="c-row"><span class="lbl"><?= t('lbl_instagram') ?></span><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e($ig) ?></a></div><?php endif; ?>
        <?php if ($addr): ?><div class="c-row"><span class="lbl"><?= t('lbl_location') ?></span><span><?= e($addr) ?></span></div><?php endif; ?>
        <div class="c-row"><span class="lbl"><?= t('lbl_hours') ?></span><span style="font-size:1.1rem"><?= e(get_setting('working_hours','Her gün 09:00 – 20:00')) ?></span></div>
        <?php $socs = social_channels(); if ($socs): ?>
        <div class="c-row">
          <span class="lbl"><?= t('lbl_social') ?></span>
          <div class="socials">
            <?php foreach ($socs as $s): ?>
              <a href="<?= e($s['url']) ?>"<?= $s['type']==='whatsapp'?'':' target="_blank"' ?> rel="noopener" class="soc soc-<?= e($s['type']) ?>" title="<?= e($s['label']) ?>" aria-label="<?= e($s['label']) ?>"><?= social_svg($s['type']) ?></a>
            <?php endforeach; ?>
            <?php if ($phone): ?><a href="tel:<?= e(phone_raw($phone)) ?>" class="soc soc-phone" title="<?= e(t('lbl_phone')) ?>" aria-label="<?= e(t('lbl_phone')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6 19.8 19.8 0 01-3.1-8.7A2 2 0 014.1 2h3a2 2 0 012 1.7c.1.9.3 1.8.7 2.7a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.4-1.2a2 2 0 012.1-.5c.9.4 1.8.6 2.7.7a2 2 0 011.7 2z"/></svg></a><?php endif; ?>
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
          <div class="fg"><label><?= t('form_name') ?></label><input type="text" name="name" class="ctrl" required value="<?= e($_POST['name'] ?? '') ?>"></div>
          <div class="form-row">
            <div class="fg"><label><?= t('form_phone') ?></label><input type="tel" name="phone" class="ctrl" value="<?= e($_POST['phone'] ?? '') ?>"></div>
            <div class="fg"><label><?= t('form_email') ?></label><input type="email" name="email" class="ctrl" value="<?= e($_POST['email'] ?? '') ?>"></div>
          </div>
          <div class="form-row">
            <div class="fg"><label><?= t('form_etype') ?></label>
              <select name="event_type" class="ctrl">
                <option value=""><?= t('form_select') ?></option>
                <option><?= t('opt_wedding') ?></option><option><?= t('opt_engagement') ?></option><option><?= t('opt_proposal') ?></option>
                <option><?= t('opt_henna') ?></option><option><?= t('opt_birthday') ?></option><option><?= t('opt_corporate') ?></option><option><?= t('opt_other') ?></option>
              </select>
            </div>
            <div class="fg"><label><?= t('form_date') ?></label><input type="date" name="event_date" class="ctrl" value="<?= e($_POST['event_date'] ?? '') ?>"></div>
          </div>
          <div class="fg"><label><?= t('form_msg') ?></label><textarea name="message" class="ctrl" placeholder="<?= e(t('form_msg_ph')) ?>"><?= e($_POST['message'] ?? '') ?></textarea></div>
          <button type="submit" class="btn btn-fill btn-block"><?= t('form_submit') ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg></button>
          <p class="form-note"><?= t('form_note') ?> <a href="/gizlilik.php<?= lang_q() ?>"><?= t('kvkk') ?></a>.</p>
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
