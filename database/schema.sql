-- ─────────────────────────────────────────────────────────────
--  Düğün Organizasyon — Veritabanı şeması + varsayılan içerik
--  (config.php ensure_schema() tarafından tablolar yoksa yüklenir)
-- ─────────────────────────────────────────────────────────────
SET NAMES utf8mb4;

-- ── Site ayarları (anahtar/değer) ──────────────────────────────
CREATE TABLE IF NOT EXISTS settings (
    `key`   VARCHAR(64) PRIMARY KEY,
    `value` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Galeri (yapılan işlerden görseller) ────────────────────────
CREATE TABLE IF NOT EXISTS gallery (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    category   VARCHAR(32) NOT NULL DEFAULT 'genel',
    image      VARCHAR(255) NOT NULL,
    caption    VARCHAR(255) DEFAULT '',
    featured   TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cat (category),
    INDEX idx_feat (featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Hizmetler ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS services (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(120) NOT NULL,
    description TEXT,
    icon        VARCHAR(16) DEFAULT '',
    sort_order  INT DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── İletişim mesajları ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    phone      VARCHAR(40) DEFAULT '',
    email      VARCHAR(190) DEFAULT '',
    event_type VARCHAR(60) DEFAULT '',
    event_date VARCHAR(30) DEFAULT '',
    message    TEXT,
    is_read    TINYINT(1) DEFAULT 0,
    spam_why   VARCHAR(80) NOT NULL DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Blog yazıları ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS posts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL,
    slug       VARCHAR(220) NOT NULL UNIQUE,
    excerpt    VARCHAR(400) DEFAULT '',
    content    MEDIUMTEXT,
    image      VARCHAR(255) DEFAULT '',
    published  TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pub (published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Etkinlikler (gerçek iş/vaka: çift adı · mekan · yıl + foto seti) ──
CREATE TABLE IF NOT EXISTS events (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(160) NOT NULL,
    slug        VARCHAR(180) NOT NULL UNIQUE,
    venue       VARCHAR(160) DEFAULT '',
    event_year  VARCHAR(8) DEFAULT '',
    cover       VARCHAR(255) DEFAULT '',
    description MEDIUMTEXT,
    featured    TINYINT(1) DEFAULT 0,
    sort_order  INT DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ev_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Etkinlik fotoğrafları ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS event_images (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    event_id   INT NOT NULL,
    image      VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ei_event (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Varsayılan ayarlar ─────────────────────────────────────────
INSERT IGNORE INTO settings (`key`,`value`) VALUES
('site_name',      'Design Factory'),
('site_tagline',   'Etkinlik Tasarımı & Organizasyonu'),
('hero_title',     'Hayalinizdeki Etkinliği Tasarlıyoruz'),
('hero_subtitle',  'Düğün, nişan ve özel davetleriniz için anahtar teslim etkinlik tasarımı. Mekan değil — mekanınıza konsept, sahne, dekor ve atmosfer katan ekip.'),
('about_title',    'Biz Kimiz?'),
('about_text',     'Design Factory, İstanbul merkezli bir etkinlik tasarım ve organizasyon stüdyosudur. Düğün, nişan ve özel davetleriniz için konsept tasarımından sahne kurulumuna, masa ve sandalye dekorundan aydınlatma ve çiçek süslemeye kadar her detayı titizlikle hayata geçiriyoruz.\nBir mekan değil, mekanınızı dönüştüren ekibiz: dilediğiniz salon, otel veya açık alanda hayalinizdeki atmosferi kuruyoruz.'),
('cta_text',       'Etkinliğiniz için ücretsiz keşif ve konsept görüşmesi alın.'),
('phone',          '0546 970 06 41'),
('whatsapp',       '905469700641'),
('email',          ''),
('instagram',      'designfactoryy'),
('facebook',       ''),
('tiktok',         ''),
('youtube',        ''),
('address',        'Levent / İstanbul'),
('working_hours',  'Her gün 09:00 – 20:00'),
('maps_embed',     ''),
('ga_id',          '');

-- ── Varsayılan hizmetler ───────────────────────────────────────
INSERT IGNORE INTO services (id, title, description, icon, sort_order) VALUES
(1, 'Arka Plan & Fon Tasarımı', 'Konseptinize özel arka fon, backdrop ve dekoratif duvar tasarımı ile sahnenizi kusursuz bir çerçeveye alıyoruz.', '🎀', 1),
(2, 'Sahne & Platform Kurulumu', 'Gelin–damat sahnesi, defile yolu ve platform kurulumu; dengeli, güvenli ve göz alıcı sahneler.', '✨', 2),
(3, 'Zemin Kaplama', 'Yürüyüş yolu, dans pisti ve tören alanı için şık zemin kaplama ve halı uygulamaları.', '🏛️', 3),
(4, 'Masa Dekoru', 'Masa örtüleri, runnerlar, menaj ve merkez süslemelerle davet masalarınızı özenle donatıyoruz.', '🍽️', 4),
(5, 'Sandalye & Oturma Düzeni', 'Sandalye giydirme, fiyonk ve oturma düzeni ile misafirleriniz için konforlu ve zarif bir alan.', '🪑', 5),
(6, 'Işık & Çiçek Süsleme', 'Ambiyans aydınlatması, spot ve ışık gösterileri; taze ve yapay çiçek düzenlemeleriyle tamamlayıcı dokunuşlar.', '💡', 6);
