/* Live display: polls api/display.php, plays completed uploads first (priority queue), otherwise the general rotation. */
(function () {
  'use strict';
  const $ = s => document.querySelector(s);
  const POLL_MS = 2000, AMBIENT_REFRESH_MS = 60000, MAX_QUEUE = 30;
  let duration = 8, lastId = null, queue = [], ambient = [], ambIdx = 0, seen = new Set();
  let timer = null, curKind = 'none', front = $('#layerA'), back = $('#layerB'), lastAmbientFetch = 0, failures = 0;

  function setLayer(layer, url) {
    layer.querySelector('img').src = url;
    layer.querySelector('.bg').style.backgroundImage = 'url("' + url.replace(/"/g, '%22') + '")';
  }
  function show(item, kind) {
    const idle = $('#idle'); idle.hidden = true;
    setLayer(back, item.url);
    back.classList.add('on'); front.classList.remove('on');
    [front, back] = [back, front];
    curKind = kind;
    const cap = $('#caption'), badge = $('#badge');
    $('#who').textContent = item.name; cap.hidden = false;
    badge.hidden = true; badge.className = 'badge';
    if (kind === 'spot') {
      badge.hidden = false;
      if (item.previous) { badge.textContent = 'From ' + item.name + "'s earlier photos"; badge.classList.add('prev'); }
      else if (item.returning) { badge.textContent = 'Welcome back!'; badge.classList.add('new'); }
      else { badge.textContent = 'New photo!'; badge.classList.add('new'); }
    }
    clearTimeout(timer); timer = setTimeout(next, duration * 1000);
    const peek = queue[0] || ambient[ambIdx % Math.max(1, ambient.length)];
    if (peek) new Image().src = peek.url;            // preload the next photo
  }
  function next() {
    if (queue.length) return show(queue.shift(), 'spot');
    if (ambient.length) { const a = ambient[ambIdx++ % ambient.length]; return show(a, 'amb'); }
    curKind = 'none'; $('#caption').hidden = true; $('#idle').hidden = false;
    front.classList.remove('on'); back.classList.remove('on');
    clearTimeout(timer); timer = setTimeout(next, 3000);
  }
  function shuffle(a) { for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }

  function enqueue(spots) {
    let added = 0;
    spots.forEach(s => {
      if (seen.has(s.id)) return; seen.add(s.id);
      s.photos.forEach(p => {
        queue.push({ url: p.url, name: s.name, returning: s.returning, previous: p.previous, sid: s.id }); added++;
        // new photos join the general rotation right away (no need to wait for the next full refresh)
        if (!ambient.some(a => a.id === p.id)) ambient.push({ id: p.id, url: p.url, name: s.name });
      });
    });
    // Catch-up mode: if many people upload at once, drop "earlier photo" repeats (oldest first) so new photos are never starved.
    while (queue.length > MAX_QUEUE) { const i = queue.findIndex(q => q.previous); if (i < 0) break; queue.splice(i, 1); }
    // A brand-new photo should not wait for a general-rotation photo to finish.
    if (added && curKind !== 'spot') next();
  }

  function poll() {
    const first = lastId === null;
    const wantAmb = first || ambient.length === 0 || Date.now() - lastAmbientFetch > AMBIENT_REFRESH_MS;
    const qs = (first ? '' : 'after=' + lastId) + (wantAmb && !first ? '&ambient=1' : '');
    fetch(APP.api + '/display.php?' + qs, { cache: 'no-store' }).then(r => r.json()).then(d => {
      failures = 0; $('#conn').hidden = true;
      duration = d.duration || duration;
      if (d.title) $('#idleTitle').textContent = d.title;
      if (wantAmb) { ambient = shuffle(d.ambient || []); lastAmbientFetch = Date.now(); if (first && curKind === 'none') next(); }
      if (first) { lastId = d.max_id; return; }
      if (d.max_id > lastId) lastId = d.max_id;
      if (d.spotlights && d.spotlights.length) enqueue(d.spotlights);
      if (curKind === 'none' && (ambient.length || queue.length)) next();
    }).catch(() => { if (++failures >= 2) $('#conn').hidden = false; });
  }
  document.addEventListener('click', () => { if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(() => {}); });
  $('#idle').hidden = false;
  poll(); setInterval(poll, POLL_MS);
})();
