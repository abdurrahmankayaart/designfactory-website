<?php
require_once __DIR__ . '/_layout.php';

const DEFAULT_VIDEO = '/video/hero.mp4';       // repoda gömülü hero videosu
const DEFAULT_HERO  = '/img/hero-default.jpg';

$sections = ['metin' => 'Metinler', 'iletisim' => 'İletişim', 'gorsel' => 'Ana sayfa görselleri', 'baglanti' => 'Bağlantılar'];

// Metin alanları: anahtar => [başlık, tür, açıklama]
$fields = [
  'metin' => [
    'site_name'     => ['Firma adı', 'text', ''],
    'site_tagline'  => ['Slogan', 'text', 'Tarayıcı sekmesinde ve sayfanın en altında görünür.'],
    'hero_title'    => ['Ana sayfa başlığı', 'text', 'Videonun üzerindeki büyük yazı.'],
    'hero_subtitle' => ['Ana sayfa açıklaması', 'textarea', 'Başlığın altında ve Google sonuçlarında görünür.'],
  ],
  'iletisim' => [
    'phone'         => ['Telefon', 'tel', ''],
    'whatsapp'      => ['WhatsApp numarası', 'tel', 'Sitedeki WhatsApp düğmesi bu numaraya yazar. 0532… biçiminde girebilirsiniz.'],
    'email'         => ['E-posta', 'email', ''],
    'address'       => ['Adres / konum', 'text', ''],
    'working_hours' => ['Çalışma saatleri', 'text', ''],
    'instagram'     => ['Instagram', 'text', 'Kullanıcı adı veya bağlantı.'],
    'facebook'      => ['Facebook', 'text', 'Boş bırakırsanız sitede görünmez.'],
    'tiktok'        => ['TikTok', 'text', 'Boş bırakırsanız sitede görünmez.'],
    'youtube'       => ['YouTube', 'text', 'Boş bırakırsanız sitede görünmez.'],
    'maps_embed'    => ['Google Haritalar', 'textarea', 'Google Haritalar → Paylaş → Harita yerleştirme → HTML\'yi kopyala. Buraya yapıştırın.'],
  ],
  'baglanti' => [
    'ga_id'         => ['Google Analytics kimliği', 'text', 'G- ile başlar. Boş bırakırsanız ziyaret ölçümü kapalıdır.'],
  ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $sec  = isset($sections[post_str('s')]) ? post_str('s') : 'metin';
    $back = '/admin/settings.php?s=' . $sec;

    switch (post_str('action')) {
        case 'about_image':
            if ($path = upload_image($_FILES['about_image'] ?? [], 'about')) {
                delete_upload(get_setting('about_image', ''));
                set_setting('about_image', $path);
                flash('Hakkımızda fotoğrafı güncellendi.');
            } else flash('Fotoğraf yüklenemedi. JPG, PNG veya WEBP olmalı, en fazla 25 MB.', 'danger');
            redirect($back);

        case 'hero_image':
            if ($path = upload_image($_FILES['hero_image'] ?? [], 'hero')) {
                delete_upload(get_setting('hero_image', ''));
                set_setting('hero_image', $path);
                flash('Kapak görseli güncellendi.');
            } else flash('Fotoğraf yüklenemedi. JPG, PNG veya WEBP olmalı, en fazla 25 MB.', 'danger');
            redirect($back);

        case 'hero_image_reset':
            delete_upload(get_setting('hero_image', ''));
            set_setting('hero_image', '');
            flash('Kapak görseli varsayılana döndü.');
            redirect($back);

        case 'hero_video':
            $old = get_setting('hero_video', '');
            $url = trim(post_str('hero_video_url'));
            if (!empty($_FILES['hero_video_file']['name'])) {
                $new = upload_video($_FILES['hero_video_file'], 'hero');
                $err = 'Video yüklenemedi. MP4 veya WEBM olmalı, en fazla 60 MB.';
            } else {
                $new = preg_match('~^https://\S+$~', $url) ? $url : null;
                $err = 'Bir video dosyası seçin ya da https:// ile başlayan bir adres yazın.';
            }
            if ($new) {
                if ($old !== $new) delete_upload($old);
                set_setting('hero_video', $new);
                flash('Ana sayfa videosu güncellendi.');
            } else flash($err, 'danger');
            redirect($back);

        case 'hero_video_default':
        case 'hero_video_remove':
            delete_upload(get_setting('hero_video', ''));
            $keep = post_str('action') === 'hero_video_default';
            set_setting('hero_video', $keep ? DEFAULT_VIDEO : '');
            flash($keep ? 'Hazır videoya dönüldü.' : 'Video kaldırıldı. Ana sayfada kapak görseli görünüyor.');
            redirect($back);

        case 'ig_token':
        case 'ig_remove':
            $tok = post_str('action') === 'ig_token' ? trim(post_str('ig_token')) : '';
            if ($tok === '' && post_str('action') === 'ig_token') { flash('Erişim anahtarı boş.', 'danger'); redirect($back); }
            set_setting('ig_token', $tok);
            set_setting('ig_token_at', $tok !== '' ? (string) time() : '0');
            set_setting('ig_cache_at', '0');     // cache'i düşür, hemen yeniden çek
            set_setting('ig_cache', '[]');
            if ($tok === '') flash('Instagram bağlantısı kaldırıldı.');
            elseif ($m = ig_media(8)) flash('Instagram bağlandı, ' . count($m) . ' gönderi geldi.');
            else flash('Anahtar kaydedildi ama gönderi gelmedi. Anahtar geçersiz ya da süresi dolmuş olabilir.', 'danger');
            redirect($back);
    }

    // Metin alanları: geçersiz olan kaydedilmez, eskisi kalır
    $errors = [];
    foreach ($fields[$sec] ?? [] as $key => $_) {
        if (!isset($_POST[$key])) continue;
        $val = $raw = trim(post_str($key));
        if ($raw !== '') {
            if ($key === 'whatsapp') {   // 0532… → 90532…; sabit hat da olabilir (WhatsApp Business)
                $d = ltrim(preg_replace('/\D+/', '', $raw), '0');
                if (strlen($d) === 10) $d = '90' . $d;
                $val = preg_match('/^\d{11,15}$/', $d) ? $d : '';
            }
            if ($key === 'maps_embed') $val = maps_embed_src($raw);
            if ($key === 'ga_id')      $val = preg_match('/^G-[A-Z0-9]+$/', strtoupper($raw)) ? strtoupper($raw) : '';
            if ($key === 'email')      $val = filter_var($raw, FILTER_VALIDATE_EMAIL) ?: '';
            if ($val === '') { $errors[] = $fields[$sec][$key][0]; continue; }
        }
        set_setting($key, $val);
    }
    $errors ? flash('Şu alan geçerli görünmediği için kaydedilmedi: ' . implode(', ', $errors) . '. Diğerleri kaydedildi.', 'danger') : flash('Kaydedildi.');
    redirect($back);
}

$s   = $_GET['s'] ?? '';
$sec = is_string($s) && isset($sections[$s]) ? $s : 'metin';
admin_header('Site Ayarları');
?>
<nav class="chips" aria-label="Ayar bölümleri">
  <?php foreach ($sections as $key => $label): ?>
    <a href="?s=<?= $key ?>" class="chip <?= $sec === $key ? 'active' : '' ?>"<?= $sec === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (isset($fields[$sec])): ?>
<div class="admin-card narrow">
  <h2><?= e($sections[$sec]) ?></h2>
  <form method="POST" data-warn>
    <?= csrf_field() ?><input type="hidden" name="s" value="<?= $sec ?>">
    <?php foreach ($fields[$sec] as $key => [$label, $type, $help]): $val = get_setting($key, ''); ?>
      <div class="form-group">
        <label for="f-<?= $key ?>"><?= e($label) ?></label>
        <?php if ($type === 'textarea'): ?>
          <textarea id="f-<?= $key ?>" name="<?= $key ?>" class="form-control"><?= e($val) ?></textarea>
        <?php else: ?>
          <input id="f-<?= $key ?>" type="<?= $type ?>" name="<?= $key ?>" class="form-control" value="<?= e($val) ?>">
        <?php endif; ?>
        <?php if ($help): ?><small class="help"><?= e($help) ?></small><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <button class="btn-primary">Kaydet</button>
  </form>
</div>
<?php endif; ?>

<?php if ($sec === 'gorsel'):
  $video = get_setting('hero_video', '');
  $hero  = get_setting('hero_image', '');
  $about = get_setting('about_image', ''); ?>
<div class="admin-card media">
  <div class="media-now">
    <?php if ($video): ?><video src="<?= e($video) ?>" muted loop playsinline controls preload="metadata"></video>
    <?php else: ?><p class="media-none">Video yok</p><?php endif; ?>
  </div>
  <div>
    <h2>Ana sayfa videosu</h2>
    <p class="hint">Açılışta arka planda sessiz oynar. En iyisi yatay, 5–15 saniyelik bir MP4.</p>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="s" value="gorsel"><input type="hidden" name="action" value="hero_video">
      <div class="form-group"><label for="hv">Video dosyası (MP4 veya WEBM, en fazla 60 MB)</label><input type="file" id="hv" name="hero_video_file" class="form-control" accept="video/mp4,video/webm"></div>
      <div class="form-group"><label for="hu">ya da video adresi</label><input type="url" id="hu" name="hero_video_url" class="form-control" value="<?= e(str_starts_with($video, 'https://') ? $video : '') ?>" placeholder="https://"></div>
      <button class="btn-primary">Videoyu değiştir</button>
    </form>
    <form method="POST" class="media-more">
      <?= csrf_field() ?><input type="hidden" name="s" value="gorsel">
      <?php if ($video !== DEFAULT_VIDEO && is_file(dirname(__DIR__) . DEFAULT_VIDEO)): ?><button class="link-btn" name="action" value="hero_video_default">Hazır videoya dön</button><?php endif; ?>
      <?php if ($video): ?><button class="link-btn danger" name="action" value="hero_video_remove" data-confirm="Video kaldırılsın mı? Ana sayfada kapak görseli görünür.">Videoyu kaldır</button><?php endif; ?>
    </form>
  </div>
</div>

<div class="admin-card media">
  <div class="media-now"><img src="<?= e($hero ?: DEFAULT_HERO) ?>?v=<?= ASSET_VER ?>" alt="Şu anki kapak görseli"></div>
  <div>
    <h2>Kapak görseli</h2>
    <p class="hint">Video yüklenene kadar ya da video yokken görünür. Yatay bir fotoğraf seçin.</p>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="s" value="gorsel"><input type="hidden" name="action" value="hero_image">
      <div class="form-group"><input type="file" name="hero_image" class="form-control" accept="image/*" required aria-label="Kapak görseli seç"></div>
      <button class="btn-primary">Görseli değiştir</button>
    </form>
    <?php if ($hero): ?>
    <form method="POST" class="media-more" data-confirm="Kapak görseli varsayılana dönsün mü?">
      <?= csrf_field() ?><input type="hidden" name="s" value="gorsel"><button class="link-btn" name="action" value="hero_image_reset">Varsayılana dön</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="admin-card media">
  <div class="media-now">
    <?php if ($about): ?><img src="<?= e($about) ?>" alt="Şu anki Hakkımızda fotoğrafı"><?php else: ?><p class="media-none">Fotoğraf yok</p><?php endif; ?>
  </div>
  <div>
    <h2>Hakkımızda fotoğrafı</h2>
    <p class="hint">Hakkımızda bölümünde metnin yanında görünür.</p>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="s" value="gorsel"><input type="hidden" name="action" value="about_image">
      <div class="form-group"><input type="file" name="about_image" class="form-control" accept="image/*" required aria-label="Hakkımızda fotoğrafı seç"></div>
      <button class="btn-primary">Fotoğrafı değiştir</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($sec === 'baglanti'): $has = get_setting('ig_token', '') !== ''; $live = $has ? ig_media(8) : []; ?>
<div class="admin-card narrow">
  <h2>Instagram gönderileri</h2>
  <p class="hint"><?php
    if ($live)     echo 'Bağlı. Son ' . count($live) . ' gönderi ana sayfada kendiliğinden güncelleniyor.';
    elseif ($has)  echo 'Anahtar kayıtlı ama gönderi gelmiyor. Süresi dolmuş olabilir, yenisini yapıştırın.';
    else           echo 'Bağlı değil. Ana sayfada elle seçilmiş gönderiler görünüyor. Son gönderilerin kendiliğinden gelmesi için erişim anahtarı gerekir.';
  ?></p>
  <form method="POST">
    <?= csrf_field() ?><input type="hidden" name="s" value="baglanti">
    <div class="form-group">
      <label for="ig">Erişim anahtarı (token)</label>
      <input type="password" id="ig" name="ig_token" class="form-control" autocomplete="off" placeholder="<?= $has ? 'Kayıtlı. Değiştirmek için yenisini yapıştırın' : 'IGAA…' ?>">
      <small class="help">Instagram hesabı İşletme veya İçerik Üretici olmalı. Anahtar developers.facebook.com üzerinden alınır.</small>
    </div>
    <button class="btn-primary" name="action" value="ig_token"><?= $has ? 'Anahtarı değiştir' : 'Bağla' ?></button>
    <?php if ($has): ?><button class="link-btn danger" name="action" value="ig_remove" data-confirm="Instagram bağlantısı kaldırılsın mı?">Bağlantıyı kaldır</button><?php endif; ?>
  </form>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
