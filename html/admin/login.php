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
        } elseif (hash_equals(hash('sha256', ADMIN_PASSWORD), hash('sha256', trim(post_str('password'))))) {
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
  <link rel="stylesheet" href="/css/admin.css?v=<?= ASSET_VER ?>">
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
        <label for="password">Şifre</label>
        <div class="pw">
          <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" autocapitalize="none" spellcheck="false" required autofocus>
          <button type="button" class="pw-eye" id="eye" aria-pressed="false" aria-label="Şifreyi göster" title="Şifreyi göster" hidden>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="pw-slash" d="M4 20 20 4"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block" style="margin-top:.4rem">Giriş Yap</button>
    </form>
    <?php endif; ?>
    <p style="margin-top:1.4rem;font-size:.85rem"><a href="/" style="color:var(--gold-dk)">← Siteye Dön</a></p>
  </div>
</div>
<script src="/js/admin-login.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
