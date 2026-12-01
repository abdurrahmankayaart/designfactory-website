<?php
require_once __DIR__ . '/_layout.php';

function unique_slug(string $base, int $ignoreId = 0): string {
    $base = $base !== '' ? $base : 'yazi';
    $slug = $base; $i = 2;
    while (true) {
        $st = db()->prepare('SELECT id FROM posts WHERE slug=? AND id<>?');
        $st->execute([$slug, $ignoreId]);
        if (!$st->fetch()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $title   = mb_substr(trim($_POST['title'] ?? ''), 0, 200);
        $content = trim($_POST['content'] ?? '');
        $excerpt = mb_substr(trim($_POST['excerpt'] ?? ''), 0, 400) ?: excerpt_of($content, 180);
        $published = isset($_POST['published']) ? 1 : 0;
        if ($title === '') { flash('Başlık zorunlu.', 'danger'); redirect('/admin/blog.php'); }

        $image = null;
        if (!empty($_FILES['image']['name'])) {
            $up = upload_image($_FILES['image'], 'blog');
            if ($up) $image = $up;
        }

        if ($action === 'add') {
            $slug = unique_slug(slugify($title));
            db()->prepare('INSERT INTO posts (title,slug,excerpt,content,image,published) VALUES (?,?,?,?,?,?)')
                ->execute([$title, $slug, $excerpt, $content, $image ?? '', $published]);
            flash('Yazı eklendi.');
        } else {
            $id = (int)$_POST['id'];
            if ($image !== null) {
                $old = db()->prepare('SELECT image FROM posts WHERE id=?'); $old->execute([$id]);
                delete_upload($old->fetchColumn());
                db()->prepare('UPDATE posts SET title=?,excerpt=?,content=?,image=?,published=? WHERE id=?')
                    ->execute([$title,$excerpt,$content,$image,$published,$id]);
            } else {
                db()->prepare('UPDATE posts SET title=?,excerpt=?,content=?,published=? WHERE id=?')
                    ->execute([$title,$excerpt,$content,$published,$id]);
            }
            flash('Yazı güncellendi.');
        }
    }

    if ($action === 'delete') {
        $st = db()->prepare('SELECT image FROM posts WHERE id=?'); $st->execute([(int)$_POST['id']]);
        delete_upload($st->fetchColumn());
        db()->prepare('DELETE FROM posts WHERE id=?')->execute([(int)$_POST['id']]);
        flash('Yazı silindi.');
    }
    redirect('/admin/blog.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM posts WHERE id=?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$posts = db()->query('SELECT * FROM posts ORDER BY created_at DESC, id DESC')->fetchAll();
admin_header('Blog');
?>
<div class="admin-card">
  <h2><?= $edit ? 'Yazıyı Düzenle' : 'Yeni Yazı' ?></h2>
  <p class="hint">Yaptığınız işleri, haberleri ve içerikleri buradan yayınlayın. Görsel + başlık + metin yeterli.</p>
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="form-group"><label>Başlık *</label><input type="text" name="title" class="form-control" required value="<?= e($edit['title'] ?? '') ?>"></div>
    <div class="form-group"><label>Kısa Özet (boş bırakılırsa metinden alınır)</label><input type="text" name="excerpt" class="form-control" value="<?= e($edit['excerpt'] ?? '') ?>"></div>
    <div class="form-group"><label>İçerik</label><textarea name="content" class="form-control" style="min-height:220px"><?= e($edit['content'] ?? '') ?></textarea></div>
    <div class="form-row">
      <div class="form-group">
        <label>Kapak Görseli <?= $edit && $edit['image'] ? '(değiştirmek için seçin)' : '' ?></label>
        <input type="file" name="image" class="form-control" accept="image/*">
        <?php if ($edit && $edit['image']): ?><img src="<?= e($edit['image']) ?>" style="height:70px;margin-top:.5rem;border-radius:6px"><?php endif; ?>
      </div>
      <div class="form-group" style="align-self:end">
        <label style="display:flex;align-items:center;gap:.5rem;text-transform:none;letter-spacing:0;font-weight:500;color:var(--ink)">
          <input type="checkbox" name="published" value="1" <?= (!$edit || $edit['published']) ? 'checked' : '' ?>> Yayında
        </label>
      </div>
    </div>
    <button class="btn btn-primary"><?= $edit ? 'Kaydet' : 'Yayınla' ?></button>
    <?php if ($edit): ?><a href="/admin/blog.php" class="btn btn-outline btn-sm" style="margin-left:.5rem">Vazgeç</a><?php endif; ?>
  </form>
</div>

<div class="admin-card">
  <h2><?= count($posts) ?> Yazı</h2>
  <?php if ($posts): ?>
  <table class="admin-table">
    <thead><tr><th></th><th>Başlık</th><th>Durum</th><th>Tarih</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($posts as $p): ?>
      <tr>
        <td style="width:70px"><?php if($p['image']):?><img src="<?= e($p['image']) ?>" style="width:56px;height:40px;object-fit:cover;border-radius:4px"><?php endif;?></td>
        <td><b><?= e($p['title']) ?></b><br><a href="<?= e(post_url($p['slug'])) ?>" target="_blank" style="font-size:.8rem">/blog/<?= e($p['slug']) ?> ↗</a></td>
        <td><?= $p['published'] ? '<span class="tag">Yayında</span>' : '<span class="tag" style="opacity:.6">Taslak</span>' ?></td>
        <td style="white-space:nowrap;color:var(--muted);font-size:.85rem"><?= e(date('d.m.Y', strtotime($p['created_at']))) ?></td>
        <td style="white-space:nowrap">
          <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-icon">Düzenle</a>
          <form method="POST" data-confirm="Yazı silinsin mi?" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="btn btn-danger btn-icon" type="submit">Sil</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><p style="color:var(--muted)">Henüz yazı yok. Yukarıdan ilk yazınızı ekleyin.</p><?php endif; ?>
</div>
<?php admin_footer(); ?>
