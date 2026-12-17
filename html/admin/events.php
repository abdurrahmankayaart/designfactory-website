<?php
require_once __DIR__ . '/_layout.php';

function ev_unique_slug(string $title, int $ignoreId = 0): string {
    $base = slugify($title) ?: 'etkinlik';
    $slug = $base; $i = 2;
    $st = db()->prepare('SELECT id FROM events WHERE slug=? AND id<>? LIMIT 1');
    while (true) {
        $st->execute([$slug, $ignoreId]);
        if (!$st->fetchColumn()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'ev_add') {
        $title = mb_substr(trim($_POST['title'] ?? ''), 0, 160);
        if ($title !== '') {
            $slug  = ev_unique_slug($title);
            $cover = upload_image($_FILES['cover'] ?? [], 'etkinlik') ?? '';
            db()->prepare('INSERT INTO events (title,slug,venue,event_year,cover,description,sort_order) VALUES (?,?,?,?,?,?,?)')
                ->execute([
                    $title, $slug,
                    mb_substr(trim($_POST['venue'] ?? ''), 0, 160),
                    preg_replace('/\D+/', '', mb_substr(trim($_POST['event_year'] ?? ''), 0, 8)),
                    $cover,
                    mb_substr(trim($_POST['description'] ?? ''), 0, 4000),
                    (int) ($_POST['sort_order'] ?? 0),
                ]);
            flash('Etkinlik oluşturuldu. Şimdi fotoğraflarını yükleyin.');
            redirect('/admin/events.php?id=' . (int) db()->lastInsertId());
        }
        flash('Etkinlik başlığı gerekli.', 'danger');
        redirect('/admin/events.php');
    }

    if ($action === 'ev_update') {
        $id = (int) $_POST['id'];
        $title = mb_substr(trim($_POST['title'] ?? ''), 0, 160);
        if ($title !== '') {
            $slug = ev_unique_slug($title, $id);
            db()->prepare('UPDATE events SET title=?, slug=?, venue=?, event_year=?, description=?, featured=?, sort_order=? WHERE id=?')
                ->execute([
                    $title, $slug,
                    mb_substr(trim($_POST['venue'] ?? ''), 0, 160),
                    preg_replace('/\D+/', '', mb_substr(trim($_POST['event_year'] ?? ''), 0, 8)),
                    mb_substr(trim($_POST['description'] ?? ''), 0, 4000),
                    isset($_POST['featured']) ? 1 : 0,
                    (int) ($_POST['sort_order'] ?? 0),
                    $id,
                ]);
            flash('Etkinlik güncellendi.');
        }
        redirect('/admin/events.php?id=' . $id);
    }

    if ($action === 'ev_delete') {
        $id = (int) $_POST['id'];
        $imgs = db()->prepare('SELECT image FROM event_images WHERE event_id=?');
        $imgs->execute([$id]);
        foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $im) delete_upload($im);
        $cov = db()->prepare('SELECT cover FROM events WHERE id=?'); $cov->execute([$id]);
        delete_upload($cov->fetchColumn() ?: null);
        db()->prepare('DELETE FROM event_images WHERE event_id=?')->execute([$id]);
        db()->prepare('DELETE FROM events WHERE id=?')->execute([$id]);
        flash('Etkinlik ve fotoğrafları silindi.');
        redirect('/admin/events.php');
    }

    if ($action === 'img_add') {
        $id = (int) $_POST['id'];
        $added = 0;
        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                $path = upload_image([
                    'tmp_name' => $tmp,
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ], 'etkinlik');
                if ($path) {
                    db()->prepare('INSERT INTO event_images (event_id,image,sort_order) VALUES (?,?,?)')->execute([$id, $path, $i]);
                    $added++;
                }
            }
            // Kapak boşsa ilk fotoğrafı otomatik kapak yap
            $cov = db()->prepare('SELECT cover FROM events WHERE id=?'); $cov->execute([$id]);
            if (!$cov->fetchColumn()) {
                $f = db()->prepare('SELECT image FROM event_images WHERE event_id=? ORDER BY sort_order, id LIMIT 1'); $f->execute([$id]);
                if ($im = $f->fetchColumn()) db()->prepare('UPDATE events SET cover=? WHERE id=?')->execute([$im, $id]);
            }
        }
        flash($added ? "$added fotoğraf eklendi." : 'Geçerli fotoğraf seçilmedi (JPG, PNG, WEBP — maks. 25MB).', $added ? 'success' : 'danger');
        redirect('/admin/events.php?id=' . $id);
    }

    if ($action === 'img_delete') {
        $id = (int) $_POST['id']; $imgId = (int) $_POST['img_id'];
        $st = db()->prepare('SELECT image FROM event_images WHERE id=? AND event_id=?'); $st->execute([$imgId, $id]);
        $im = $st->fetchColumn();
        if ($im) {
            delete_upload($im);
            db()->prepare('DELETE FROM event_images WHERE id=?')->execute([$imgId]);
            // Silinen görsel kapaksa, kalan ilk fotoğrafı kapak yap
            $cov = db()->prepare('SELECT cover FROM events WHERE id=?'); $cov->execute([$id]);
            if ($cov->fetchColumn() === $im) {
                $f = db()->prepare('SELECT image FROM event_images WHERE event_id=? ORDER BY sort_order, id LIMIT 1'); $f->execute([$id]);
                db()->prepare('UPDATE events SET cover=? WHERE id=?')->execute([$f->fetchColumn() ?: '', $id]);
            }
        }
        flash('Fotoğraf silindi.');
        redirect('/admin/events.php?id=' . $id);
    }

    if ($action === 'img_cover') {
        $id = (int) $_POST['id'];
        $st = db()->prepare('SELECT image FROM event_images WHERE id=? AND event_id=?'); $st->execute([(int) $_POST['img_id'], $id]);
        if ($im = $st->fetchColumn()) {
            db()->prepare('UPDATE events SET cover=? WHERE id=?')->execute([$im, $id]);
            flash('Kapak güncellendi.');
        }
        redirect('/admin/events.php?id=' . $id);
    }
}

$editId = (int) ($_GET['id'] ?? 0);
$event  = null;
if ($editId) { $st = db()->prepare('SELECT * FROM events WHERE id=?'); $st->execute([$editId]); $event = $st->fetch(); }

admin_header('Etkinlikler');

if ($event):
    $imgs = db()->prepare('SELECT * FROM event_images WHERE event_id=? ORDER BY sort_order, id');
    $imgs->execute([$event['id']]);
    $imgs = $imgs->fetchAll();
?>
  <a href="/admin/events.php" class="btn btn-outline btn-sm" style="margin-bottom:1rem">← Tüm etkinlikler</a>

  <div class="admin-card">
    <h2>Etkinlik Bilgileri</h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="ev_update">
      <input type="hidden" name="id" value="<?= $event['id'] ?>">
      <div class="form-row">
        <div class="form-group"><label>Başlık (çift adı — ör. Ayşe &amp; Mehmet)</label><input type="text" name="title" class="form-control" value="<?= e($event['title']) ?>" required></div>
        <div class="form-group"><label>Mekan</label><input type="text" name="venue" class="form-control" value="<?= e($event['venue']) ?>" placeholder="ör. Çırağan Sarayı"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Yıl</label><input type="text" name="event_year" class="form-control" value="<?= e($event['event_year']) ?>" placeholder="2025"></div>
        <div class="form-group"><label>Sıra (küçük önce)</label><input type="number" name="sort_order" class="form-control" value="<?= (int) $event['sort_order'] ?>"></div>
      </div>
      <div class="form-group"><label>Açıklama (opsiyonel)</label><textarea name="description" class="form-control" placeholder="Etkinlik hakkında kısa bir anlatım..."><?= e($event['description']) ?></textarea></div>
      <label style="display:flex;align-items:center;gap:.4rem;margin-bottom:1rem;color:var(--muted)"><input type="checkbox" name="featured" value="1" <?= $event['featured'] ? 'checked' : '' ?>> Öne çıkan etkinlik (listede önce)</label>
      <button class="btn btn-primary">Kaydet</button>
      <a href="<?= e(event_url($event['slug'])) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-left:.5rem">Sayfayı Gör ↗</a>
    </form>
  </div>

  <div class="admin-card">
    <h2>Fotoğraflar (<?= count($imgs) ?>)</h2>
    <p class="hint">Bu etkinliğin fotoğraflarını yükleyin. Birden fazla seçilebilir. Kapak; ana sayfa vitrininde ve iş sayfasının başında görünür.</p>
    <form method="POST" enctype="multipart/form-data" style="margin-bottom:1.2rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="img_add">
      <input type="hidden" name="id" value="<?= $event['id'] ?>">
      <div class="form-group"><input type="file" name="images[]" class="form-control" accept="image/*" multiple required></div>
      <button class="btn btn-primary">Fotoğraf Yükle</button>
    </form>
    <?php if ($imgs): ?>
    <div class="admin-grid">
      <?php foreach ($imgs as $im): $isCover = ($im['image'] === $event['cover']); ?>
        <div class="cell">
          <img src="<?= e($im['image']) ?>" alt="">
          <div class="cell-body">
            <?php if ($isCover): ?>
              <span class="chip active" style="display:inline-block;margin-bottom:.45rem">★ Kapak</span>
            <?php else: ?>
              <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="img_cover"><input type="hidden" name="id" value="<?= $event['id'] ?>"><input type="hidden" name="img_id" value="<?= $im['id'] ?>"><button class="btn btn-outline btn-icon btn-block" type="submit">Kapak Yap</button></form>
            <?php endif; ?>
            <form method="POST" data-confirm="Bu fotoğraf silinsin mi?" style="margin-top:.4rem"><?= csrf_field() ?><input type="hidden" name="action" value="img_delete"><input type="hidden" name="id" value="<?= $event['id'] ?>"><input type="hidden" name="img_id" value="<?= $im['id'] ?>"><button class="btn btn-danger btn-icon btn-block" type="submit">Sil</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p style="color:var(--muted)">Henüz fotoğraf yok. Yukarıdan yükleyin.</p><?php endif; ?>
  </div>

<?php else:
    $events = db()->query('SELECT e.*, (SELECT COUNT(*) FROM event_images ei WHERE ei.event_id=e.id) AS photo_count FROM events e ORDER BY e.featured DESC, e.sort_order, e.id DESC')->fetchAll();
?>
  <div class="admin-card">
    <h2>Yeni Etkinlik</h2>
    <p class="hint">Gerçek bir işinizi vaka olarak ekleyin: çift adı, mekan ve yıl. Kaydedince fotoğraflarını yükleyebilirsiniz. Ana sayfadaki “Seçili işlerimiz” bölümü bu etkinlikleri kart olarak gösterir.</p>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="ev_add">
      <div class="form-row">
        <div class="form-group"><label>Başlık (çift adı — ör. Ayşe &amp; Mehmet)</label><input type="text" name="title" class="form-control" placeholder="Ayşe & Mehmet" required></div>
        <div class="form-group"><label>Mekan</label><input type="text" name="venue" class="form-control" placeholder="Çırağan Sarayı"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Yıl</label><input type="text" name="event_year" class="form-control" placeholder="2025"></div>
        <div class="form-group"><label>Kapak görseli (opsiyonel)</label><input type="file" name="cover" class="form-control" accept="image/*"></div>
      </div>
      <div class="form-group"><label>Açıklama (opsiyonel)</label><textarea name="description" class="form-control" placeholder="Etkinlik hakkında kısa bir anlatım..."></textarea></div>
      <button class="btn btn-primary">Etkinlik Oluştur</button>
    </form>
  </div>

  <div class="admin-card">
    <h2>Etkinlikler (<?= count($events) ?>)</h2>
    <?php if ($events): ?>
    <div class="admin-grid">
      <?php foreach ($events as $ev):
        $meta = trim(($ev['venue'] ?: '') . ($ev['venue'] && $ev['event_year'] ? ' · ' : '') . ($ev['event_year'] ?: '')); ?>
        <div class="cell">
          <?php if ($ev['cover']): ?><img src="<?= e($ev['cover']) ?>" alt="">
          <?php else: ?><div style="aspect-ratio:4/3;background:var(--bg-3);display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:.8rem">Kapak yok</div><?php endif; ?>
          <div class="cell-body">
            <b style="display:block"><?= e($ev['title']) ?><?= $ev['featured'] ? ' ★' : '' ?></b>
            <small style="color:var(--muted)"><?= e($meta ?: 'Mekan/yıl belirtilmedi') ?> · <?= (int) $ev['photo_count'] ?> foto</small>
            <a href="?id=<?= $ev['id'] ?>" class="btn btn-outline btn-icon btn-block" style="margin-top:.5rem">Düzenle &amp; Fotoğraflar</a>
            <form method="POST" data-confirm="Etkinlik ve tüm fotoğrafları silinsin mi?" style="margin-top:.4rem"><?= csrf_field() ?><input type="hidden" name="action" value="ev_delete"><input type="hidden" name="id" value="<?= $ev['id'] ?>"><button class="btn btn-danger btn-icon btn-block" type="submit">Sil</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p style="color:var(--muted)">Henüz etkinlik yok. Yukarıdan ekleyin.</p><?php endif; ?>
  </div>
<?php endif; ?>
<?php admin_footer(); ?>
