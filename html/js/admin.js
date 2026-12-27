/* Yönetim paneli — ortak yardımcılar */
(() => {
  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const NET = 'Bağlantı kurulamadı. İnternetinizi kontrol edip tekrar deneyin.';
  const ODD = 'Beklenmeyen bir yanıt geldi. Sayfayı yenileyip tekrar deneyin.';

  // Kısa bildirim
  let box, timer;
  function toast(msg, bad = false) {
    if (!box) { box = document.createElement('div'); box.className = 'toast'; box.setAttribute('role', 'status'); document.body.append(box); }
    box.textContent = msg;
    box.classList.toggle('bad', bad);
    box.classList.add('on');
    clearTimeout(timer);
    timer = setTimeout(() => box.classList.remove('on'), bad ? 6000 : 2200);
  }

  // Bulunulan sayfaya istek gönder. Hata olursa Türkçe mesajla reddeder.
  function send(data, onProgress) {
    const body = new FormData();
    for (const [k, v] of Object.entries(data)) body.append(k, v);
    return new Promise((ok, fail) => {
      const x = new XMLHttpRequest();
      x.open('POST', location.pathname);
      x.setRequestHeader('X-CSRF-Token', token);
      x.setRequestHeader('X-Requested-With', 'fetch');
      if (onProgress) x.upload.onprogress = e => e.lengthComputable && onProgress(e.loaded / e.total);
      x.onerror = () => fail(new Error(NET));
      x.onload = () => {
        let r; try { r = JSON.parse(x.responseText); } catch { return fail(new Error(ODD)); }
        r.ok ? ok(r) : fail(new Error(r.error || ODD));
      };
      x.send(body);
    });
  }

  // Fotoğrafı tarayıcıda küçült: hızlı yüklenir, dik çekimler düzelir, konum bilgisi silinir.
  // HEIC yalnızca tarayıcı açabiliyorsa (Safari) JPG'ye çevrilir.
  const isHeic = f => /hei[cf]/i.test(f.type) || /\.hei[cf]$/i.test(f.name);
  async function prepare(file, max = 2000) {
    let bmp;
    try { bmp = await createImageBitmap(file); } catch { return { file, thumb: '', unreadable: true }; }
    const draw = side => {
      const k = Math.min(1, side / Math.max(bmp.width, bmp.height)), c = document.createElement('canvas');
      c.width = Math.max(1, Math.round(bmp.width * k)); c.height = Math.max(1, Math.round(bmp.height * k));
      const g = c.getContext('2d'); g.imageSmoothingQuality = 'high'; g.drawImage(bmp, 0, 0, c.width, c.height);
      return c;
    };
    const thumb = draw(360).toDataURL('image/jpeg', .7);
    let out = file;
    if (file.type === 'image/jpeg' || isHeic(file)) {
      const blob = await new Promise(r => draw(max).toBlob(r, 'image/jpeg', .88));
      if (blob) out = new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    }
    bmp.close();
    return { file: out, thumb };
  }

  window.Admin = { toast, send, prepare, isHeic };

  // Menü (telefon)
  const sb = document.getElementById('adminSidebar'), ov = document.getElementById('sbOverlay');
  const menu = on => { sb.classList.toggle('open', on); ov.classList.toggle('open', on); };
  document.getElementById('sbToggle')?.addEventListener('click', () => menu(true));
  ov?.addEventListener('click', () => menu(false));

  // Normal formlar: seçilen fotoğrafları göndermeden önce küçült
  document.querySelectorAll('input[type=file][accept^="image"]:not([data-raw])').forEach(inp => {
    inp.addEventListener('change', async () => {
      const btn = inp.form?.querySelector('button:not([type=button])');
      if (btn) btn.disabled = true;
      const dt = new DataTransfer();
      for (const f of inp.files) dt.items.add((await prepare(f)).file);
      inp.files = dt.files;
      if (btn) btn.disabled = false;
    });
  });

  // Onay soruları, "gönderiliyor" durumu ve kaydedilmemiş değişiklik uyarısı
  let dirty = false;
  document.addEventListener('submit', e => {
    const f = e.target, ask = e.submitter?.dataset.confirm || f.dataset.confirm;
    if (ask && !confirm(ask)) { e.preventDefault(); return; }
    dirty = false;
    if (f.enctype === 'multipart/form-data' && e.submitter) {
      const b = e.submitter;
      setTimeout(() => { b.disabled = true; b.textContent = 'Yükleniyor…'; });
    }
  });
  document.querySelectorAll('form[data-warn]').forEach(f => f.addEventListener('input', () => { dirty = true; }));
  addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
})();
