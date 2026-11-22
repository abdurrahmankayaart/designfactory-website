<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'read')   db()->prepare('UPDATE messages SET is_read=1 WHERE id=?')->execute([$id]);
    if ($action === 'unread') db()->prepare('UPDATE messages SET is_read=0 WHERE id=?')->execute([$id]);
    if ($action === 'delete') { db()->prepare('DELETE FROM messages WHERE id=?')->execute([$id]); flash('Mesaj silindi.'); }
    redirect('/admin/messages.php');
}

$msgs = db()->query('SELECT * FROM messages ORDER BY is_read, created_at DESC')->fetchAll();
admin_header('Mesajlar');
?>
<div class="admin-card">
  <h2><?= count($msgs) ?> Mesaj</h2>
  <?php if ($msgs): ?>
  <table class="admin-table">
    <thead><tr><th>Ad / İletişim</th><th>Organizasyon</th><th>Mesaj</th><th>Tarih</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($msgs as $m): ?>
      <tr class="<?= $m['is_read']?'':'row-unread' ?>">
        <td>
          <b><?= e($m['name']) ?></b><?php if(!$m['is_read']):?> <span class="tag">YENİ</span><?php endif;?><br>
          <?php if($m['phone']):?><a href="tel:<?= e(phone_raw($m['phone'])) ?>"><?= e($m['phone']) ?></a><br><?php endif;?>
          <?php if($m['email']):?><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><?php endif;?>
        </td>
        <td><?= e($m['event_type']) ?><?php if($m['event_date']):?><br><span style="color:var(--muted)"><?= e($m['event_date']) ?></span><?php endif;?></td>
        <td style="max-width:320px"><?= nl2br(e($m['message'])) ?></td>
        <td style="white-space:nowrap;color:var(--muted);font-size:.85rem"><?= e(date('d.m.Y H:i', strtotime($m['created_at']))) ?></td>
        <td style="white-space:nowrap">
          <form method="POST" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $m['id'] ?>">
            <input type="hidden" name="action" value="<?= $m['is_read']?'unread':'read' ?>">
            <button class="btn btn-outline btn-icon" type="submit"><?= $m['is_read']?'Okunmadı yap':'Okundu' ?></button>
          </form>
          <form method="POST" data-confirm="Mesaj silinsin mi?" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $m['id'] ?>">
            <input type="hidden" name="action" value="delete">
            <button class="btn btn-danger btn-icon" type="submit">Sil</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><p style="color:var(--muted)">Henüz mesaj yok. Site iletişim formundan gelen talepler burada listelenir.</p><?php endif; ?>
</div>
<?php admin_footer(); ?>
