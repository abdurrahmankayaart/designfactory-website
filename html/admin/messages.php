<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post_str('action');
    $id     = (int) post_str('id');
    if ($action === 'read')     db()->prepare('UPDATE messages SET is_read=1 WHERE id=?')->execute([$id]);
    if ($action === 'unread')   db()->prepare('UPDATE messages SET is_read=0 WHERE id=?')->execute([$id]);
    if ($action === 'read_all') { db()->exec("UPDATE messages SET is_read=1 WHERE spam_why=''"); flash('Tüm mesajlar okundu olarak işaretlendi.'); }
    if ($action === 'spam')     { db()->prepare("UPDATE messages SET spam_why='Sen ayırdın' WHERE id=?")->execute([$id]); flash('Mesaj Şüpheli sekmesine taşındı.'); }
    if ($action === 'restore')  { db()->prepare("UPDATE messages SET spam_why='', is_read=0 WHERE id=?")->execute([$id]); flash('Mesaj geri alındı, Tümü sekmesinde.'); }
    // Yalnızca sayfada görünenleri siler: id, listelenen en yeni şüpheli mesaj
    if ($action === 'spam_clear') { $st = db()->prepare("DELETE FROM messages WHERE spam_why<>'' AND id<=?"); $st->execute([$id]); flash($st->rowCount() . ' şüpheli mesaj silindi.'); }
    if ($action === 'delete')   { db()->prepare('DELETE FROM messages WHERE id=?')->execute([$id]); flash('Mesaj silindi.'); }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') json_out(['ok' => true, 'unread' => unread_count()]);
    redirect('/admin/messages.php' . (in_array(post_str('f'), ['yeni', 'supheli'], true) ? '?f=' . post_str('f') : ''));
}

// WhatsApp'ta hazır gelen ilk mesaj (göndermeden önce düzenlenebilir)
function msg_reply(array $m): string {
    $about = ($m['event_date'] ? msg_date($m['event_date']) . ' tarihli ' : '') . ($m['event_type'] ? $m['event_type'] . ' ' : '') . 'talebiniz';
    return 'Merhaba ' . $m['name'] . ', ben ' . get_setting('site_name', 'Design Factory') . ' ekibinden yazıyorum. '
         . mb_strtoupper(mb_substr($about, 0, 1)) . mb_substr($about, 1) . ' bize ulaştı.';
}

$f      = in_array($_GET['f'] ?? '', ['yeni', 'supheli'], true) ? $_GET['f'] : '';
$spam   = $f === 'supheli';
$unread = unread_count();
$total  = (int) db()->query("SELECT COUNT(*) FROM messages WHERE spam_why=''")->fetchColumn();
$spams  = (int) db()->query("SELECT COUNT(*) FROM messages WHERE spam_why<>''")->fetchColumn();
$msgs   = db()->query('SELECT * FROM messages WHERE ' . match ($f) {
    'supheli' => "spam_why<>'' ORDER BY id DESC",
    'yeni'    => "spam_why='' AND is_read=0 ORDER BY created_at DESC, id DESC",
    default   => "spam_why='' ORDER BY is_read, created_at DESC, id DESC",
})->fetchAll();
admin_header('Mesajlar');
?>
<div class="msg-top">
  <nav class="chips" aria-label="Mesaj süzgeci">
    <a href="/admin/messages.php" class="chip <?= $f === '' ? 'active' : '' ?>">Tümü <b><?= $total ?></b></a>
    <a href="?f=yeni" class="chip <?= $f === 'yeni' ? 'active' : '' ?>">Okunmamış <b data-unread><?= $unread ?></b></a>
    <a href="?f=supheli" class="chip <?= $spam ? 'active' : '' ?>">Şüpheli <b><?= $spams ?></b></a>
  </nav>
  <?php if ($spam && $msgs): ?>
  <form method="POST" data-confirm="<?= count($msgs) ?> şüpheli mesajın hepsi silinsin mi? Geri alınamaz.">
    <?= csrf_field() ?><input type="hidden" name="f" value="supheli"><input type="hidden" name="id" value="<?= (int) $msgs[0]['id'] ?>">
    <button class="link-btn danger" name="action" value="spam_clear">Hepsini sil</button>
  </form>
  <?php elseif ($unread && !$spam): ?>
  <form method="POST" data-confirm="Tüm mesajlar okundu olarak işaretlensin mi?">
    <?= csrf_field() ?><button class="link-btn" name="action" value="read_all">Hepsini okundu yap</button>
  </form>
  <?php endif; ?>
</div>
<?php if ($spam && $msgs): ?><p class="msg-hint">Reklam ya da bot olduğu düşünülen mesajlar. İçlerindeki bağlantıları açma. Gerçek bir müşteri görürsen geri al.</p><?php endif; ?>

<?php foreach ($msgs as $m): $wa = wa_number($m['phone'] ?? ''); $new = !$m['is_read'] && !$spam; ?>
<article class="msg<?= $new ? ' new' : '' ?>" data-id="<?= (int) $m['id'] ?>">
  <header>
    <h2><?= e($m['name']) ?></h2>
    <span class="tag msg-new">Yeni</span>
    <?php if ($spam): ?><span class="tag"><?= e($m['spam_why']) ?></span><?php endif; ?>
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
    <?php if (!$spam):   // şüpheli mesaja yanlışlıkla cevap yazılmasın ?>
    <?php if ($wa): ?><a class="btn-primary btn-sm" data-reply href="https://wa.me/<?= $wa ?>?text=<?= e(rawurlencode(msg_reply($m))) ?>" target="_blank" rel="noopener"><?= social_svg('whatsapp') ?>WhatsApp'tan yaz</a><?php endif; ?>
    <?php if ($m['phone']): ?><a class="btn-outline btn-sm" data-reply href="tel:<?= e(phone_raw($m['phone'])) ?>">Ara</a><?php endif; ?>
    <?php if ($m['email']): ?><a class="btn-outline btn-sm" data-reply href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode(get_setting('site_name', 'Design Factory') . ' — Teklif talebiniz')) ?>">E-posta</a><?php endif; ?>
    <?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="f" value="<?= $f ?>">
      <?php if ($spam): ?>
      <button class="link-btn" name="action" value="restore">Müşteri, geri al</button>
      <?php else: ?>
      <button class="link-btn" name="action" value="<?= $new ? 'read' : 'unread' ?>"><?= $new ? 'Okundu yap' : 'Okunmadı yap' ?></button>
      <button class="link-btn" name="action" value="spam">Şüpheliye taşı</button>
      <?php endif; ?>
      <button class="link-btn danger" name="action" value="delete" data-confirm="<?= e($m['name']) ?> adlı kişinin mesajı silinsin mi?">Sil</button>
    </form>
  </div>
</article>
<?php endforeach; ?>
<?php if (!$msgs): ?>
<p class="ph-empty"><?= match ($f) { 'supheli' => 'Şüpheli mesaj yok.', 'yeni' => 'Okunmamış mesaj yok.', default => 'Henüz mesaj yok. Sitedeki iletişim formundan gelen talepler burada görünür.' } ?></p>
<?php endif; ?>
<?php admin_footer(['admin-messages.js']); ?>
