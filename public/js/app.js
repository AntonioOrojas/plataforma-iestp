// JS mínimo sin inline (CSP script-src 'self')
document.addEventListener('click', function (e) {
  const t = e.target.closest('[data-confirm]');
  if (t && !window.confirm(t.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
  const tg = e.target.closest('[data-toggle-sidebar]');
  if (tg) document.querySelector('.sidebar').classList.toggle('show');
}, true);
document.addEventListener('submit', function (e) {
  const f = e.target;
  if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) { e.preventDefault(); return; }
  f.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; setTimeout(() => b.disabled = false, 4000); });
});
document.addEventListener('change', function (e) {
  if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
  if (e.target.matches('[data-check-all]')) document.querySelectorAll(e.target.dataset.checkAll).forEach(c => c.checked = e.target.checked);
});
// Vista previa de marca en el formulario de instituciones (sin inline JS).
(function () {
  const pv = document.querySelector('[data-brand-preview]');
  if (!pv) return;
  const q = s => document.querySelector(s);
  document.addEventListener('input', function (e) {
    const k = e.target.dataset.brand;
    if (k === 'primary') pv.style.setProperty('--p', e.target.value);
    if (k === 'secondary') pv.style.setProperty('--s', e.target.value);
    if (k === 'welcome') q('[data-brand-preview-welcome]').textContent = e.target.value;
    if (e.target.id === 'name') q('[data-brand-preview-name]').textContent = e.target.value || 'Nombre de la institución';
  });
  document.addEventListener('change', function (e) {
    if (e.target.dataset.brand !== 'logo' || !e.target.files[0]) return;
    const img = q('[data-brand-preview-logo]'), ic = q('[data-brand-preview-icon]');
    const r = new FileReader();
    r.onload = () => { img.src = r.result; img.hidden = false; if (ic) ic.hidden = true; };
    r.readAsDataURL(e.target.files[0]);
  });
})();
