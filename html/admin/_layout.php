<?php
require_once __DIR__ . '/../config.php';

// Arka plan isteğinde oturum düşmüşse giriş sayfası yerine anlaşılır bir hata dön
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
    session_start();
    if (!is_admin()) json_out(['ok' => false, 'error' => 'Oturumunuz kapanmış. Sayfayı yenileyip yeniden giriş yapın.'], 401);
}
require_admin();
ensure_schema();

// 12 saat sonra oturumu düşür
if (!empty($_SESSION['admin_time']) && time() - $_SESSION['admin_time'] > 43200) {
    session_destroy();
    redirect('/admin/login.php');
}
header('Cache-Control: no-store, no-cache, must-revalidate');

function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function unread_count(): int {
    try { return (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read=0 AND spam_why=\'\'')->fetchColumn(); }
    catch (Throwable) { return 0; }
}

// "2027-06-12" → "12.06.2027"
function msg_date(string $d): string {
    $t = DateTime::createFromFormat('!Y-m-d', $d);
    return $t ? $t->format('d.m.Y') : $d;
}

function admin_header(string $title): void {
    $name = get_setting('site_name', 'Düğün Organizasyon');
    ?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — Yönetim</title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
  <link rel="stylesheet" href="/css/admin.css?v=<?= ASSET_VER ?>">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
</head>
<body class="admin-body">
<div class="admin-mobile-top">
  <button id="sbToggle" aria-label="Menü"><span></span><span></span><span></span></button>
  <img src="/img/logo-light.png?v=<?= ASSET_VER ?>" alt="<?= e($name) ?>" style="height:26px;width:auto">
</div>
<div class="admin-overlay" id="sbOverlay"></div>
<div class="admin-layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-header">
      <h1><?= e($title) ?></h1>
      <a href="/" target="_blank" class="btn btn-outline btn-sm">Siteyi Gör ↗</a>
    </div>
    <?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="alert alert-<?= $f['type'] === 'danger' ? 'danger' : 'success' ?>"><?= e($f['msg']) ?></div>
    <?php endif; ?>
<?php
}

// $scripts: sayfaya özel dosyalar (html/js altında)
function admin_footer(array $scripts = []): void {
    ?>
  </main>
</div>
<script src="/js/admin.js?v=<?= ASSET_VER ?>"></script>
<?php foreach ($scripts as $js): ?><script src="/js/<?= e($js) ?>?v=<?= ASSET_VER ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
