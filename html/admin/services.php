<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        db()->prepare('INSERT INTO services (title,description,icon,sort_order) VALUES (?,?,?,?)')
            ->execute([mb_substr(trim($_POST['title']??''),0,120), mb_substr(trim($_POST['description']??''),0,1000),
                       mb_substr(trim($_POST['icon']??''),0,16), (int)($_POST['sort_order']??0)]);
        flash('Hizmet eklendi.');
    }
    if ($action === 'update') {
        db()->prepare('UPDATE services SET title=?, description=?, icon=?, sort_order=? WHERE id=?')
            ->execute([mb_substr(trim($_POST['title']??''),0,120), mb_substr(trim($_POST['description']??''),0,1000),
                       mb_substr(trim($_POST['icon']??''),0,16), (int)($_POST['sort_order']??0), (int)$_POST['id']]);
        flash('Hizmet güncellendi.');
    }
    if ($action === 'delete') {
        db()->prepare('DELETE FROM services WHERE id=?')->execute([(int)$_POST['id']]);
        flash('Hizmet silindi.');
    }
    redirect('/admin/services.php');
}

$services = db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
admin_header('Hizmetler');
?>
<div class="admin-card">
  <h2>Yeni Hizmet Ekle</h2>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Başlık</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label>İkon (emoji)</label><input type="text" name="icon" class="form-control" placeholder="✦" maxlength="16"></div>
    </div>
    <div class="form-group"><label>Açıklama</label><textarea name="description" class="form-control"></textarea></div>
    <div class="form-group" style="max-width:120px"><label>Sıra</label><input type="number" name="sort_order" class="form-control" value="<?= count($services)+1 ?>"></div>
    <button class="btn btn-primary">Ekle</button>
  </form>
</div>

<div class="admin-card">
  <h2><?= count($services) ?> Hizmet</h2>
  <?php if ($services): ?>
    <?php foreach ($services as $sv): ?>
    <form method="POST" style="border:1px solid var(--line);border-radius:10px;padding:1rem;margin-bottom:.8rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" value="<?= $sv['id'] ?>">
      <div class="form-row">
        <div class="form-group" style="margin:0"><label>Başlık</label><input type="text" name="title" class="form-control" value="<?= e($sv['title']) ?>" required></div>
        <div style="display:flex;gap:.6rem">
          <div class="form-group" style="margin:0;max-width:90px"><label>İkon</label><input type="text" name="icon" class="form-control" value="<?= e($sv['icon']) ?>" maxlength="16"></div>
          <div class="form-group" style="margin:0;max-width:80px"><label>Sıra</label><input type="number" name="sort_order" class="form-control" value="<?= (int)$sv['sort_order'] ?>"></div>
        </div>
      </div>
      <div class="form-group"><label>Açıklama</label><textarea name="description" class="form-control" style="min-height:70px"><?= e($sv['description']) ?></textarea></div>
      <div style="display:flex;gap:.5rem">
        <button class="btn btn-outline btn-sm" type="submit">Kaydet</button>
        <button class="btn btn-danger btn-sm" type="submit" formnovalidate onclick="this.form.querySelector('[name=action]').value='delete';return confirm('Bu hizmet silinsin mi?')">Sil</button>
      </div>
    </form>
    <?php endforeach; ?>
  <?php else: ?><p style="color:var(--muted)">Henüz hizmet yok.</p><?php endif; ?>
</div>
<?php admin_footer(); ?>
