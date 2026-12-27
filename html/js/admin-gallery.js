/* Galeri: sürükle-bırak yükleme, sıralama, yerinde düzenleme, toplu işlem */
(() => {
  const { toast, send, prepare, isHeic } = window.Admin;
  const $ = id => document.getElementById(id);
  const grid = $('phGrid'), drop = $('drop'), status = $('upStatus'), bulk = $('bulk'), bulkCat = $('bulkCat');
  const filter = grid.dataset.filter;
  const tiles = () => [...grid.querySelectorAll('.ph:not(.up)')];
  const picked = () => tiles().filter(t => t.classList.contains('sel'));
  const idsOf = list => list.map(t => t.dataset.id).join(',');
  const plural = n => `${n} fotoğraf`;

  function refresh() {
    const n = picked().length, all = tiles().length;
    bulk.hidden = !n;
    document.body.classList.toggle('has-bulk', n > 0);
    $('bulkN').textContent = `${n} seçili`;
    $('selAll').textContent = n && n === all ? 'Seçimi kaldır' : 'Tümünü seç';
    $('gBar').hidden = !all;
    $('phEmpty').hidden = grid.children.length > 0;
  }
  // Kategori sayılarını süzgeçte güncel tut
  function count(slug, d) {
    document.querySelectorAll('.chips .chip').forEach((c, i) => {
      if (i === 0 ? slug === '*' : c.search === '?f=' + slug) { const b = c.querySelector('b'); b.textContent = +b.textContent + d; }
    });
  }
  const fail = err => toast(err.message, true);

  /* ── Yükleme ── */
  let queue = [], active = 0, done = 0, total = 0, failed = 0, batch = [];
  function addFiles(files) {
    const list = [...files].filter(f => f.type.startsWith('image/') || isHeic(f));
    if (!list.length) return toast('Bu dosyalar fotoğraf değil. JPG, PNG veya WEBP seçin.', true);
    const cat = $('upCat').value, frag = document.createDocumentFragment();
    for (const file of list) {
      const tile = $('phTpl').content.firstElementChild.cloneNode(true);
      tile.classList.add('up');
      tile.querySelector('.ph-cat').value = cat;
      frag.append(tile);
      queue.push({ file, tile, cat });
      batch.push(tile);
    }
    grid.prepend(frag);
    total += list.length;
    refresh(); report(); pump();
  }
  function report() {
    status.hidden = !total;
    const busy = done + failed < total;
    drop.classList.toggle('busy', busy);
    status.textContent = busy ? `Yükleniyor: ${done + failed} / ${total}`
      : failed ? `${plural(done)} yüklendi, ${failed} tanesi yüklenemedi. Nedeni kartların üzerinde yazıyor.`
      : `${plural(done)} yüklendi.`;
  }
  function pump() {
    while (active < 3 && queue.length) { active++; upload(queue.shift()).finally(() => { active--; queue.length || active ? pump() : finish(); }); }
  }
  async function upload({ file, tile, cat }) {
    const img = tile.querySelector('img'), bar = tile.querySelector('.ph-bar i');
    try {
      const p = await prepare(file);
      if (p.thumb) img.src = p.thumb;
      if (p.unreadable && isHeic(file)) throw new Error('iPhone (HEIC) dosyası bu tarayıcıda açılmıyor. Safari ile yükleyin ya da JPG kaydedin.');
      if (p.file.size > 25 * 1024 * 1024) throw new Error('Dosya 25 MB sınırını aşıyor.');
      const { item } = await send({ action: 'upload', category: cat, image: p.file }, v => { bar.style.transform = `scaleX(${v})`; });
      tile.dataset.id = item.id;
      if (!p.thumb) img.src = item.image;
      tile.classList.remove('up');
      done++; count(cat, 1); count('*', 1);
    } catch (err) {
      failed++;
      tile.classList.add('bad');
      tile.querySelector('.ph-err').textContent = `${file.name}: ${err.message}`;
    }
    report(); refresh();
  }
  function finish() {
    const ok = batch.filter(t => !t.classList.contains('up'));
    batch = []; total = done = failed = 0;
    if (ok.length > 1) saveOrder(false);   // seçilen sırayı koru
  }
  $('upFiles').addEventListener('change', e => { addFiles(e.target.files); e.target.value = ''; });
  addEventListener('beforeunload', e => { if (active || queue.length) e.preventDefault(); });

  // Sayfanın her yerine bırakılabilir
  let depth = 0;
  const hasFiles = e => e.dataTransfer?.types.includes('Files');
  addEventListener('dragenter', e => { if (hasFiles(e)) { depth++; drop.classList.add('over'); } });
  addEventListener('dragleave', e => { if (hasFiles(e) && --depth <= 0) { depth = 0; drop.classList.remove('over'); } });
  addEventListener('dragover', e => { if (hasFiles(e)) e.preventDefault(); });
  addEventListener('drop', e => { if (!hasFiles(e)) return; e.preventDefault(); depth = 0; drop.classList.remove('over'); addFiles(e.dataTransfer.files); });

  /* ── Sıralama ── */
  function saveOrder(say = true) {
    return send({ action: 'order', ids: idsOf(tiles()) }).then(() => say && toast('Sıra kaydedildi.'), fail);
  }
  let dragged = 0;
  new Sortable(grid, {
    draggable: '.ph:not(.up)', handle: '.ph-img', filter: '.ph-check', preventOnFilter: false,
    animation: 180, forceFallback: true, fallbackTolerance: 5, fallbackOnBody: true,
    delay: 220, delayOnTouchOnly: true, touchStartThreshold: 6,
    ghostClass: 'ph-ghost', fallbackClass: 'ph-drag', scrollSensitivity: 90, scrollSpeed: 14,
    onEnd: e => { dragged = Date.now(); if (e.oldIndex !== e.newIndex) saveOrder(); },
  });

  /* ── Seçme ── */
  let anchor = null;
  function select(t, on) { t.classList.toggle('sel', on); t.querySelector('.ph-check input').checked = on; }
  grid.addEventListener('click', e => {
    const area = e.target.closest('.ph-img'), t = area?.closest('.ph');
    if (!t) return;
    if (t.classList.contains('bad')) { t.remove(); refresh(); return; }
    if (t.classList.contains('up') || Date.now() - dragged < 250) return;
    if (e.target.closest('.ph-check') && e.target.tagName !== 'INPUT') return;   // label → input tıklaması ayrıca gelir
    const on = !t.classList.contains('sel'), list = tiles();
    if (e.shiftKey && anchor && list.includes(anchor)) {
      const [a, b] = [list.indexOf(anchor), list.indexOf(t)].sort((x, y) => x - y);
      list.slice(a, b + 1).forEach(x => select(x, on));
    } else setTimeout(() => select(t, on));   // kutucuğun kendi tıklaması bittikten sonra
    anchor = t;
    setTimeout(refresh);
  });
  $('selAll').addEventListener('click', () => { const all = tiles(), on = picked().length !== all.length; all.forEach(t => select(t, on)); refresh(); });
  addEventListener('keydown', e => { if (e.key === 'Escape') { picked().forEach(t => select(t, false)); refresh(); } });

  /* ── Yerinde düzenleme ── */
  grid.addEventListener('focusin', e => { if (e.target.matches('.ph-cap, .ph-cat')) e.target.dataset.was = e.target.value; });
  grid.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('.ph-cap')) e.target.blur(); });
  grid.addEventListener('change', e => {
    const el = e.target, t = el.closest('.ph');
    if (!t || t.classList.contains('up')) return;
    if (el.matches('.ph-cap')) send({ action: 'caption', ids: t.dataset.id, caption: el.value }).then(() => { el.dataset.was = el.value; toast('Başlık kaydedildi.'); }, err => { el.value = el.dataset.was; fail(err); });
    if (el.matches('.ph-cat')) move([t], el.value, el.dataset.was);
  });

  /* ── Toplu işlem ── */
  function move(list, cat, was) {
    const from = list.map(t => was ?? t.querySelector('.ph-cat').value);
    return send({ action: 'move', ids: idsOf(list), category: cat }).then(() => {
      list.forEach((t, i) => {
        const c = t.querySelector('.ph-cat'); c.value = c.dataset.was = cat; select(t, false);
        if (from[i] !== cat) { count(from[i], -1); count(cat, 1); if (filter && cat !== filter) t.remove(); }
      });
      refresh(); toast(`${plural(list.length)} taşındı.`);
    }, err => { if (was !== undefined) list[0].querySelector('.ph-cat').value = was; fail(err); });
  }
  bulkCat.addEventListener('change', () => { const c = bulkCat.value; bulkCat.value = ''; if (c) move(picked(), c); });
  bulk.addEventListener('click', e => {
    const act = e.target.closest('[data-bulk]')?.dataset.bulk, list = picked();
    if (!act) return;
    if (act === 'clear') { list.forEach(t => select(t, false)); refresh(); }
    if (act === 'first' || act === 'last') { grid[act === 'first' ? 'prepend' : 'append'](...list); list.forEach(t => select(t, false)); refresh(); saveOrder(); }
    if (act === 'delete' && confirm(`${plural(list.length)} kalıcı olarak silinsin mi?`)) {
      send({ action: 'delete', ids: idsOf(list) }).then(() => {
        list.forEach(t => { count(t.querySelector('.ph-cat').value, -1); count('*', -1); t.remove(); });
        refresh(); toast(`${plural(list.length)} silindi.`);
      }, fail);
    }
  });
  refresh();
})();
