<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $label = trim($_POST['label'] ?? '');
        $labelEn = trim($_POST['label_en'] ?? '');
        if ($label === '') {
            flash('Kategori adı boş olamaz.', 'danger');
        } else {
            $base = slugify($label); if ($base === '') $base = 'kategori';
            $slug = $base; $n = 2;
            $chk = db()->prepare('SELECT COUNT(*) FROM categories WHERE slug=?');
            while (true) { $chk->execute([$slug]); if (!(int)$chk->fetchColumn()) break; $slug = $base . '-' . $n++; }
            $nextSort = (int) db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories')->fetchColumn();
            db()->prepare('INSERT INTO categories (slug,label,label_en,sort_order) VALUES (?,?,?,?)')
                ->execute([$slug, mb_substr($label,0,120), mb_substr($labelEn,0,120), $nextSort]);
            flash('Kategori eklendi: ' . $label);
        }
    }

    if ($action === 'update') {
        $label = trim($_POST['label'] ?? '');
        if ($label === '') {
            flash('Kategori adı boş olamaz.', 'danger');
        } else {
            db()->prepare('UPDATE categories SET label=?, label_en=?, sort_order=? WHERE id=?')
                ->execute([mb_substr($label,0,120), mb_substr(trim($_POST['label_en'] ?? ''),0,120), (int)($_POST['sort_order'] ?? 0), (int)$_POST['id']]);
            flash('Kategori güncellendi.');
        }
    }

    if ($action === 'delete') {
        $st = db()->prepare('SELECT slug FROM categories WHERE id=?');
        $st->execute([(int)$_POST['id']]);
        $slug = $st->fetchColumn();
        if ($slug === 'genel') {
            flash('"Genel" kategorisi silinemez (yedek kategori).', 'danger');
        } elseif ($slug) {
            $moved = db()->prepare('UPDATE gallery SET category=? WHERE category=?');
            $moved->execute(['genel', $slug]);
            $cnt = $moved->rowCount();
            db()->prepare('DELETE FROM categories WHERE id=?')->execute([(int)$_POST['id']]);
            flash($cnt ? "Kategori silindi. $cnt görsel Genel kategorisine taşındı." : 'Kategori silindi.');
        }
    }
    redirect('/admin/categories.php');
}

$rows = cat_rows();
$counts = [];
try { foreach (db()->query('SELECT category, COUNT(*) c FROM gallery GROUP BY category')->fetchAll() as $r) $counts[$r['category']] = (int)$r['c']; }
catch (Throwable) {}

admin_header('Kategoriler');
?>
<div class="admin-card">
  <h2>Yeni Kategori Ekle</h2>
  <p class="hint">Galeri görsellerini gruplamak için kategori oluşturun. İngilizce ad girilmezse EN sitede Türkçe ad gösterilir. Adres (slug) addan otomatik üretilir.</p>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group">
        <label>Kategori adı (TR)</label>
        <input type="text" name="label" class="form-control" placeholder="Örn. Tavan Süsleme" required>
      </div>
      <div class="form-group">
        <label>İngilizce adı (opsiyonel)</label>
        <input type="text" name="label_en" class="form-control" placeholder="e.g. Ceiling Decor">
      </div>
    </div>
    <button class="btn btn-primary">Ekle</button>
  </form>
</div>

<div class="admin-card">
  <h2 style="margin-bottom:.4rem">Kategoriler (<?= count($rows) ?>)</h2>
  <p class="hint" style="margin-bottom:1rem">Sıra numarasını değiştirip Kaydet'e basınca kategoriler yeniden sıralanır (küçük önce). Bir kategoriyi silerseniz içindeki görseller Genel'e taşınır, silinmez.</p>
  <?php if ($rows): ?>
  <div class="cat-list" style="display:grid;gap:.55rem">
    <?php foreach ($rows as $c): $cnt = $counts[$c['slug']] ?? 0; ?>
      <div class="cat-row" style="display:grid;grid-template-columns:64px minmax(0,1fr) minmax(0,1fr) 72px auto auto;gap:.5rem;align-items:center;padding:.55rem;border:1px solid var(--line);border-radius:10px">
        <form method="POST" style="display:contents">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <input type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>" title="Sıra" class="form-control" style="padding:.4rem;font-size:.82rem">
          <input type="text" name="label" value="<?= e($c['label']) ?>" class="form-control" style="padding:.45rem;font-size:.85rem" required>
          <input type="text" name="label_en" value="<?= e($c['label_en']) ?>" placeholder="EN (ops.)" class="form-control" style="padding:.45rem;font-size:.85rem">
          <span style="font-size:.76rem;color:var(--muted);text-align:center" title="Görsel sayısı"><?= $cnt ?> foto</span>
          <button class="btn btn-outline btn-icon" type="submit">Kaydet</button>
        </form>
        <?php if ($c['slug'] === 'genel'): ?>
          <span style="font-size:.72rem;color:var(--muted);padding:0 .5rem;white-space:nowrap" title="Yedek kategori — silinemez">🔒 kilitli</span>
        <?php else: ?>
          <form method="POST" data-confirm="<?= e($c['label']) ?> kategorisi silinecek<?= $cnt ? ', '.$cnt.' görsel Genel kategorisine taşınacak' : '' ?>. Emin misiniz?" style="display:contents">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button class="btn btn-danger btn-icon" type="submit">Sil</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?><p style="color:var(--muted)">Kategori yok. Yukarıdan ekleyin.</p><?php endif; ?>
</div>
<?php admin_footer(); ?>
