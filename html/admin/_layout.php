<?php
require_once __DIR__ . '/../config.php';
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
    try { return (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read=0')->fetchColumn(); }
    catch (Throwable) { return 0; }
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
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..600;1,6..96,400..600&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body class="admin-body">
<div class="admin-mobile-top">
  <button id="sbToggle" aria-label="Menü"><span></span><span></span><span></span></button>
  <strong style="font-family:var(--serif)"><?= e($name) ?></strong>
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

function admin_footer(): void {
    ?>
  </main>
</div>
<script>
  const sb = document.getElementById('adminSidebar');
  const ov = document.getElementById('sbOverlay');
  document.getElementById('sbToggle')?.addEventListener('click', () => { sb.classList.add('open'); ov.classList.add('open'); });
  ov?.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('open'); });
  document.querySelectorAll('form[data-confirm]').forEach(f =>
    f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
</script>
</body>
</html>
<?php
}
