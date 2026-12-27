<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post_str('action');
    $id     = (int) post_str('id');
    if ($action === 'read')     db()->prepare('UPDATE messages SET is_read=1 WHERE id=?')->execute([$id]);
    if ($action === 'unread')   db()->prepare('UPDATE messages SET is_read=0 WHERE id=?')->execute([$id]);
    if ($action === 'read_all') { db()->exec('UPDATE messages SET is_read=1'); flash('Tüm mesajlar okundu olarak işaretlendi.'); }
    if ($action === 'delete')   { db()->prepare('DELETE FROM messages WHERE id=?')->execute([$id]); flash('Mesaj silindi.'); }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') json_out(['ok' => true, 'unread' => unread_count()]);
    redirect('/admin/messages.php' . (post_str('f') === 'yeni' ? '?f=yeni' : ''));
}

// WhatsApp'ta hazır gelen ilk mesaj (göndermeden önce düzenlenebilir)
function msg_reply(array $m): string {
    $about = ($m['event_date'] ? msg_date($m['event_date']) . ' tarihli ' : '') . ($m['event_type'] ? $m['event_type'] . ' ' : '') . 'talebiniz';
    return 'Merhaba ' . $m['name'] . ', ben ' . get_setting('site_name', 'Design Factory') . ' ekibinden yazıyorum. '
         . mb_strtoupper(mb_substr($about, 0, 1)) . mb_substr($about, 1) . ' bize ulaştı.';
}

$onlyNew = ($_GET['f'] ?? '') === 'yeni';
$unread  = unread_count();
$total   = (int) db()->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$msgs    = db()->query('SELECT * FROM messages ' . ($onlyNew ? 'WHERE is_read=0 ' : '') . 'ORDER BY is_read, created_at DESC, id DESC')->fetchAll();
admin_header('Mesajlar');
?>
<div class="msg-top">
  <nav class="chips" aria-label="Mesaj süzgeci">
    <a href="/admin/messages.php" class="chip <?= $onlyNew ? '' : 'active' ?>">Tümü <b><?= $total ?></b></a>
    <a href="?f=yeni" class="chip <?= $onlyNew ? 'active' : '' ?>">Okunmamış <b data-unread><?= $unread ?></b></a>
  </nav>
  <?php if ($unread): ?>
  <form method="POST" data-confirm="Tüm mesajlar okundu olarak işaretlensin mi?">
    <?= csrf_field() ?><button class="link-btn" name="action" value="read_all">Hepsini okundu yap</button>
  </form>
  <?php endif; ?>
</div>

<?php foreach ($msgs as $m): $wa = wa_number($m['phone'] ?? ''); $new = !$m['is_read']; ?>
<article class="msg<?= $new ? ' new' : '' ?>" data-id="<?= (int) $m['id'] ?>">
  <header>
    <h2><?= e($m['name']) ?></h2>
    <span class="tag msg-new">Yeni</span>
    <time><?= e(tr_time($m['created_at'])) ?></time>
  </header>
  <p class="msg-meta">
    <?php if ($m['event_type']): ?><span><?= e($m['event_type']) ?></span><?php endif; ?>
    <?php if ($m['event_date']): ?><span>Etkinlik: <?= e(msg_date($m['event_date'])) ?></span><?php endif; ?>
    <?php if ($m['phone']): ?><span><?= e($m['phone']) ?></span><?php endif; ?>
    <?php if ($m['email']): ?><span><?= e($m['email']) ?></span><?php endif; ?>
  </p>
  <?php if ($m['message']): ?><p class="msg-body"><?= nl2br(e($m['message'])) ?></p><?php endif; ?>
  <div class="msg-act">
    <?php if ($wa): ?><a class="btn-primary btn-sm" data-reply href="https://wa.me/<?= $wa ?>?text=<?= e(rawurlencode(msg_reply($m))) ?>" target="_blank" rel="noopener"><?= social_svg('whatsapp') ?>WhatsApp'tan yaz</a><?php endif; ?>
    <?php if ($m['phone']): ?><a class="btn-outline btn-sm" data-reply href="tel:<?= e(phone_raw($m['phone'])) ?>">Ara</a><?php endif; ?>
    <?php if ($m['email']): ?><a class="btn-outline btn-sm" data-reply href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode(get_setting('site_name', 'Design Factory') . ' — Teklif talebiniz')) ?>">E-posta</a><?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="f" value="<?= $onlyNew ? 'yeni' : '' ?>">
      <button class="link-btn" name="action" value="<?= $new ? 'read' : 'unread' ?>"><?= $new ? 'Okundu yap' : 'Okunmadı yap' ?></button>
      <button class="link-btn danger" name="action" value="delete" data-confirm="<?= e($m['name']) ?> adlı kişinin mesajı silinsin mi?">Sil</button>
    </form>
  </div>
</article>
<?php endforeach; ?>
<?php if (!$msgs): ?>
<p class="ph-empty"><?= $onlyNew ? 'Okunmamış mesaj yok.' : 'Henüz mesaj yok. Sitedeki iletişim formundan gelen talepler burada görünür.' ?></p>
<?php endif; ?>
<?php admin_footer(['admin-messages.js']); ?>
