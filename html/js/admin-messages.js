/* Mesajlar: cevap düğmelerinden birine basılınca mesajı okundu say */
document.querySelectorAll('.msg.new [data-reply]').forEach(a => a.addEventListener('click', () => {
  const msg = a.closest('.msg');
  if (!msg.classList.contains('new')) return;
  Admin.send({ action: 'read', id: msg.dataset.id }).then(r => {
    msg.classList.remove('new');
    const b = msg.querySelector('button[value=read]');
    b.value = 'unread'; b.textContent = 'Okunmadı yap';
    document.querySelectorAll('[data-unread]').forEach(n => { n.textContent = r.unread; if (n.classList.contains('badge')) n.hidden = !r.unread; });
  }, err => Admin.toast(err.message, true));
}));
