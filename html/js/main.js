// İletişim formunu bir insan mı dolduruyor? (bkz. config.php spam_why_visit)
document.querySelectorAll('input[name=elle]').forEach(el =>
  ['pointerdown', 'keydown', 'input'].forEach(ev => el.form.addEventListener(ev, e => { if (e.isTrusted) el.value = '1'; })));

// ── Yükleme animasyonu ──
requestAnimationFrame(() => document.body.classList.add('loaded'));

// ── Nav: katı arka plan + gizle/göster ──
const nav = document.getElementById('nav');
let lastY = 0;
window.addEventListener('scroll', () => {
  const y = window.scrollY;
  nav.classList.toggle('solid', document.body.classList.contains('nav-solid') || y > 40);
  if (y > 160 && y > lastY) nav.classList.add('hide'); else nav.classList.remove('hide');
  lastY = y;
}, { passive: true });

// ── Mobil menü ──
const toggle = document.getElementById('navToggle');
const links = document.getElementById('navLinks');
toggle?.addEventListener('click', () => links.classList.toggle('open'));

// ── Hizmetler açılır menü ──
const dd = document.getElementById('navDd');
const ddT = document.getElementById('navDdT');
ddT?.addEventListener('click', (e) => {
  e.stopPropagation();
  const open = dd.classList.toggle('open');
  ddT.setAttribute('aria-expanded', open ? 'true' : 'false');
});
document.addEventListener('click', (e) => {
  if (dd && !dd.contains(e.target)) { dd.classList.remove('open'); ddT?.setAttribute('aria-expanded', 'false'); }
});

links?.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
  links.classList.remove('open');
  dd?.classList.remove('open');
}));

// ── Scroll reveal ──
const io = new IntersectionObserver((entries) => {
  entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
}, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
document.querySelectorAll('.rv').forEach(el => io.observe(el));

// ── İŞLER showcase karuseli (kategori) ──
const cats = [...document.querySelectorAll('.work-cat')];
const wsImg = document.getElementById('wsImg');
const wsPh = document.getElementById('wsPh');
const wfLabel = document.getElementById('wfLabel');
let wi = 0;
function showCat(i) {
  if (!cats.length) return;
  wi = (i + cats.length) % cats.length;
  cats.forEach(c => c.classList.remove('active'));
  const btn = cats[wi];
  btn.classList.add('active');
  const img = btn.dataset.img;
  const label = btn.textContent.replace(/^\s*\d+\s*/, '').trim();
  if (wfLabel) wfLabel.textContent = label;
  if (img) {
    wsImg.src = img; wsImg.classList.remove('show'); wsImg.style.display = '';
    void wsImg.offsetWidth; wsImg.classList.add('show');
    if (wsPh) wsPh.style.display = 'none';
  } else {
    wsImg.classList.remove('show'); wsImg.style.display = 'none';
    if (wsPh) wsPh.style.display = '';
  }
}
cats.forEach((c, i) => c.addEventListener('click', () => showCat(i)));
document.getElementById('workPrev')?.addEventListener('click', () => showCat(wi - 1));
document.getElementById('workNext')?.addEventListener('click', () => showCat(wi + 1));
// İlk aktif kategoriyi (görseli olan) seç
const firstWithImg = cats.findIndex(c => c.dataset.img);
if (firstWithImg > 0) showCat(firstWithImg);

// ── Hero video: ses aç/kapat ──
const heroVideo = document.getElementById('heroVideo');
const heroMute = document.getElementById('heroMute');
heroMute?.addEventListener('click', () => {
  if (!heroVideo) return;
  heroVideo.muted = !heroVideo.muted;
  heroMute.dataset.muted = heroVideo.muted ? '1' : '0';
  if (!heroVideo.muted) { heroVideo.play?.().catch(() => {}); }
});

// ── Galeri filtresi ──
const chips = document.querySelectorAll('.g-filter button');
const items = document.querySelectorAll('.g-item');
chips.forEach(chip => chip.addEventListener('click', () => {
  chips.forEach(c => c.classList.remove('active'));
  chip.classList.add('active');
  const cat = chip.dataset.cat;
  items.forEach(it => { it.style.display = (cat === 'all' || it.dataset.cat === cat) ? '' : 'none'; });
}));

// ── Lightbox ──
const lb = document.getElementById('lb');
const lbImg = document.getElementById('lbImg');
let visible = [], idx = 0;
function openLb(el) {
  visible = [...items].filter(i => i.style.display !== 'none');
  idx = Math.max(0, visible.indexOf(el));
  lbImg.src = visible[idx]?.dataset.full || '';
  lb.classList.add('open'); document.body.style.overflow = 'hidden';
}
function closeLb() { lb.classList.remove('open'); document.body.style.overflow = ''; }
function step(n) { idx = (idx + n + visible.length) % visible.length; lbImg.src = visible[idx]?.dataset.full || ''; }
items.forEach(it => it.addEventListener('click', () => openLb(it)));
document.getElementById('lbClose')?.addEventListener('click', closeLb);
document.getElementById('lbPrev')?.addEventListener('click', e => { e.stopPropagation(); step(-1); });
document.getElementById('lbNext')?.addEventListener('click', e => { e.stopPropagation(); step(1); });
lb?.addEventListener('click', e => { if (e.target === lb) closeLb(); });
document.addEventListener('keydown', e => {
  if (!lb.classList.contains('open')) return;
  if (e.key === 'Escape') closeLb();
  if (e.key === 'ArrowLeft') step(-1);
  if (e.key === 'ArrowRight') step(1);
});
