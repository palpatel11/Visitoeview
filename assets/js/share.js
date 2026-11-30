(function () {
  'use strict';
  const $ = s => document.querySelector(s);
  const csrf = ($('meta[name="csrf-token"]') || {}).content || '';
  const form = $('#shareForm'), msg = $('#msg');
  const maxBytes = APP.maxMb * 1024 * 1024;
  const post = (url, data) => fetch(url, { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body: data }).then(r => r.json());
  const fd = obj => { const f = new FormData(); Object.keys(obj).forEach(k => f.append(k, obj[k])); return f; };
  const say = (el, text, ok) => { el.textContent = text; el.className = 'form-msg ' + (ok ? 'ok' : 'err'); };

  /* previews + early client-side checks (the server re-checks everything) */
  $('#photos').addEventListener('change', e => {
    const box = $('#previews'); box.innerHTML = ''; msg.textContent = '';
    const files = Array.from(e.target.files);
    if (files.length > APP.maxFiles) say(msg, 'Please choose at most ' + APP.maxFiles + ' photos at a time.', false);
    files.slice(0, 12).forEach(f => {
      const d = document.createElement('div'), i = document.createElement('img');
      i.src = URL.createObjectURL(f); d.appendChild(i);
      if (f.size > maxBytes) { d.classList.add('bad'); const s = document.createElement('small'); s.textContent = 'too large'; d.appendChild(s); }
      box.appendChild(d);
    });
  });

  /* submit with progress */
  form.addEventListener('submit', e => {
    e.preventDefault();
    const files = $('#photos').files;
    if (!$('#name').value.trim()) return say(msg, 'Please enter your name.', false);
    if (!files.length) return say(msg, 'Please choose at least one photo.', false);
    if (files.length > APP.maxFiles) return say(msg, 'Please choose at most ' + APP.maxFiles + ' photos at a time.', false);
    const c = $('#consent'); if (c && !c.checked) return say(msg, 'Please tick the consent box to continue.', false);

    const btn = $('#sendBtn'), bar = $('#bar'), prog = $('#progress');
    btn.disabled = true; btn.textContent = 'Uploading...'; prog.hidden = false; bar.style.width = '0'; msg.textContent = '';
    const xhr = new XMLHttpRequest();
    xhr.open('POST', APP.api + '/upload.php');
    xhr.setRequestHeader('X-CSRF-Token', csrf);
    xhr.upload.onprogress = ev => { if (ev.lengthComputable) bar.style.width = Math.round(ev.loaded / ev.total * 100) + '%'; };
    xhr.onload = () => {
      btn.disabled = false; btn.textContent = 'Send to the screen'; prog.hidden = true;
      let d; try { d = JSON.parse(xhr.responseText); } catch (_) { d = { success: false, message: 'Unexpected server response (' + xhr.status + ').' }; }
      if (!d.success) {
        const extra = (d.errors || []).map(x => x.file + ': ' + x.error).join(' | ');
        return say(msg, d.message + (extra && extra !== d.message ? ' (' + extra + ')' : ''), false);
      }
      form.hidden = true; $('#done').hidden = false;
      let t = d.message + ' They will play for ' + d.display_seconds + ' seconds each.';
      if (d.previous_queued) t += ' Your ' + d.previous_queued + ' earlier photo' + (d.previous_queued > 1 ? 's' : '') + ' will play right after.';
      if (d.errors && d.errors.length) t += ' Skipped: ' + d.errors.map(x => x.file + ' (' + x.error + ')').join('; ');
      $('#doneText').textContent = t;
      if (d.recovery_code) { $('#codeBox').hidden = false; $('#code').textContent = d.recovery_code; }
      setTimeout(() => location.hash = '', 0);
    };
    xhr.onerror = () => { btn.disabled = false; btn.textContent = 'Send to the screen'; prog.hidden = true; say(msg, 'Network error. Please try again.', false); };
    xhr.send(new FormData(form));
  });
  const again = $('#again'); if (again) again.addEventListener('click', () => location.reload());

  /* delete one photo */
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-del]'); if (!b) return;
    if (!confirm('Delete this photo?')) return;
    post(APP.api + '/guest.php', fd({ action: 'delete_photo', id: b.dataset.del })).then(d => {
      if (d.success) { b.closest('.mycard').remove(); $('#mineCount').textContent = document.querySelectorAll('.mycard').length; }
    });
  });
  /* forget me / not me / consent text */
  const fm = $('#forgetMe');
  if (fm) fm.addEventListener('click', () => { if (confirm('Delete your name and ALL your photos permanently?')) post(APP.api + '/guest.php', fd({ action: 'forget_me' })).then(() => location.reload()); });
  const nm = $('#notMe');
  if (nm) nm.addEventListener('click', e => { e.preventDefault(); post(APP.api + '/guest.php', fd({ action: 'forget_device' })).then(() => location.reload()); });
  const sc = $('#showConsent');
  if (sc) sc.addEventListener('click', e => { e.preventDefault(); $('#consentText').hidden = !$('#consentText').hidden; });

  /* recover on a new device */
  $('#recoverForm').addEventListener('submit', e => {
    e.preventDefault(); const m = $('#recMsg');
    post(APP.api + '/guest.php', fd({ action: 'recover', code: e.target.code.value })).then(d => {
      if (d.success) { say(m, 'Welcome back, ' + d.name + '!', true); setTimeout(() => location.reload(), 700); } else say(m, d.message, false);
    });
  });
})();
