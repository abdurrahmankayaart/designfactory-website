<?php
require_once __DIR__ . '/config.php';
if (($_GET['k'] ?? '') !== 'go1124') { http_response_code(403); exit('no'); }
set_setting('hero_video', '/video/hero.mp4');
set_setting('hero_image', '/img/hero-poster.jpg');
header('Content-Type: text/plain; charset=utf-8');
echo 'OK hero_video=' . get_setting('hero_video') . ' hero_image=' . get_setting('hero_image');
