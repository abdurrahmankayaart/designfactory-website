<?php
// ─────────────────────────────────────────────────────────────
//  Düğün Organizasyon — Yapılandırma, veritabanı, yardımcılar
// ─────────────────────────────────────────────────────────────
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'dugundb');
define('DB_USER', getenv('DB_USER') ?: 'dugunuser');
define('DB_PASS', getenv('DB_PASS') ?: 'guclu-sifre-degistir');
define('ADMIN_PASSWORD', trim((string) getenv('ADMIN_PASSWORD')));   // boşsa panel girişi kapalı kalır (bkz. admin_password_ready)
define('SITE_URL', rtrim(getenv('SITE_URL') ?: 'http://localhost:3000', '/'));
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('MAIL_AUTOLOAD', dirname(__DIR__) . '/vendor/autoload.php');   // PHPMailer, web kökünün dışında (bkz. Dockerfile)
define('ASSET_VER', '43');  // tüm sayfalarda tek cache-busting sürümü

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

// Kategoriler artık DB'de (panelden yönetilir). CATEGORIES sabiti ilk tohum + yedek.
function all_cats(): array {
    static $c = null;
    if ($c !== null) return $c;
    try {
        $rows = db()->query('SELECT slug,label FROM categories ORDER BY sort_order,id')->fetchAll();
        if ($rows) return $c = array_column($rows, 'label', 'slug');
    } catch (Throwable) {}
    return $c = CATEGORIES;   // tablo yoksa sabitten
}
function cat_rows(): array {
    try { return db()->query('SELECT * FROM categories ORDER BY sort_order,id')->fetchAll(); }
    catch (Throwable) { return []; }
}
function cats_en_map(): array {
    static $m = null;
    if ($m !== null) return $m;
    $m = [];
    foreach (cat_rows() as $r) { if (!empty($r['label_en'])) $m[$r['slug']] = $r['label_en']; }
    return $m;
}
function cat_label(string $slug): string {
    return all_cats()[$slug] ?? 'Genel';
}
function cat_label_en(string $slug): string {
    $m = cats_en_map();
    if (!empty($m[$slug])) return $m[$slug];
    return (defined('CAT_EN') && isset(CAT_EN[$slug])) ? CAT_EN[$slug] : cat_label($slug);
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

    // Eklemeli migrasyon — blog tablosu (mevcut kurulumlara da ekler, idempotent)
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            slug VARCHAR(220) NOT NULL UNIQUE,
            excerpt VARCHAR(400) DEFAULT '',
            content MEDIUMTEXT,
            image VARCHAR(255) DEFAULT '',
            published TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pub (published)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) { error_log('posts migrasyon: ' . $e->getMessage()); }

    // Eklemeli migrasyon — etkinlikler (etkinlik-bazlı portföy: çift adı · mekan · yıl + foto seti)
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            slug VARCHAR(180) NOT NULL UNIQUE,
            venue VARCHAR(160) DEFAULT '',
            event_year VARCHAR(8) DEFAULT '',
            cover VARCHAR(255) DEFAULT '',
            description MEDIUMTEXT,
            featured TINYINT(1) DEFAULT 0,
            sort_order INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ev_sort (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS event_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_id INT NOT NULL,
            image VARCHAR(255) NOT NULL,
            sort_order INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ei_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) { error_log('events migrasyon: ' . $e->getMessage()); }

    // Eklemeli migrasyon — kategoriler (panelden yönetilebilir galeri kategorileri)
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(80) NOT NULL UNIQUE,
            label VARCHAR(120) NOT NULL,
            label_en VARCHAR(120) DEFAULT '',
            sort_order INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cat_sort (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // İlk kurulum: sabit kategorilerden tohumla
        if ((int) db()->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
            $ins = db()->prepare('INSERT INTO categories (slug,label,label_en,sort_order) VALUES (?,?,?,?)');
            $i = 0;
            foreach (CATEGORIES as $slug => $label) {
                $en = (defined('CAT_EN') && isset(CAT_EN[$slug])) ? CAT_EN[$slug] : '';
                $ins->execute([$slug, $label, $en, $i++]);
            }
        }
    } catch (Throwable $e) { error_log('categories migrasyon: ' . $e->getMessage()); }

    // Eklemeli migrasyon — istek sınırlama (admin girişi + iletişim formu)
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS rate_limits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            bucket VARCHAR(30) NOT NULL,
            client CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_rl (bucket, client, created_at),
            INDEX idx_rl_time (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) { error_log('rate_limits migrasyon: ' . $e->getMessage()); }

    // Eklemeli migrasyon — şüpheli mesaj nedeni ('' = normal mesaj). Sütun ilk eklendiğinde eski mesajlar da süzülür.
    try {
        if (!db()->query("SHOW COLUMNS FROM messages LIKE 'spam_why'")->fetch()) {
            db()->exec("ALTER TABLE messages ADD COLUMN spam_why VARCHAR(80) NOT NULL DEFAULT ''");
            $mark = db()->prepare('UPDATE messages SET spam_why=? WHERE id=?');
            foreach (db()->query('SELECT id, name, message FROM messages')->fetchAll() as $m) {
                $why = spam_why_text($m['name'], (string) $m['message']);
                if ($why !== '') $mark->execute([$why, $m['id']]);
            }
        }
    } catch (Throwable $e) { error_log('spam_why migrasyon: ' . $e->getMessage()); }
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

// Veritabanı saati UTC tutulur; panelde Türkiye saatiyle göster
function tr_time(string $utc, string $format = 'd.m.Y H:i'): string {
    try { return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format($format); }
    catch (Throwable) { return ''; }
}

// JSON yanıtı ver ve bitir (panelin arka plan istekleri)
function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
}

// Telefonu WhatsApp biçimine çevir (0532… → 90532…). WhatsApp'a uygun değilse ''.
function wa_number(string $phone): string {
    $d = preg_replace('/\D+/', '', $phone);
    $intl = str_starts_with(trim($phone), '+');
    if (str_starts_with($d, '00')) { $d = substr($d, 2); $intl = true; }
    if (preg_match('/^0?(5\d{9})$/', $d, $m)) return '90' . $m[1];
    if (preg_match('/^905\d{9}$/', $d)) return $d;
    return $intl && !str_starts_with($d, '90') && preg_match('/^\d{8,15}$/', $d) ? $d : '';
}

// Telefonu sadece rakam+ olarak döndür (tel: linki)
function phone_raw(string $v): string { return preg_replace('/[^0-9+]/', '', $v); }

// Blog yazısı URL'i (temiz: /blog/<slug>)
function post_url(string $slug): string { return '/blog/' . rawurlencode($slug); }

// Etkinlik (iş/vaka) URL'i (temiz: /is/<slug>)
function event_url(string $slug): string { return '/is/' . rawurlencode($slug); }

// Metinden kısa özet üret
function excerpt_of(string $text, int $len = 160): string {
    $t = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}

// WhatsApp linki (sadece rakamlar)
function whatsapp_link(string $text = ''): string {
    $num = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
    if (!$num) return '#';
    $url = 'https://wa.me/' . $num;
    if ($text) $url .= '?text=' . rawurlencode($text);
    return $url;
}

// ── Sosyal medya kanalları (ayarlarda dolu olanlar) ────────────
function social_channels(): array {
    $out = [];
    if ($ig = ig_handle(get_setting('instagram', ''))) {
        $out[] = ['type'=>'instagram', 'url'=>'https://instagram.com/'.$ig, 'label'=>'@'.$ig];
    }
    $wa = preg_replace('/\D+/', '', get_setting('whatsapp', ''));
    if ($wa) $out[] = ['type'=>'whatsapp', 'url'=>whatsapp_link('Merhaba, etkinlik tasarımı için bilgi almak istiyorum.'), 'label'=>'WhatsApp'];
    // Opsiyonel — admin panelinden doldurulabilir
    if ($fb = trim(get_setting('facebook', ''))) {
        $url = preg_match('~^https?://~', $fb) ? $fb : 'https://facebook.com/'.ltrim($fb,'@/');
        $out[] = ['type'=>'facebook', 'url'=>$url, 'label'=>'Facebook'];
    }
    if ($tk = trim(get_setting('tiktok', ''))) {
        $url = preg_match('~^https?://~', $tk) ? $tk : 'https://tiktok.com/@'.ltrim($tk,'@/');
        $out[] = ['type'=>'tiktok', 'url'=>$url, 'label'=>'TikTok'];
    }
    if ($yt = trim(get_setting('youtube', ''))) {
        $url = preg_match('~^https?://~', $yt) ? $yt : 'https://youtube.com/@'.ltrim($yt,'@/');
        $out[] = ['type'=>'youtube', 'url'=>$url, 'label'=>'YouTube'];
    }
    return $out;
}

// Sosyal medya ikonu (inline SVG)
function social_svg(string $type): string {
    return match ($type) {
        'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1.1" fill="currentColor" stroke="none"/></svg>',
        'whatsapp'  => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.87 11.87 0 01-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 018.413 3.488 11.82 11.82 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.5 5.245l-.999 3.648 3.998-1.001zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.074-.149-.669-1.611-.916-2.206-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>',
        'facebook'  => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 22v-8h2.6l.4-3h-3V9.1c0-.9.3-1.5 1.6-1.5H17V4.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V11H7.7v3h2.6v8z"/></svg>',
        'tiktok'    => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M16.1 2h-2.8v12.4a2.3 2.3 0 11-2.3-2.3c.2 0 .4 0 .6.1V9.3a5.3 5.3 0 00-.6 0A5.2 5.2 0 1016.2 14.4V8.1a7 7 0 004.1 1.3V6.6a4.1 4.1 0 01-4.2-4.6z"/></svg>',
        'youtube'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.5c-.3-1.1-1-1.9-2.1-2.2C19 5 12 5 12 5s-7 0-8.9.3C2 5.6 1.3 6.4 1 7.5.5 9.3.5 12 .5 12s0 2.7.5 4.5c.3 1.1 1 1.9 2.1 2.2C5 19 12 19 12 19s7 0 8.9-.3c1.1-.3 1.8-1.1 2.1-2.2.5-1.8.5-4.5.5-4.5s0-2.7-.5-4.5zM9.8 15.3V8.7l5.7 3.3z"/></svg>',
        default     => '',
    };
}

// Instagram kullanıcı adını URL / @handle'dan normalize et
function ig_handle(string $v): string {
    $v = trim($v);
    if ($v === '') return '';
    if (preg_match('~instagram\.com/([A-Za-z0-9._]+)~i', $v, $m)) return $m[1];
    return ltrim($v, '@');
}

// ── Instagram canlı grid (Graph API — graph.instagram.com) ─────
function ig_http_get(string $url): ?string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($res !== false && $code >= 200 && $code < 300) ? $res : null;
    }
    return @file_get_contents($url) ?: null;
}

// Token'ı DB'den doğrudan oku (aynı istekte taze olması için)
function ig_get_token(): string {
    try {
        $st = db()->prepare("SELECT `value` FROM settings WHERE `key`='ig_token'");
        $st->execute();
        return trim((string) ($st->fetchColumn() ?: ''));
    } catch (Throwable) { return ''; }
}

// Uzun ömürlü token'ı yenile; başarılıysa yeni token'ı döndürür
function ig_refresh_token(string $token): ?string {
    $url = 'https://graph.instagram.com/refresh_access_token?grant_type=ig_refresh_token&access_token=' . urlencode($token);
    $d = json_decode((string) ig_http_get($url), true);
    if (!empty($d['access_token'])) {
        set_setting('ig_token', $d['access_token']);
        set_setting('ig_token_at', (string) time());
        return $d['access_token'];
    }
    return null;
}

// Son gönderiler: [['image','permalink','caption'], ...]  (1 saat cache, hata/boşsa [])
function ig_media(int $limit = 8): array {
    $token = ig_get_token();
    if ($token === '') return [];

    // 60 gün dolmadan uzun ömürlü token'ı fırsatçı yenile
    $savedAt = (int) get_setting('ig_token_at', '0');
    if ($savedAt && time() - $savedAt > 45 * 86400) {
        if ($new = ig_refresh_token($token)) $token = $new;
    }

    // 1 saat cache (DB'de)
    $cachedAt = (int) get_setting('ig_cache_at', '0');
    if ($cachedAt && time() - $cachedAt < 3600) {
        $c = json_decode(get_setting('ig_cache', '[]'), true);
        if (is_array($c) && $c) return array_slice($c, 0, $limit);
    }

    $url  = 'https://graph.instagram.com/me/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink&limit=' . max(1, $limit) . '&access_token=' . urlencode($token);
    $data = json_decode((string) ig_http_get($url), true);

    if (!isset($data['data']) || !is_array($data['data'])) {
        $c = json_decode(get_setting('ig_cache', '[]'), true);   // hata → son geçerli cache
        return is_array($c) ? array_slice($c, 0, $limit) : [];
    }

    $out = [];
    foreach ($data['data'] as $m) {
        $img = (($m['media_type'] ?? '') === 'VIDEO') ? ($m['thumbnail_url'] ?? '') : ($m['media_url'] ?? '');
        if ($img === '') $img = $m['thumbnail_url'] ?? '';
        if ($img === '' || empty($m['permalink'])) continue;
        $out[] = [
            'image'     => $img,
            'permalink' => $m['permalink'],
            'caption'   => mb_substr((string) ($m['caption'] ?? ''), 0, 140),
        ];
    }
    set_setting('ig_cache', json_encode($out, JSON_UNESCAPED_UNICODE));
    set_setting('ig_cache_at', (string) time());
    return array_slice($out, 0, $limit);
}

function ga_snippet(): string {
    $id = get_setting('ga_id', '');
    if (!$id || !preg_match('/^G-[A-Z0-9]+$/', $id)) return '';
    $id = e($id);
    return "<script async src=\"https://www.googletagmanager.com/gtag/js?id=$id\"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','$id');</script>";
}

// Google Harita: yapıştırılan koddan yalnızca Google embed adresini al (başka HTML/JS siteye geçmez)
function maps_embed_src(string $code): string {
    $code = html_entity_decode(trim($code), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $url  = preg_match('~\bsrc\s*=\s*["\']([^"\']+)["\']~i', $code, $m) ? trim($m[1]) : $code;
    return preg_match('~^https://www\.google\.com/maps(/embed(/v1/[a-z]+)?)?\?[^\s"\'<>]+$~D', $url) ? $url : '';
}

// Formdan metin oku (dizi gönderilirse boş say — aksi halde trim()/hash_equals() 500 verir)
function post_str(string $key): string {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? $v : '';
}

// ── Spam süzgeci ───────────────────────────────────────────────
// İkisi de şüphe nedenini, şüphe yoksa '' döner. Şüpheli mesaj silinmez; panelde ayrı sekmeye düşer.

// İçerik: yabancı bağlantı ya da reklam teklifi. Müşterinin örnek dekor için atabileceği
// Pinterest, Instagram, harita gibi bağlantılar, .tr adresleri ve kendi sayfalarımız serbest.
function spam_why_text(string $name, string $message): string {
    $t   = mb_strtolower($name . "\n" . $message);
    $t   = preg_replace('/[^\s@]+@[^\s@]+/u', ' ', $t) ?? $t;   // e-posta adresi bağlantı sayılmaz
    $own = preg_replace('/^www\./', '', (string) parse_url(SITE_URL, PHP_URL_HOST));
    $ok  = '~(^|\.)(instagram\.com|pinterest\.[a-z.]+|pin\.it|tiktok\.com|youtube\.com|youtu\.be|facebook\.com|wa\.me'
         . '|(maps|drive|photos)\.google\.com|app\.goo\.gl|icloud\.com|wetransfer\.com|we\.tl|canva\.com|dugun\.com'
         . '|gmail\.com|hotmail\.com|outlook\.com|yahoo\.com|tr)$~';

    $link = '~(https?://|www\.)([^\s/?#:<>"\'()]+)([^\s<>"\'()]*)~u';
    preg_match_all($link, $t, $m, PREG_SET_ORDER);
    foreach ($m as [, $scheme, $host, $path]) {
        $host = rtrim(preg_replace('/^www\./', '', $host), '.,;!');
        if ($host === $own) {   // tarayıcıdan kopyalanan adresimiz https'tir ve var olan bir sayfayı gösterir
            if ($scheme !== 'http://' && preg_match('~^/?([.,;!?#]|$|(is|blog)/)~', $path)) continue;
        } elseif (preg_match($ok, $host) || ($host === 'google.com' && str_starts_with($path, '/maps'))) continue;
        return 'İçinde bağlantı var';
    }
    $rest = preg_replace($link, ' ', $t) ?? $t;
    preg_match_all('~(?<![\w.-])(?:[a-z0-9-]+\.)+(?:com|net|org|info|biz|live|xyz|shop|store|io|ru|cn|click|agency|digital)(?!\.?[\w-])~u', $rest, $m);
    foreach ($m[0] as $host) {
        if ($host !== $own && !preg_match($ok, $host)) return 'İçinde bağlantı var';
    }
    if (preg_match('~\bseo\b|search (engine optimi|index)|google\S* (ranking|index)|top google|(first|top) (page )?(of|on) google|backlink'
                 . '|guest post|website\S* (visibility|traffic|ranking|redesign)|online casino|bitcoin|\bcrypto|\bforex\b|viagra~u', $t)) {
        return 'Reklam teklifi';
    }
    return '';
}

// Gönderiliş biçimi: formda hiç tuşa basılmamış/dokunulmamış (bkz. js/main.js) ya da saniyeler içinde gönderilmiş.
function spam_why_visit(): string {
    if (post_str('elle') !== '1') return 'Form elle doldurulmamış';
    if (time() - (int) ($_SESSION['first_visit'] ?? time()) < 4) return 'Form açılır açılmaz gönderilmiş';
    return '';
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
    $token = post_str('csrf_token') ?: ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Geçersiz istek (CSRF doğrulaması başarısız).');
    }
}

// ── İstek sınırlama (IP başına, DB'de) ─────────────────────────
// Oturum çerezine bağlı DEĞİL: çerezi silmek sayacı sıfırlamaz.
function ip_is_public(string $ip): bool {
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

// Site Coolify proxy'sinin arkasında. Gerçek adres, proxy'nin yazdığı SON
// X-Forwarded-For değeridir; önceki değerleri ziyaretçi uydurabilir.
function client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!ip_is_public($ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $last  = trim(end($parts));
        if (filter_var($last, FILTER_VALIDATE_IP)) $ip = $last;
    }
    return $ip;
}

// IP düz metin saklanmaz; IPv6'da /64 bloğu tek ziyaretçi sayılır
function client_key(): string {
    $ip  = client_ip();
    $bin = @inet_pton($ip);
    if ($bin !== false && strlen($bin) === 16) {
        $mapped = str_repeat("\0", 10) . "\xff\xff";
        $ip = str_starts_with($bin, $mapped) ? (string) inet_ntop(substr($bin, 12)) : bin2hex(substr($bin, 0, 8));
    }
    return hash_hmac('sha256', $ip, DB_PASS);
}

// Bu istek sınırın içindeyse true. Önce kaydedip sonra sayar: aynı anda gelen
// istekler de sınırı aşamaz. Reddedilen istek kaydedilmez, bekleme süresi uzamaz.
function rate_allow(string $bucket, int $max, int $seconds): bool {
    if (!ip_is_public(client_ip())) $max *= 6;   // ziyaretçiler ayırt edilemiyor: ortak sayaç daha geniş
    $key = client_key();
    db()->exec('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL 1 DAY');
    db()->prepare('INSERT INTO rate_limits (bucket,client,created_at) VALUES (?,?,NOW())')->execute([$bucket, $key]);
    $id = (int) db()->lastInsertId();
    $st = db()->prepare('SELECT COUNT(*) FROM rate_limits WHERE bucket=? AND client=? AND created_at > NOW() - INTERVAL ? SECOND');
    $st->execute([$bucket, $key, $seconds]);
    if ((int) $st->fetchColumn() <= $max) return true;
    db()->prepare('DELETE FROM rate_limits WHERE id=?')->execute([$id]);
    return false;
}

function rate_clear(string $bucket): void {
    db()->prepare('DELETE FROM rate_limits WHERE bucket=? AND client=?')->execute([$bucket, client_key()]);
}

// ── Admin oturumu ──────────────────────────────────────────────
// Şifre boşsa, herkesin görebildiği örnek değerlerden biriyse ya da kısaysa panel açılmaz
function admin_password_ready(): bool {
    return mb_strlen(ADMIN_PASSWORD) >= 10
        && !in_array(ADMIN_PASSWORD, ['admin-panel-sifresi-girin', 'guclu-sifre-degistir'], true);
}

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
    $dim = @getimagesize($file['tmp_name']);
    if (!$dim || $dim[0] * $dim[1] > 40_000_000) return null;   // 40 MP üstü GD belleğini taşırır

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

// ── Video yükleme (hero arka plan videosu — küçültme yok) ──────
function upload_video(array $file, string $prefix = 'video'): ?string {
    if (empty($file['tmp_name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) return null;
    if (($file['size'] ?? 0) > 60 * 1024 * 1024) return null;   // maks. 60MB
    $allowed = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!isset($allowed[$mime])) return null;
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0777, true);
    $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return null;
    return '/uploads/' . $name;
}

// Yüklenen görseli web boyutuna küçült (GD) — yerinde yeniden kaydeder
function resize_image_file(string $abs, int $max = 1600, int $q = 78): void {
    if (!function_exists('imagecreatetruecolor') || !is_file($abs)) return;
    $info = @getimagesize($abs);
    if (!$info) return;
    [$w, $h] = $info; $type = $info[2];
    // Telefon fotoğrafı: çekim yönü EXIF'te durur, GD onu okumaz. EXIF varsa her zaman yeniden
    // kaydedilir: hem yön düzelir hem de konum (GPS) bilgisi yayınlanmaz.
    $exif   = $type === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($abs) ?: []) : [];
    $orient = (int) ($exif['Orientation'] ?? 1);
    $meta   = (bool) preg_match('/IFD0|EXIF|GPS/', $exif['SectionsFound'] ?? '');
    if (!$meta && $w <= $max && $h <= $max && filesize($abs) < 500 * 1024) return;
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
    $turn = [3 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$orient] ?? 0;
    if ($turn) $dst = imagerotate($dst, $turn, 0);
    if (in_array($orient, [2, 5, 7], true)) imageflip($dst, IMG_FLIP_HORIZONTAL);
    if ($orient === 4) imageflip($dst, IMG_FLIP_VERTICAL);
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
    // Reply-To yalnızca geçerli e-posta olmalı (başlık enjeksiyonu / CRLF engeli)
    if ($replyTo !== null) {
        $replyTo = filter_var(trim($replyTo), FILTER_VALIDATE_EMAIL) ?: null;
    }
    $smtp_host = getenv('SMTP_HOST') ?: '';
    $smtp_user = getenv('SMTP_USER') ?: '';
    $smtp_pass = getenv('SMTP_PASS') ?: '';
    $smtp_port = (int)(getenv('SMTP_PORT') ?: 587);
    $smtp_from = getenv('SMTP_FROM') ?: $to;
    $site_name = get_setting('site_name', 'Düğün Organizasyon');

    if ($smtp_host && $smtp_user && $smtp_pass && is_file(MAIL_AUTOLOAD)) {
        require_once MAIL_AUTOLOAD;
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

// ── Çok dil (i18n) ─────────────────────────────────────────────
require_once __DIR__ . '/i18n.php';
cur_lang();  // ?lang çerezini, çıktı başlamadan ayarla
