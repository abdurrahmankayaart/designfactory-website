/* Giriş: şifreyi göster / gizle */
(() => {
  const input = document.getElementById('password'), eye = document.getElementById('eye');
  if (!input || !eye) return;
  eye.hidden = false;
  const show = on => {
    input.type = on ? 'text' : 'password';
    eye.setAttribute('aria-pressed', on);
    eye.setAttribute('aria-label', on ? 'Şifreyi gizle' : 'Şifreyi göster');
    eye.title = eye.getAttribute('aria-label');
  };
  eye.addEventListener('click', () => { show(input.type === 'password'); input.focus(); });
  input.form.addEventListener('submit', () => show(false));   // tarayıcı şifre alanı olarak kaydetsin
})();
