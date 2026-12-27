<?php
require_once __DIR__ . '/_layout.php';

$galCount = (int) db()->query('SELECT COUNT(*) FROM gallery')->fetchColumn();
$svcCount = (int) db()->query('SELECT COUNT(*) FROM services')->fetchColumn();
$msgCount = (int) db()->query("SELECT COUNT(*) FROM messages WHERE spam_why=''")->fetchColumn();
$unread   = unread_count();
$recent   = db()->query("SELECT * FROM messages WHERE spam_why='' ORDER BY created_at DESC LIMIT 5")->fetchAll();

admin_header('Panel');
?>
<div class="stat-cards">
  <a class="stat-card" href="/admin/gallery.php" style="color:inherit"><b><?= $galCount ?></b><span>Galeri görseli</span></a>
  <a class="stat-card" href="/admin/services.php" style="color:inherit"><b><?= $svcCount ?></b><span>Hizmet</span></a>
  <a class="stat-card" href="/admin/messages.php" style="color:inherit"><b><?= $msgCount ?></b><span>Toplam mesaj</span></a>
  <a class="stat-card" href="/admin/messages.php" style="color:inherit"><b style="color:<?= $unread?'var(--gold-dk)':'var(--muted)' ?>"><?= $unread ?></b><span>Okunmamış mesaj</span></a>
</div>

<div class="admin-card">
  <h2>Hızlı İşlemler</h2>
  <div style="display:flex;gap:.7rem;flex-wrap:wrap">
    <a href="/admin/gallery.php" class="btn btn-primary btn-sm">+ Görsel Yükle</a>
    <a href="/admin/services.php" class="btn btn-outline btn-sm">Hizmet Düzenle</a>
    <a href="/admin/settings.php" class="btn btn-outline btn-sm">Site Ayarları</a>
    <a href="/" target="_blank" class="btn btn-outline btn-sm">Siteyi Gör ↗</a>
  </div>
</div>

<div class="admin-card">
  <h2>Son Mesajlar</h2>
  <?php if ($recent): ?>
  <table class="admin-table">
    <thead><tr><th>Ad</th><th>İletişim</th><th>Organizasyon</th><th>Tarih</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $m): ?>
      <tr class="<?= $m['is_read']?'':'row-unread' ?>">
        <td><b><?= e($m['name']) ?></b></td>
        <td><?= e($m['phone'] ?: $m['email']) ?></td>
        <td><?= e($m['event_type']) ?> <?= $m['event_date']? '· '.e(msg_date($m['event_date'])):'' ?></td>
        <td><?= e(tr_time($m['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div style="margin-top:1rem"><a href="/admin/messages.php" class="btn btn-outline btn-sm">Tüm Mesajlar →</a></div>
  <?php else: ?><p class="empty-state" style="color:var(--muted)">Henüz mesaj yok.</p><?php endif; ?>
</div>
<?php admin_footer(); ?>
