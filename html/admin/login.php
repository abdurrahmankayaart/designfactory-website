<?php
require_once __DIR__ . '/../config.php';
session_start();
if (is_admin()) redirect('/admin/index.php');
ensure_schema();

$error = '';
$ready = admin_password_ready();
if (!$ready) {
    $error = 'Panel girişi kapalı. Coolify\'da ADMIN_PASSWORD değerini en az 10 karakter olacak şekilde ayarlayıp siteyi yeniden yayınlayın.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        if (!rate_allow('login', 5, 600)) {
            http_response_code(429);
            error_log('Admin login: rate limit exceeded.');
            $error = 'Çok fazla deneme yapıldı. 10 dakika sonra tekrar deneyin.';
        } elseif (hash_equals(hash('sha256', ADMIN_PASSWORD), hash('sha256', post_str('password')))) {
            rate_clear('login');
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['admin_time'] = time();
            redirect('/admin/index.php');
        } else {
            $error = 'Hatalı şifre. 10 dakika içinde en fazla 5 deneme yapabilirsiniz.';
        }
    } catch (Throwable $e) {
        // Sayaç çalışmıyorsa şifre denemesine izin verme
        http_response_code(503);
        error_log('Admin login: ' . $e->getMessage());
        $error = 'Şu an giriş yapılamıyor. Birazdan tekrar deneyin.';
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
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body class="admin-body">
<div class="admin-login">
  <div class="login-box">
    <img src="/img/logo-dark.png?v=<?= ASSET_VER ?>" alt="<?= e(get_setting('site_name','Design Factory')) ?>" style="height:50px;width:auto;margin:0 auto 1rem">
    <p class="login-sub">Yönetim Paneli</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($ready): ?>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group" style="text-align:left">
        <label>Şifre</label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary btn-block" style="margin-top:.4rem">Giriş Yap</button>
    </form>
    <?php endif; ?>
    <p style="margin-top:1.4rem;font-size:.85rem"><a href="/" style="color:var(--gold-dk)">← Siteye Dön</a></p>
  </div>
</div>
</body>
</html>
