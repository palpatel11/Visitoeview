/**
 * Browser-logic test for the TV display (assets/js/display.js) running in jsdom against a live server.
 *   node tests/display.test.js http://127.0.0.1:8081      (server DB must have display_seconds = 3)
 * Checks: idle state, new upload plays within a few seconds, shown for the configured duration,
 *         returning visitor => new photo first, then earlier photo, then rotation resumes.
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const base = (process.argv[2] || 'http://127.0.0.1:8081').replace(/\/$/, '');
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const t = (n, ok, d = '') => { ok ? pass++ : fail++; console.log((ok ? '  PASS  ' : '  FAIL  ') + n + (ok ? '' : '  ' + d)); };

async function visitor() {
  const jar = {};
  const store = res => (res.headers.getSetCookie ? res.headers.getSetCookie() : []).forEach(c => { const [kv] = c.split(';'); const i = kv.indexOf('='); jar[kv.slice(0, i)] = kv.slice(i + 1); });
  const cookie = () => Object.entries(jar).map(([k, v]) => k + '=' + v).join('; ');
  const r = await fetch(base + '/share.php'); store(r);
  const csrf = (await r.text()).match(/csrf-token" content="([a-f0-9]+)"/)[1];
  return { upload: async (file, extra) => {
    const fd = new FormData(); Object.entries(extra || {}).forEach(([k, v]) => fd.append(k, v));
    fd.append('photos[0]', new Blob([fs.readFileSync(path.join(__dirname, '..', 'uploads', 'gallery', file))], { type: 'image/jpeg' }), file);
    const res = await fetch(base + '/api/upload.php', { method: 'POST', headers: { 'X-CSRF-Token': csrf, Cookie: cookie() }, body: fd }); store(res);
    return res.json();
  } };
}

(async () => {
  const html = await (await fetch(base + '/display.php')).text();
  const dom = new JSDOM(html, { runScripts: 'outside-only', url: base + '/display.php', pretendToBeVisual: true });
  const w = dom.window, $ = s => w.document.querySelector(s);
  w.fetch = (u, o) => fetch(new URL(u, base).href, o);
  w.eval('window.APP={api:"' + base + '/api"}');
  w.eval(fs.readFileSync(path.join(__dirname, '..', 'assets', 'js', 'display.js'), 'utf8'));
  const state = () => ({ who: $('#who').textContent, badge: $('#badge').hidden ? '' : $('#badge').textContent, idle: !$('#idle').hidden,
    src: (w.document.querySelector('.layer.on img') || {}).src || '' });
  async function waitFor(pred, ms, step = 100) { const t0 = Date.now(); while (Date.now() - t0 < ms) { if (pred(state())) return Date.now() - t0; await sleep(step); } return -1; }

  console.log('Display screen (display_seconds = 3)');
  await sleep(2500);
  t('empty system shows the idle "share your photo" screen', state().idle);

  const v = await visitor();
  const tUp = Date.now();
  const r1 = await v.upload('sample_gallery_1.jpg', { name: 'Asha Rao', consent: '1' });
  const lat = await waitFor(s => s.who === 'Asha Rao', 8000);
  t('upload completes -> photo is on screen within 4 s (took ' + lat + ' ms after upload returned)', r1.success && lat >= 0 && lat < 4000, JSON.stringify(r1));
  t('first-time visitor gets the "New photo!" badge and a real image', state().badge === 'New photo!' && /uploads\/guests\//.test(state().src), JSON.stringify(state()));

  const r2 = await v.upload('sample_gallery_3.jpg', {});   // same browser: returning visitor, no name/consent
  t('returning upload accepted with earlier photo queued', r2.success && r2.returning && r2.previous_queued === 1, JSON.stringify(r2));
  // timeline of badge changes
  const seen = []; const t0 = Date.now(); let last = '';
  while (Date.now() - t0 < 12000) { const s = state(); const key = s.badge + '|' + s.src.split('/').pop(); if (key !== last && s.who === 'Asha Rao') { seen.push({ at: Date.now() - t0, badge: s.badge }); last = key; } await sleep(100); }
  const badges = seen.map(x => x.badge);
  const iWelcome = badges.indexOf('Welcome back!'), iPrev = badges.findIndex(b => /earlier photos/.test(b));
  t('screen plays: new photo ("Welcome back!") then the earlier photo, in that order', iWelcome >= 0 && iPrev > iWelcome, JSON.stringify(badges));
  if (iWelcome >= 0 && iPrev > iWelcome) {
    const gap = seen[iPrev].at - seen[iWelcome].at;
    t('each photo is shown for the configured duration (3 s; measured ' + gap + ' ms)', gap > 2600 && gap < 4200, String(gap));
  }
  t('after the queue is empty the general rotation resumes (not stuck on idle)', !state().idle && state().who !== '', JSON.stringify(state()));
  console.log('\nResult: ' + pass + ' passed, ' + fail + ' failed'); w.close(); process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
