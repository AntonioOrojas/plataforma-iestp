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
// Anchos y sangrías dinámicos vía CSSOM (permitido por CSP, a diferencia de atributos style inline)
document.querySelectorAll('[data-width]').forEach(el => { el.style.width = Math.max(0, Math.min(100, parseFloat(el.dataset.width) || 0)) + '%'; });
document.querySelectorAll('[data-indent]').forEach(el => { el.style.marginLeft = (parseInt(el.dataset.indent, 10) || 0) * 18 + 'px'; });
