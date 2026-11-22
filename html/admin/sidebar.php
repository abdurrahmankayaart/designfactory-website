<?php $cur = basename($_SERVER['SCRIPT_NAME']); $unread = unread_count(); ?>
<aside class="admin-sidebar" id="adminSidebar">
  <div class="logo"><?= e(get_setting('site_name','Düğün Organizasyon')) ?><small>Yönetim Paneli</small></div>
  <nav class="admin-nav">
    <a href="/admin/index.php"    class="<?= $cur==='index.php'?'active':'' ?>">📊 Panel</a>
    <a href="/admin/gallery.php"  class="<?= $cur==='gallery.php'?'active':'' ?>">🖼️ Galeri</a>
    <a href="/admin/services.php" class="<?= $cur==='services.php'?'active':'' ?>">✦ Hizmetler</a>
    <a href="/admin/messages.php" class="<?= $cur==='messages.php'?'active':'' ?>">✉️ Mesajlar<?php if($unread):?><span class="badge"><?= $unread ?></span><?php endif;?></a>
    <span class="sep">Ayarlar</span>
    <a href="/admin/settings.php" class="<?= $cur==='settings.php'?'active':'' ?>">⚙️ Site Ayarları</a>
    <a href="/admin/logout.php" style="margin-top:.6rem">↩ Çıkış Yap</a>
  </nav>
</aside>
