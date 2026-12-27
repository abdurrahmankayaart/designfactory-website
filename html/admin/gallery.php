<?php
require_once __DIR__ . '/_layout.php';

const GALLERY_ORDER = 'ORDER BY sort_order, id DESC';

function gallery_cat(string $slug): string { return array_key_exists($slug, all_cats()) ? $slug : 'genel'; }

// Seçili fotoğraf numaraları: "12,7,31"
function gallery_ids(): array {
    return array_values(array_unique(array_filter(array_map('intval', explode(',', post_str('ids'))), fn($i) => $i > 0)));
}

// ── Kaydetme istekleri (js/admin-gallery.js → JSON) ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    session_write_close();   // aynı anda gelen yüklemeler birbirini beklemesin
    $ids = gallery_ids();
    $in  = implode(',', array_fill(0, count($ids), '?'));

    switch (post_str('action')) {
        case 'upload':
            $path = upload_image($_FILES['image'] ?? [], 'galeri');
            if (!$path) json_out(['ok' => false, 'error' => 'Dosya açılamadı. JPG, PNG veya WEBP olmalı, en fazla 25 MB.'], 422);
            $cat = gallery_cat(post_str('category'));
            // Yeni fotoğraf en başa gelir
            $top = (int) db()->query('SELECT COALESCE(MIN(sort_order),1)-1 FROM gallery')->fetchColumn();
            db()->prepare('INSERT INTO gallery (category,image,caption,sort_order) VALUES (?,?,?,?)')->execute([$cat, $path, '', $top]);
            json_out(['ok' => true, 'item' => ['id' => (int) db()->lastInsertId(), 'image' => $path, 'category' => $cat]]);

        case 'caption':
            db()->prepare('UPDATE gallery SET caption=? WHERE id=?')->execute([mb_substr(trim(post_str('caption')), 0, 255), $ids[0] ?? 0]);
            json_out(['ok' => true]);

        case 'move':
            if ($ids) db()->prepare("UPDATE gallery SET category=? WHERE id IN ($in)")->execute([gallery_cat(post_str('category')), ...$ids]);
            json_out(['ok' => true]);

        case 'delete':
            if ($ids) {
                $st = db()->prepare("SELECT image FROM gallery WHERE id IN ($in)");
                $st->execute($ids);
                $images = $st->fetchAll(PDO::FETCH_COLUMN);
                db()->prepare("DELETE FROM gallery WHERE id IN ($in)")->execute($ids);
                foreach ($images as $image) delete_upload($image);
            }
            json_out(['ok' => true]);

        case 'order':
            // Yalnızca gönderilenler kendi aralarında yer değiştirir: kategori süzgeci
            // açıkken yapılan sıralama diğer fotoğrafların yerini bozmaz.
            db()->beginTransaction();
            $all  = array_map('intval', db()->query('SELECT id FROM gallery ' . GALLERY_ORDER . ' FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN));
            $new  = array_values(array_intersect($ids, $all));
            $sent = array_flip($new);
            $next = 0;
            $up   = db()->prepare('UPDATE gallery SET sort_order=? WHERE id=?');
            foreach ($all as $i => $id) $up->execute([$i + 1, isset($sent[$id]) ? $new[$next++] : $id]);
            db()->commit();
            json_out(['ok' => true]);
    }
    json_out(['ok' => false, 'error' => 'Bilinmeyen işlem.'], 400);
}

// Fotoğraf kartı. $g boşsa JS'in yeni yüklemeler için kopyaladığı şablon.
function gallery_tile(array $g = []): void { ?>
  <div class="ph" data-id="<?= (int) ($g['id'] ?? 0) ?>">
    <div class="ph-img">
      <?php if ($g): ?><img src="<?= e($g['image']) ?>" alt="" loading="lazy" draggable="false"><?php else: ?><img alt="" draggable="false"><?php endif; ?>
      <label class="ph-check"><input type="checkbox" aria-label="Fotoğrafı seç"></label>
      <span class="ph-bar"><i></i></span>
      <span class="ph-err"></span>
    </div>
    <input type="text" class="ph-cap" value="<?= e($g['caption'] ?? '') ?>" placeholder="Başlık ekle" maxlength="255" aria-label="Fotoğraf başlığı">
    <select class="ph-cat" aria-label="Kategori">
      <?php foreach (all_cats() as $slug => $label): ?>
        <option value="<?= e($slug) ?>"<?= ($g['category'] ?? '') === $slug ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
<?php }

$f      = $_GET['f'] ?? '';
$filter = is_string($f) && array_key_exists($f, all_cats()) ? $f : '';
$st     = db()->prepare('SELECT * FROM gallery' . ($filter ? ' WHERE category=?' : '') . ' ' . GALLERY_ORDER);
$st->execute($filter ? [$filter] : []);
$items  = $st->fetchAll();
$counts = array_column(db()->query('SELECT category, COUNT(*) c FROM gallery GROUP BY category')->fetchAll(), 'c', 'category');

admin_header('Galeri');
?>
<div class="drop" id="drop">
  <div class="drop-text">
    <h2>Fotoğraf yükle</h2>
    <p>Fotoğrafları bu sayfaya sürükleyip bırakın ya da seçin. İstediğiniz kadar seçebilirsiniz, boyutları otomatik küçültülür.</p>
  </div>
  <div class="drop-act">
    <?php if ($filter): ?>
      <input type="hidden" id="upCat" value="<?= e($filter) ?>">
      <span class="drop-cat"><?= e(cat_label($filter)) ?> kategorisine eklenir</span>
    <?php else: ?>
      <label class="drop-cat" for="upCat">Kategori</label>
      <select id="upCat" class="form-control">
        <?php foreach (all_cats() as $slug => $label): ?><option value="<?= e($slug) ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
    <label class="btn-primary drop-btn">Fotoğraf seç<input type="file" id="upFiles" accept="image/*,.heic,.heif" multiple data-raw></label>
  </div>
  <p class="drop-status" id="upStatus" role="status" hidden></p>
</div>

<nav class="chips" aria-label="Kategori süzgeci">
  <a href="/admin/gallery.php" class="chip <?= $filter === '' ? 'active' : '' ?>">Tümü <b><?= array_sum($counts) ?></b></a>
  <?php foreach (all_cats() as $slug => $label): ?>
    <a href="?f=<?= e($slug) ?>" class="chip <?= $filter === $slug ? 'active' : '' ?>"><?= e($label) ?> <b><?= (int) ($counts[$slug] ?? 0) ?></b></a>
  <?php endforeach; ?>
</nav>

<div class="g-bar" id="gBar"<?= $items ? '' : ' hidden' ?>>
  <p class="mouse">Sırayı değiştirmek için fotoğrafı sürükleyin, seçmek için tıklayın. Değişiklikler kendiliğinden kaydedilir.</p>
  <p class="touch">Sırayı değiştirmek için fotoğrafa basılı tutup sürükleyin, seçmek için dokunun. Değişiklikler kendiliğinden kaydedilir.</p>
  <button type="button" class="link-btn" id="selAll">Tümünü seç</button>
</div>

<div class="ph-grid" id="phGrid" data-filter="<?= e($filter) ?>">
  <?php foreach ($items as $g) gallery_tile($g); ?>
</div>
<p class="ph-empty" id="phEmpty"<?= $items ? ' hidden' : '' ?>><?= $filter ? 'Bu kategoride henüz fotoğraf yok.' : 'Galeride henüz fotoğraf yok. İlk fotoğrafları yukarıdan yükleyin.' ?></p>
<template id="phTpl"><?php gallery_tile(); ?></template>

<div class="bulk" id="bulk" role="toolbar" aria-label="Seçili fotoğraflar" hidden>
  <b id="bulkN"></b>
  <select id="bulkCat" class="form-control" aria-label="Seçilenleri kategoriye taşı">
    <option value="">Kategoriye taşı…</option>
    <?php foreach (all_cats() as $slug => $label): ?><option value="<?= e($slug) ?>"><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <button type="button" data-bulk="first">Başa al</button>
  <button type="button" data-bulk="last">Sona al</button>
  <button type="button" data-bulk="delete" class="danger">Sil</button>
  <button type="button" data-bulk="clear">Vazgeç</button>
</div>
<?php admin_footer(['vendor/sortable.min.js', 'admin-gallery.js']); ?>
