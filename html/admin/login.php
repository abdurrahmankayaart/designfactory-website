<?php
require_once __DIR__ . '/../config.php';
session_start();
if (is_admin()) redirect('/admin/index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $now = time();
    $attempts = array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $now - $t < 600);
    if (count($attempts) >= 5) {
        $error = 'Çok fazla başarısız deneme. 10 dakika bekleyin.';
    } elseif (hash_equals(ADMIN_PASSWORD, $_POST['password'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['admin_time'] = $now;
        unset($_SESSION['login_attempts']);
        redirect('/admin/index.php');
    } else {
        $attempts[] = $now;
        $_SESSION['login_attempts'] = $attempts;
        $error = 'Hatalı şifre. (' . count($attempts) . '/5)';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Yönetim Girişi</title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..600;1,6..96,400..600&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body class="admin-body">
<div class="admin-login">
  <div class="login-box">
    <div style="font-size:2.2rem;margin-bottom:.4rem">🔐</div>
    <h1>Yönetim Paneli</h1>
    <p class="login-sub"><?= e(get_setting('site_name', 'Düğün Organizasyon')) ?></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group" style="text-align:left">
        <label>Şifre</label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary btn-block" style="margin-top:.4rem">Giriş Yap</button>
    </form>
    <p style="margin-top:1.4rem;font-size:.85rem"><a href="/" style="color:var(--accent-dk)">← Siteye Dön</a></p>
  </div>
</div>
</body>
</html>
