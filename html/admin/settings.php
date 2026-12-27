<?php
require_once __DIR__ . '/_layout.php';

// Düzenlenebilir ayar alanları
$fields = [
  'site_name'     => ['Site / Firma Adı', 'text'],
  'site_tagline'  => ['Slogan (kısa)', 'text'],
  'hero_title'    => ['Ana Başlık (hero)', 'text'],
  'hero_subtitle' => ['Ana Açıklama (hero)', 'textarea'],
  'about_title'   => ['Hakkımızda Başlığı', 'text'],
  'about_text'    => ['Hakkımızda Metni (paragraflar için satır atlayın)', 'textarea'],
  'cta_text'      => ['Çağrı Metni (CTA)', 'text'],
  'stat_events'   => ['İstatistik: Organizasyon sayısı', 'text'],
  'stat_years'    => ['İstatistik: Yıl deneyim', 'text'],
  'phone'         => ['Telefon', 'text'],
  'whatsapp'      => ['WhatsApp (ülke koduyla, sadece rakam: 905xx...)', 'text'],
  'email'         => ['E-posta', 'text'],
  'instagram'     => ['Instagram (kullanıcı adı veya link)', 'text'],
  'facebook'      => ['Facebook (kullanıcı adı veya link — opsiyonel)', 'text'],
  'tiktok'        => ['TikTok (kullanıcı adı veya link — opsiyonel)', 'text'],
  'youtube'       => ['YouTube (kanal adı veya link — opsiyonel)', 'text'],
  'address'       => ['Adres / Konum', 'text'],
  'working_hours' => ['Çalışma Saatleri', 'text'],
  'maps_embed'    => ['Google Haritalar Embed Kodu (<iframe...>)', 'textarea'],
  'ga_id'         => ['Google Analytics ID (G-XXXX)', 'text'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (($_POST['action'] ?? '') === 'about_image') {
        $path = upload_image($_FILES['about_image'] ?? [], 'about');
        if ($path) {
            delete_upload(get_setting('about_image',''));
            set_setting('about_image', $path);
            flash('Hakkımızda görseli güncellendi.');
        } else {
            flash('Görsel yüklenemedi (JPG, PNG, WEBP — maks. 25MB).', 'danger');
        }
        redirect('/admin/settings.php');
    }

    if (($_POST['action'] ?? '') === 'ig_token') {
        $tok = trim((string) ($_POST['ig_token'] ?? ''));
        set_setting('ig_token', $tok);
        set_setting('ig_token_at', $tok !== '' ? (string) time() : '0');
        set_setting('ig_cache_at', '0');     // cache'i düşür, hemen yeniden çek
        set_setting('ig_cache', '[]');
        if ($tok !== '') {
            $m = ig_media(8);                // bağlantıyı hemen test et
            flash($m
                ? ('Instagram bağlandı — ' . count($m) . ' gönderi canlı çekildi.')
                : 'Token kaydedildi ama gönderi çekilemedi. Token geçersiz/süresi dolmuş olabilir.',
                $m ? 'success' : 'danger');
        } else {
            flash('Instagram token kaldırıldı — grid galeriden beslenecek.');
        }
        redirect('/admin/settings.php');
    }

    if (($_POST['action'] ?? '') === 'hero_video') {
        $path = upload_video($_FILES['hero_video_file'] ?? [], 'hero');
        if ($path) {
            delete_upload(get_setting('hero_video', ''));   // eski yüklenen dosyayı sil (sadece /uploads ise)
            set_setting('hero_video', $path);
            flash('Hero videosu yüklendi — ana sayfa artık sinematik oynatıyor.');
        } else {
            $url = trim((string) ($_POST['hero_video_url'] ?? ''));
            if ($url === '') {
                delete_upload(get_setting('hero_video', ''));
                set_setting('hero_video', '');
                flash('Hero videosu kaldırıldı — banner görünümüne dönüldü.');
            } elseif (preg_match('~^https://~', $url)) {
                $old = get_setting('hero_video', '');
                if ($old !== $url) delete_upload($old);
                set_setting('hero_video', $url);
                flash('Hero video adresi kaydedildi.');
            } else {
                flash('Video yüklenemedi (MP4/WEBM, maks. 60MB) ya da geçerli bir https:// adresi girin.', 'danger');
            }
        }
        redirect('/admin/settings.php');
    }

    if (($_POST['action'] ?? '') === 'hero_image_pic') {
        if (!empty($_FILES['hero_image']['name'])) {
            $p = upload_image($_FILES['hero_image'], 'hero');
            if ($p) {
                $old = get_setting('hero_image', '');
                if ($old && $old !== '/img/hero-default.jpg') delete_upload($old);
                set_setting('hero_image', $p);
                flash('Hero görseli güncellendi.');
            } else {
                flash('Görsel yüklenemedi (JPG, PNG, WEBP — maks. 25MB).', 'danger');
            }
        } else {
            $old = get_setting('hero_image', '');
            if ($old && $old !== '/img/hero-default.jpg') delete_upload($old);
            set_setting('hero_image', '');
            flash('Hero görseli sıfırlandı (varsayılana döndü).');
        }
        redirect('/admin/settings.php');
    }

    $mapBad = false;
    foreach ($fields as $key => $_) {
        if (array_key_exists($key, $_POST)) {
            $val = trim(post_str($key));
            if ($key === 'maps_embed' && $val !== '') {
                $val = maps_embed_src($val);
                if ($val === '') { $mapBad = true; continue; }   // eski harita kalsın
            }
            if ($key === 'whatsapp') $val = preg_replace('/\D+/', '', $val);
            set_setting($key, $val);
        }
    }
    if ($mapBad) flash('Diğer ayarlar kaydedildi, harita kaydedilmedi. Google Haritalar → Paylaş → Harita yerleştir kodunu yapıştırın.', 'danger');
    else flash('Ayarlar kaydedildi.');
    redirect('/admin/settings.php');
}

admin_header('Site Ayarları');
?>
<div class="admin-card">
  <h2>Hakkımızda Görseli</h2>
  <p class="hint">Hakkımızda bölümünde görünecek fotoğraf.</p>
  <?php if (get_setting('about_image','')): ?>
    <img src="<?= e(get_setting('about_image')) ?>" style="max-width:220px;border-radius:10px;margin-bottom:.8rem">
  <?php endif; ?>
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="about_image">
    <div class="form-group"><input type="file" name="about_image" class="form-control" accept="image/*" required></div>
    <button class="btn btn-outline btn-sm">Görseli Yükle</button>
  </form>
</div>

<div class="admin-card">
  <h2>Hero Videosu (sinematik)</h2>
  <?php $hv = get_setting('hero_video', ''); $hvIsFile = str_starts_with($hv, '/uploads/'); ?>
  <?php if ($hv): ?>
    <p class="hint">Durum: <b style="color:var(--gold-dk)">aktif</b> — ana sayfa hero'su arka planda video oynatıyor.</p>
    <video src="<?= e($hv) ?>" muted loop playsinline controls style="max-width:320px;border-radius:10px;margin-bottom:.8rem;display:block"></video>
  <?php else: ?>
    <p class="hint">Video yok — hero şu an bordo <b>banner</b> görünümünde. Sinematik arka plan için <b>kısa (5–15 sn), sessiz, yatay</b> bir MP4 yükleyin ya da https:// adresi girin. (Ses otomatik kapalı başlar; ziyaretçi açabilir.)</p>
  <?php endif; ?>
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="hero_video">
    <div class="form-group"><label>Video dosyası (MP4 / WEBM — maks. 60MB)</label><input type="file" name="hero_video_file" class="form-control" accept="video/mp4,video/webm"></div>
    <div class="form-group"><label>veya video adresi (https://...)</label><input type="text" name="hero_video_url" class="form-control" value="<?= e($hvIsFile ? '' : $hv) ?>" placeholder="https://.../hero.mp4"></div>
    <p class="hint">İkisini de boş bırakıp kaydederseniz video kaldırılır, banner'a dönülür.</p>
    <button class="btn btn-primary">Kaydet</button>
  </form>
</div>

<div class="admin-card">
  <h2>Hero Görseli</h2>
  <?php $hi = get_setting('hero_image', '') ?: '/img/hero-default.jpg'; ?>
  <p class="hint">Ana sayfa açılışının (hero) arka plan görseli. <b>Video yüklüyse video öncelikli</b>; video yoksa bu görsel gösterilir. Geniş/yatay, yüksek çözünürlüklü bir kare en iyisi.</p>
  <img src="<?= e($hi) ?>?v=<?= ASSET_VER ?>" style="max-width:320px;border-radius:10px;margin-bottom:.8rem;display:block">
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="hero_image_pic">
    <div class="form-group"><input type="file" name="hero_image" class="form-control" accept="image/*"></div>
    <p class="hint">Boş gönderip kaydederseniz varsayılan görsele döner.</p>
    <button class="btn btn-primary">Kaydet</button>
  </form>
</div>

<div class="admin-card">
  <h2>Genel Ayarlar</h2>
  <p class="hint">Marka adı, metinler ve iletişim bilgilerini buradan düzenleyin. Kaydedince site anında güncellenir.</p>
  <form method="POST">
    <?= csrf_field() ?>
    <?php foreach ($fields as $key => [$label, $type]): $val = get_setting($key, ''); ?>
      <div class="form-group">
        <label><?= e($label) ?></label>
        <?php if ($type === 'textarea'): ?>
          <textarea name="<?= e($key) ?>" class="form-control"><?= e($val) ?></textarea>
        <?php else: ?>
          <input type="text" name="<?= e($key) ?>" class="form-control" value="<?= e($val) ?>">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <button class="btn btn-primary">Kaydet</button>
  </form>
</div>

<div class="admin-card">
  <h2>Instagram Canlı Grid</h2>
  <?php $igTok = get_setting('ig_token',''); $igLive = $igTok ? ig_media(8) : []; $igAt = (int) get_setting('ig_cache_at','0'); ?>
  <?php if ($igTok && $igLive): ?>
    <p class="hint">Durum: <b style="color:var(--gold-dk)"><?= count($igLive) ?> gönderi</b> canlı çekiliyor<?= $igAt ? ' — son güncelleme ' . e(date('d.m.Y H:i', $igAt)) : '' ?>. Ana sayfadaki grid otomatik güncellenir (1 saatte bir tazelenir).</p>
  <?php elseif ($igTok): ?>
    <p class="hint" style="color:var(--gold-dk)">Token kayıtlı ama gönderi çekilemiyor — token geçersiz/süresi dolmuş olabilir. Yeniden alıp yapıştırın.</p>
  <?php else: ?>
    <p class="hint">Token yok — grid şu an <b>galeriden</b> besleniyor. Canlı Instagram akışı için uzun ömürlü erişim token'ı yapıştırın.</p>
  <?php endif; ?>
  <p class="hint">Token nasıl alınır: Meta için Instagram <b>İşletme/Creator</b> hesabı → developers.facebook.com'da uygulama → Instagram ürünü → uzun ömürlü (60 gün) erişim token'ı. Token 60 günde bir otomatik yenilenir; çalışmazsa buradan yenisini yapıştırın.</p>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="ig_token">
    <div class="form-group">
      <label>Instagram Uzun Ömürlü Erişim Token</label>
      <textarea name="ig_token" class="form-control" placeholder="IGAA… (boş bırakırsan grid galeriye döner)"><?= e($igTok) ?></textarea>
    </div>
    <button class="btn btn-primary">Kaydet &amp; Bağla</button>
  </form>
</div>
<?php admin_footer(); ?>
