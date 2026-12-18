<?php
require_once __DIR__ . '/config.php';
ensure_schema();

$slug = preg_replace('/[^A-Za-z0-9-]/', '', $_GET['slug'] ?? '');
$event = null;
if ($slug !== '') {
    $st = db()->prepare('SELECT * FROM events WHERE slug=?');
    $st->execute([$slug]);
    $event = $st->fetch();
}
if (!$event) { http_response_code(404); include __DIR__ . '/404.php'; exit; }

$imgs = db()->prepare('SELECT * FROM event_images WHERE event_id=? ORDER BY sort_order, id');
$imgs->execute([$event['id']]);
$imgs = $imgs->fetchAll();

$siteName = get_setting('site_name', 'Design Factory');
$tagline  = get_setting('site_tagline', '');
$phone    = get_setting('phone', '');
$waNum    = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
$ig       = ig_handle(get_setting('instagram', ''));
$addr     = get_setting('address', '');
$navHome  = '/';

$sub   = trim(($event['venue'] ?: '') . ($event['venue'] && $event['event_year'] ? ' · ' : '') . ($event['event_year'] ?: ''));
$cover = $event['cover'] ?: ($imgs[0]['image'] ?? '');
$desc  = $event['description'] ? excerpt_of($event['description'], 160) : trim($event['title'] . ($sub ? ' · ' . $sub : '') . ' — ' . $siteName . ' ' . t('ev_from') . '.');
$img   = $cover ? SITE_URL . $cover : SITE_URL . '/og-image.jpg';
?>
<!DOCTYPE html>
<html lang="<?= cur_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($event['title']) ?><?= $sub ? ' · ' . e($sub) : '' ?> — <?= e($siteName) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <link rel="canonical" href="<?= e(SITE_URL . event_url($event['slug'])) ?>">
  <meta property="og:title" content="<?= e($event['title']) ?><?= $sub ? ' · ' . e($sub) : '' ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta property="og:type" content="article">
  <meta property="og:url" content="<?= e(SITE_URL . event_url($event['slug'])) ?>">
  <meta property="og:image" content="<?= e($img) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#E8E6EC">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <script type="application/ld+json">
  <?= json_encode([
    '@context'=>'https://schema.org','@type'=>'ImageGallery',
    'name'=>$event['title'] . ($sub ? ' · ' . $sub : ''),
    'description'=>$desc,
    'url'=>SITE_URL . event_url($event['slug']),
    'image'=>$img,
    'isPartOf'=>['@type'=>'WebSite','name'=>$siteName,'url'=>SITE_URL.'/'],
  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
  </script>
  <?= ga_snippet() ?>
</head>
<body class="nav-solid">
<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="ev-page">
  <header class="ev-hero"<?= $cover ? ' style="--ev-cover:url(\'' . e($cover) . '\')"' : '' ?>>
    <div class="wrap">
      <a href="/<?= lang_q() ?>#isler" class="post-back">← <?= t('ev_back') ?></a>
      <span class="kicker"><?= t('works_kicker') ?></span>
      <h1><?= e($event['title']) ?></h1>
      <?php if ($sub): ?><p class="ev-hero-sub"><?= e($sub) ?></p><?php endif; ?>
    </div>
  </header>

  <div class="wrap ev-page-body">
    <?php if ($event['description']): ?>
    <div class="ev-desc">
      <?php foreach (preg_split('/\n{2,}/', trim($event['description'])) as $para): $para = trim($para); if ($para === '') continue; ?>
        <p><?= nl2br(e($para)) ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($imgs): ?>
    <div class="g-grid" id="galleryGrid">
      <?php foreach ($imgs as $im): ?>
      <figure class="g-item rv" data-full="<?= e($im['image']) ?>">
        <img src="<?= e($im['image']) ?>" alt="<?= e($event['title']) ?>" loading="lazy">
      </figure>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="g-empty rv"><b><?= t('ev_empty_t') ?></b><p><?= t('ev_empty_p') ?></p></div>
    <?php endif; ?>

    <div style="margin-top:3rem;padding-top:2rem;border-top:1px solid var(--line)">
      <a href="/<?= lang_q() ?>#iletisim" class="btn btn-gold"><?= t('ev_cta') ?></a>
    </div>
  </div>
</main>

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
