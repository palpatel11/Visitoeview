(function () {
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const base = location.pathname.replace(/[^\/]*$/, '');

  document.addEventListener('click', e => {
    const a = e.target.closest('[data-action]');
    if (!a || a.type === 'checkbox') return;
    e.preventDefault();
    const action = a.dataset.action;
    if (action.startsWith('delete') && !confirm('Delete permanently?')) return;
    send(action, a.dataset.id).then(ok => {
      if (!ok) return;
      if (['approve_photo', 'reject_photo', 'hide_guest_photo', 'show_guest_photo'].includes(action)) { location.reload(); return; }
      if (action === 'read_message') { const r = document.getElementById(a.dataset.row || ('row-' + a.dataset.id)); r.classList.remove('unread'); a.remove(); }
      else { const r = document.getElementById(a.dataset.row || ('row-' + a.dataset.id)); if (r) r.remove(); }
    });
  });
  document.addEventListener('change', e => {
    const c = e.target;
    if (c.type === 'checkbox' && c.dataset.action) send(c.dataset.action, c.dataset.id).then(ok => { if (!ok) c.checked = !c.checked; });
    if (c.type === 'file' && c.dataset.preview && c.files[0]) {
      const img = document.querySelector(c.dataset.preview); img.src = URL.createObjectURL(c.files[0]); img.hidden = false;
    }
  });
  function send(action, id) {
    const fd = new FormData(); fd.append('action', action); fd.append('id', id);
    return fetch(base + 'ajax.php', { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body: fd })
      .then(r => r.json()).then(d => { if (!d.success) alert(d.message || 'Action failed'); return d.success; })
      .catch(() => { alert('Network error'); return false; });
  }
  const mb = document.getElementById('menuBtn'), sd = document.getElementById('side');
  if (mb && sd) mb.addEventListener('click', () => sd.classList.toggle('open'));
})();
