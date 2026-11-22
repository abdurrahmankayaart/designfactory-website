<?php
// ─────────────────────────────────────────────────────────────
//  Düğün Organizasyon — Yapılandırma, veritabanı, yardımcılar
// ─────────────────────────────────────────────────────────────
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'dugundb');
define('DB_USER', getenv('DB_USER') ?: 'dugunuser');
define('DB_PASS', getenv('DB_PASS') ?: 'guclu-sifre-degistir');
define('ADMIN_PASSWORD', getenv('ADMIN_PASSWORD') ?: 'admin123');
define('SITE_URL', rtrim(getenv('SITE_URL') ?: 'http://localhost:3000', '/'));
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('ASSET_VER', '4');  // tüm sayfalarda tek cache-busting sürümü

// ── Galeri / hizmet kategorileri (slug => Görünen ad) ──────────
const CATEGORIES = [
    'arka-plan' => 'Arka Plan & Fon',
    'sahne'     => 'Sahne & Platform',
    'zemin'     => 'Zemin Kaplama',
    'masa'      => 'Masa Dekoru',
    'sandalye'  => 'Sandalye & Oturma',
    'isik'      => 'Işık & Aydınlatma',
    'cicek'     => 'Çiçek & Süsleme',
    'genel'     => 'Genel',
];

function cat_label(string $slug): string {
    return CATEGORIES[$slug] ?? 'Genel';
}

// ── Oturum çerezi güvenlik bayrakları (session_start'tan ÖNCE) ──
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    ini_set('session.cookie_secure', '1');
}

// ── PDO bağlantısı ─────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

// ── Şema otomatik kurulumu ─────────────────────────────────────
// Coolify gibi ortamlarda initdb bind-mount güvenilir çalışmadığı için,
// tablolar yoksa uygulama şemayı (tablolar + varsayılan içerik) kendisi kurar.
function ensure_schema(): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $have = false;
    try { db()->query('SELECT 1 FROM settings LIMIT 1'); $have = true; }
    catch (Throwable) { /* tablolar yok → şemayı yükle */ }

    if (!$have) {
        foreach ([dirname(__DIR__) . '/database/schema.sql', __DIR__ . '/schema.sql'] as $file) {
            if (is_file($file)) {
                $sql = file_get_contents($file);
                if ($sql) {
                    try { db()->exec($sql); } catch (Throwable $e) { error_log('Şema kurulum hatası: ' . $e->getMessage()); }
                }
                break;
            }
        }
    }
}

// ── Ayar okuma/yazma ───────────────────────────────────────────
function get_all_settings(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $rows = db()->query('SELECT `key`, `value` FROM settings')->fetchAll();
        return $cache = array_column($rows, 'value', 'key');
    } catch (Throwable) { return $cache = []; }
}

function get_setting(string $key, string $default = ''): string {
    $all = get_all_settings();
    $v = $all[$key] ?? '';
    return $v !== '' ? $v : $default;
}

function set_setting(string $key, string $value): void {
    db()->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?)
                   ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)')->execute([$key, $value]);
}

// ── Yardımcı fonksiyonlar ──────────────────────────────────────
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $url): void { header('Location: ' . $url); exit; }

function slugify(string $text): string {
    $tr = ['ş'=>'s','Ş'=>'S','ı'=>'i','İ'=>'I','ğ'=>'g','Ğ'=>'G','ü'=>'u','Ü'=>'U','ö'=>'o','Ö'=>'O','ç'=>'c','Ç'=>'C'];
    $text = strtolower(strtr($text, $tr));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    return preg_replace('/[\s-]+/', '-', trim($text));
}

// Telefonu sadece rakam+ olarak döndür (tel: linki)
function phone_raw(string $v): string { return preg_replace('/[^0-9+]/', '', $v); }

// WhatsApp linki (sadece rakamlar)
function whatsapp_link(string $text = ''): string {
    $num = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
    if (!$num) return '#';
    $url = 'https://wa.me/' . $num;
    if ($text) $url .= '?text=' . rawurlencode($text);
    return $url;
}

// Instagram kullanıcı adını URL / @handle'dan normalize et
function ig_handle(string $v): string {
    $v = trim($v);
    if ($v === '') return '';
    if (preg_match('~instagram\.com/([A-Za-z0-9._]+)~i', $v, $m)) return $m[1];
    return ltrim($v, '@');
}

function ga_snippet(): string {
    $id = get_setting('ga_id', '');
    if (!$id || !preg_match('/^G-[A-Z0-9]+$/', $id)) return '';
    $id = e($id);
    return "<script async src=\"https://www.googletagmanager.com/gtag/js?id=$id\"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','$id');</script>";
}

// ── CSRF ───────────────────────────────────────────────────────
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Geçersiz istek (CSRF doğrulaması başarısız).');
    }
}

// ── Admin oturumu ──────────────────────────────────────────────
function is_admin(): bool { return !empty($_SESSION['admin']); }

function require_admin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!is_admin()) redirect('/admin/login.php');
}

// ── Görsel yükleme ─────────────────────────────────────────────
function upload_image(array $file, string $prefix = 'img'): ?string {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 25 * 1024 * 1024) return null;

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!isset($allowed[$mime])) return null;

    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0777, true);
    $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return null;
    resize_image_file($dest);
    return '/uploads/' . $name;
}

function delete_upload(?string $path): void {
    if (!$path) return;
    $real = UPLOAD_DIR . '/' . basename($path);
    if (str_starts_with($path, '/uploads/') && is_file($real)) @unlink($real);
}

// Yüklenen görseli web boyutuna küçült (GD) — yerinde yeniden kaydeder
function resize_image_file(string $abs, int $max = 1600, int $q = 78): void {
    if (!function_exists('imagecreatetruecolor') || !is_file($abs)) return;
    $info = @getimagesize($abs);
    if (!$info) return;
    [$w, $h] = $info; $type = $info[2];
    if ($w <= $max && $h <= $max && filesize($abs) < 500 * 1024) return;
    switch ($type) {
        case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($abs); break;
        case IMAGETYPE_PNG:  $src = @imagecreatefrompng($abs);  break;
        case IMAGETYPE_WEBP: $src = @imagecreatefromwebp($abs); break;
        default: return;
    }
    if (!$src) return;
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    if ($type === IMAGETYPE_PNG) { imagealphablending($dst, false); imagesavealpha($dst, true); }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    switch ($type) {
        case IMAGETYPE_PNG:  imagepng($dst, $abs, 6); break;
        case IMAGETYPE_WEBP: imagewebp($dst, $abs, $q); break;
        default: imagejpeg($dst, $abs, $q); break;
    }
    imagedestroy($src); imagedestroy($dst);
}

// ── Basit mail (Brevo SMTP varsa SMTP, yoksa mail() fallback) ──
function send_mail(string $subject, string $htmlBody, ?string $replyTo = null): bool {
    $to = trim((string) getenv('CONTACT_EMAIL')) ?: get_setting('email', '');
    if (!$to) return false;
    $smtp_host = getenv('SMTP_HOST') ?: '';
    $smtp_user = getenv('SMTP_USER') ?: '';
    $smtp_pass = getenv('SMTP_PASS') ?: '';
    $smtp_port = (int)(getenv('SMTP_PORT') ?: 587);
    $smtp_from = getenv('SMTP_FROM') ?: $to;
    $site_name = get_setting('site_name', 'Düğün Organizasyon');

    if ($smtp_host && $smtp_user && $smtp_pass && file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $smtp_host; $mail->SMTPAuth = true;
            $mail->Username = $smtp_user; $mail->Password = $smtp_pass;
            $mail->SMTPSecure = $smtp_port === 465
                ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $smtp_port; $mail->CharSet = 'UTF-8';
            $mail->setFrom($smtp_from, $site_name);
            $mail->addAddress($to);
            if ($replyTo) $mail->addReplyTo($replyTo);
            $mail->isHTML(true);
            $mail->Subject = $subject; $mail->Body = $htmlBody;
            $mail->send();
            return true;
        } catch (Throwable $ex) { error_log('send_mail SMTP: ' . $ex->getMessage()); return false; }
    }
    $headers  = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $site_name <$smtp_from>\r\n";
    if ($replyTo) $headers .= "Reply-To: $replyTo\r\n";
    return @mail($to, $subject, $htmlBody, $headers);
}
