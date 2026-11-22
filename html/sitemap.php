<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/xml; charset=utf-8');
$base = SITE_URL;
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc><?= e($base) ?>/</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>
  <url><loc><?= e($base) ?>/gizlilik.php</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
</urlset>
