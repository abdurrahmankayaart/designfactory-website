<?php
require_once __DIR__ . '/config.php';
ensure_schema();

$slug = preg_replace('/[^A-Za-z0-9-]/', '', $_GET['slug'] ?? '');
$post = null;
if ($slug !== '') {
    $st = db()->prepare('SELECT * FROM posts WHERE slug=? AND published=1');
    $st->execute([$slug]);
    $post = $st->fetch();
}
if (!$post) { http_response_code(404); include __DIR__ . '/404.php'; exit; }

$siteName = get_setting('site_name', 'Design Factory');
$tagline  = get_setting('site_tagline', '');
$phone    = get_setting('phone', '');
$waNum    = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
$ig       = ig_handle(get_setting('instagram', ''));
$addr     = get_setting('address', '');
$navHome  = '/';
$desc     = $post['excerpt'] ?: excerpt_of($post['content'], 160);
$img      = $post['image'] ? SITE_URL . $post['image'] : SITE_URL . '/og-image.jpg';
?>
<!DOCTYPE html>
<html lang="<?= cur_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($post['title']) ?> — <?= e($siteName) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <link rel="canonical" href="<?= e(SITE_URL . post_url($post['slug'])) ?>">
  <meta property="og:title" content="<?= e($post['title']) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta property="og:type" content="article">
  <meta property="og:url" content="<?= e(SITE_URL . post_url($post['slug'])) ?>">
  <meta property="og:image" content="<?= e($img) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#E8E6EC">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <script type="application/ld+json">
  <?= json_encode([
    '@context'=>'https://schema.org','@type'=>'BlogPosting',
    'headline'=>$post['title'],'description'=>$desc,
    'image'=>$img,'datePublished'=>date('c', strtotime($post['created_at'])),
    'mainEntityOfPage'=>SITE_URL . post_url($post['slug']),
    'author'=>['@type'=>'Organization','name'=>$siteName],
    'publisher'=>['@type'=>'Organization','name'=>$siteName,'logo'=>['@type'=>'ImageObject','url'=>SITE_URL.'/img/logo-dark.png']],
  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
  </script>
  <?= ga_snippet() ?>
</head>
<body>
<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="post">
  <div class="wrap post-wrap">
    <a href="/blog.php<?= lang_q() ?>" class="post-back">← <?= t('all_posts') ?></a>
    <div class="post-head">
      <time datetime="<?= e(date('Y-m-d', strtotime($post['created_at']))) ?>"><?= e(date('d.m.Y', strtotime($post['created_at']))) ?></time>
      <h1><?= e($post['title']) ?></h1>
    </div>
    <?php if ($post['image']): ?><div class="post-cover"><img src="<?= e($post['image']) ?>" alt="<?= e($post['title']) ?>"></div><?php endif; ?>
    <div class="post-body">
      <?php foreach (preg_split('/\n{2,}/', trim($post['content'])) as $para): $para = trim($para); if ($para==='') continue; ?>
        <p><?= nl2br(e($para)) ?></p>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:3rem;padding-top:2rem;border-top:1px solid var(--line)">
      <a href="/<?= lang_q() ?>#iletisim" class="btn btn-gold"><?= t('post_cta') ?></a>
    </div>
  </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
<script src="/js/main.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
