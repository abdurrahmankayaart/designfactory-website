<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $cat = array_key_exists($_POST['category'] ?? '', all_cats()) ? $_POST['category'] : 'genel';
        $added = 0;
        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                $file = [
                    'tmp_name' => $tmp,
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];
                $path = upload_image($file, 'galeri');
                if ($path) {
                    db()->prepare('INSERT INTO gallery (category,image,caption,sort_order) VALUES (?,?,?,?)')
                        ->execute([$cat, $path, '', $i]);
                    $added++;
                }
            }
        }
        flash($added ? "$added görsel \"".cat_label($cat)."\" kategorisine eklendi." : 'Geçerli görsel seçilmedi (JPG, PNG, WEBP — maks. 25MB).', $added ? 'success' : 'danger');
    }

    if ($action === 'update') {
        $cat = array_key_exists($_POST['category'] ?? '', all_cats()) ? $_POST['category'] : 'genel';
        db()->prepare('UPDATE gallery SET category=?, caption=?, featured=?, sort_order=? WHERE id=?')
            ->execute([$cat, mb_substr(trim($_POST['caption'] ?? ''),0,255), isset($_POST['featured'])?1:0, (int)($_POST['sort_order']??0), (int)$_POST['id']]);
        flash('Görsel güncellendi.');
    }

    if ($action === 'delete') {
        $st = db()->prepare('SELECT image FROM gallery WHERE id=?');
        $st->execute([(int)$_POST['id']]);
        delete_upload($st->fetchColumn());
        db()->prepare('DELETE FROM gallery WHERE id=?')->execute([(int)$_POST['id']]);
        flash('Görsel silindi.');
    }
    redirect('/admin/gallery.php' . (isset($_POST['f']) ? '?f='.urlencode($_POST['f']) : ''));
}

$filter = array_key_exists($_GET['f'] ?? '', all_cats()) ? $_GET['f'] : '';
$sql = 'SELECT * FROM gallery' . ($filter ? ' WHERE category=' . db()->quote($filter) : '') . ' ORDER BY featured DESC, sort_order, id DESC';
$items = db()->query($sql)->fetchAll();
$total = (int) db()->query('SELECT COUNT(*) FROM gallery')->fetchColumn();

admin_header('Galeri');
?>
<div class="admin-card">
  <h2>Görsel Yükle</h2>
  <p class="hint">Yaptığınız işlerin fotoğraflarını seçip bir kategoriye yükleyin. Birden fazla görsel aynı anda seçilebilir. Görseller otomatik küçültülür.</p>
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group">
        <label>Kategori</label>
        <select name="category" class="form-control">
          <?php foreach (all_cats() as $slug=>$label): ?>
            <option value="<?= e($slug) ?>"><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Fotoğraflar (çoklu seçebilirsiniz)</label>
        <input type="file" name="images[]" class="form-control" accept="image/*" multiple required>
      </div>
    </div>
    <button class="btn btn-primary">Yükle</button>
  </form>
</div>

<div class="admin-card">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.6rem;margin-bottom:1rem">
    <h2 style="margin:0"><?= $filter ? e(cat_label($filter)) : 'Tüm Görseller' ?> (<?= count($items) ?>)</h2>
    <div style="display:flex;gap:.4rem;flex-wrap:wrap">
      <a href="/admin/gallery.php" class="chip <?= $filter===''?'active':'' ?>" style="text-decoration:none">Tümü (<?= $total ?>)</a>
      <?php foreach (all_cats() as $slug=>$label): ?>
        <a href="?f=<?= e($slug) ?>" class="chip <?= $filter===$slug?'active':'' ?>" style="text-decoration:none"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($items): ?>
  <div class="admin-grid">
    <?php foreach ($items as $g): ?>
      <div class="cell">
        <img src="<?= e($g['image']) ?>" alt="">
        <div class="cell-body">
          <form method="POST" style="display:grid;gap:.45rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $g['id'] ?>">
            <input type="hidden" name="f" value="<?= e($filter) ?>">
            <select name="category" class="form-control" style="padding:.45rem;font-size:.82rem">
              <?php foreach (all_cats() as $slug=>$label): ?>
                <option value="<?= e($slug) ?>" <?= $g['category']===$slug?'selected':'' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="caption" class="form-control" placeholder="Başlık (ops.)" value="<?= e($g['caption']) ?>" style="padding:.45rem;font-size:.82rem">
            <label style="display:flex;align-items:center;gap:.4rem;font-size:.82rem;color:var(--muted)">
              <input type="checkbox" name="featured" value="1" <?= $g['featured']?'checked':'' ?>> Öne çıkar (hero)
            </label>
            <div style="display:flex;gap:.4rem">
              <input type="number" name="sort_order" class="form-control" value="<?= (int)$g['sort_order'] ?>" title="Sıra" style="padding:.45rem;width:64px;font-size:.82rem">
              <button class="btn btn-outline btn-icon" type="submit" style="flex:1">Kaydet</button>
            </div>
          </form>
          <form method="POST" data-confirm="Bu görseli silmek istediğinize emin misiniz?" style="margin-top:.4rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $g['id'] ?>">
            <input type="hidden" name="f" value="<?= e($filter) ?>">
            <button class="btn btn-danger btn-icon btn-block" type="submit">Sil</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?><p style="color:var(--muted)">Bu kategoride henüz görsel yok. Yukarıdan yükleyin.</p><?php endif; ?>
</div>
<?php admin_footer(); ?>
