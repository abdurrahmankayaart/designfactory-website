<?php
require_once __DIR__ . '/config.php';
ensure_schema();
$siteName = get_setting('site_name', 'Design Factory');
$email = get_setting('email', '');
$phone = get_setting('phone', '');
?>
<!DOCTYPE html>
<html lang="<?= cur_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= t('kvkk') ?> — <?= e($siteName) ?></title>
  <meta name="robots" content="index,follow">
  <link rel="canonical" href="<?= e(SITE_URL) ?>/gizlilik.php">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
  <a href="/<?= lang_q() ?>" class="back">← <?= e($siteName) ?></a>
  <h1><?= t('lg_h1') ?></h1>
  <p class="upd"><?= t('lg_updated') ?> <?= date('d.m.Y') ?></p>

  <h2><?= t('lg_s1') ?></h2>
  <p><?= sprintf(t('lg_p1'), e($siteName)) ?></p>

  <h2><?= t('lg_s2') ?></h2>
  <p><?= t('lg_p2') ?></p>
  <ul>
    <li><?= t('lg_l2a') ?></li>
    <li><?= t('lg_l2b') ?></li>
    <li><?= t('lg_l2c') ?></li>
  </ul>

  <h2><?= t('lg_s3') ?></h2>
  <ul>
    <li><?= t('lg_l3a') ?></li>
    <li><?= t('lg_l3b') ?></li>
    <li><?= t('lg_l3c') ?></li>
  </ul>

  <h2><?= t('lg_s4') ?></h2>
  <p><?= t('lg_p4') ?></p>

  <h2><?= t('lg_s5') ?></h2>
  <p><?= t('lg_p5') ?></p>

  <h2><?= t('lg_s6') ?></h2>
  <p><?= t('lg_p6') ?></p>

  <h2><?= t('lg_s7') ?></h2>
  <p><?= t('lg_p7') ?></p>
  <ul>
    <?php if ($phone): ?><li><?= t('lbl_phone') ?>: <?= e($phone) ?></li><?php endif; ?>
    <?php if ($email): ?><li><?= t('lbl_email') ?>: <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
    <li><?= t('lg_wa') ?></li>
  </ul>

  <p style="margin-top:2.4rem"><a href="/<?= lang_q() ?>">← <?= t('back_home') ?></a></p>
</div>
</body>
</html>
