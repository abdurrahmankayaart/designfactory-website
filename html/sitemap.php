<?php
require_once __DIR__ . '/config.php';
ensure_schema();
header('Content-Type: application/xml; charset=utf-8');
$base = SITE_URL;
try { $posts = db()->query('SELECT slug, created_at FROM posts WHERE published=1 ORDER BY created_at DESC')->fetchAll(); }
catch (Throwable) { $posts = []; }
try { $sevents = db()->query('SELECT slug, created_at FROM events ORDER BY created_at DESC')->fetchAll(); }
catch (Throwable) { $sevents = []; }
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc><?= e($base) ?>/</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>
  <url><loc><?= e($base) ?>/blog.php</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>
  <?php foreach ($posts as $p): ?>
  <url><loc><?= e($base . post_url($p['slug'])) ?></loc><lastmod><?= e(date('Y-m-d', strtotime($p['created_at']))) ?></lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>
  <?php endforeach; ?>
  <?php foreach ($sevents as $ev): ?>
  <url><loc><?= e($base . event_url($ev['slug'])) ?></loc><lastmod><?= e(date('Y-m-d', strtotime($ev['created_at']))) ?></lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>
  <?php endforeach; ?>
  <url><loc><?= e($base) ?>/gizlilik.php</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
</urlset>
