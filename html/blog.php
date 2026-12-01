<?php
require_once __DIR__ . '/config.php';
ensure_schema();
$siteName = get_setting('site_name', 'Design Factory');
$tagline  = get_setting('site_tagline', '');
$phone    = get_setting('phone', '');
$waNum    = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
$ig       = ig_handle(get_setting('instagram', ''));
$addr     = get_setting('address', '');
$navHome  = '/';
try { $posts = db()->query('SELECT * FROM posts WHERE published=1 ORDER BY created_at DESC, id DESC')->fetchAll(); }
catch (Throwable) { $posts = []; }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Blog — <?= e($siteName) ?></title>
  <meta name="description" content="<?= e($siteName) ?> blog: etkinlik tasarımı, düğün ve nişan dekorundan ilham veren işler, ipuçları ve güncel içerikler.">
  <link rel="canonical" href="<?= e(SITE_URL) ?>/blog.php">
  <meta property="og:title" content="Blog — <?= e($siteName) ?>">
  <meta property="og:description" content="Etkinlik tasarımı ve dekordan ilham veren yazılar.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= e(SITE_URL) ?>/blog.php">
  <meta property="og:image" content="<?= e(SITE_URL) ?>/og-image.jpg?v=<?= ASSET_VER ?>">
  <meta name="theme-color" content="#E8E6EC">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..600;1,6..96,400..600&family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <?= ga_snippet() ?>
</head>
<body>
<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="blog-page">
  <div class="wrap">
    <div class="blog-hero rv in">
      <span class="kicker" style="justify-content:center">Blog</span>
      <h1>Güncel <em>yazılar</em></h1>
      <p>Etkinlik tasarımı, düğün ve nişan dekorundan ilham veren işler ve ipuçları.</p>
    </div>
    <?php if ($posts): ?>
    <div class="blog-grid">
      <?php foreach ($posts as $p): ?>
      <a href="<?= e(post_url($p['slug'])) ?>" class="blog-card">
        <div class="bc-img"><?php if($p['image']):?><img src="<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy"><?php endif;?></div>
        <div class="bc-body">
          <time datetime="<?= e(date('Y-m-d', strtotime($p['created_at']))) ?>"><?= e(date('d.m.Y', strtotime($p['created_at']))) ?></time>
          <h3><?= e($p['title']) ?></h3>
          <p><?= e($p['excerpt'] ?: excerpt_of($p['content'],130)) ?></p>
          <span class="bc-more">Devamını oku →</span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="blog-empty"><b>Henüz yazı yok</b><p>Çok yakında burada etkinliklerimizden ve tasarımlarımızdan yazılar paylaşacağız.</p></div>
    <?php endif; ?>
  </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
<script src="/js/main.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
