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
