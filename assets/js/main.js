(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const csrf = ($('meta[name="csrf-token"]') || {}).content || '';

  /* nav */
  const nav = $('#nav');
  window.addEventListener('scroll', () => nav.classList.toggle('scrolled', scrollY > 20));
  $('#navToggle').addEventListener('click', () => $('#navLinks').classList.toggle('open'));
  $$('#navLinks a').forEach(a => a.addEventListener('click', () => $('#navLinks').classList.remove('open')));

  /* scroll reveal */
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
  }), { threshold: .1 }) : null;
  $$('.reveal').forEach(el => io ? io.observe(el) : el.classList.add('in'));

  /* slideshow (data loaded with AJAX) */
  const wrap = $('#slides');
  if (wrap) {
    fetch(APP.api + '/slides.php').then(r => r.json()).then(d => {
      if (!d.slides.length) { wrap.innerHTML = '<div class="loading">No photos yet.</div>'; return; }
      wrap.innerHTML = '';
      const dots = $('#dots');
      d.slides.forEach((s, i) => {
        const el = document.createElement('div');
        el.className = 'slide' + (i === 0 ? ' active' : '');
        const img = document.createElement('img');
        img.src = s.url; img.alt = s.title || 'Slide ' + (i + 1);
        if (i) img.loading = 'lazy';
        el.appendChild(img);
        if (s.title || s.caption) {
          const c = document.createElement('div'); c.className = 'cap';
          if (s.title) { const h = document.createElement('h3'); h.textContent = s.title; c.appendChild(h); }
          if (s.caption) { const p = document.createElement('p'); p.textContent = s.caption; c.appendChild(p); }
          el.appendChild(c);
        }
        wrap.appendChild(el);
        const b = document.createElement('button'); b.className = 'dot' + (i === 0 ? ' active' : '');
        b.setAttribute('aria-label', 'Go to slide ' + (i + 1));
        b.addEventListener('click', () => { go(i); restart(); });
        dots.appendChild(b);
      });
      const slides = $$('.slide', wrap), ds = $$('.dot', dots);
      let cur = 0, timer;
      const go = n => {
        slides[cur].classList.remove('active'); ds[cur].classList.remove('active');
        cur = (n + slides.length) % slides.length;
        slides[cur].classList.add('active'); ds[cur].classList.add('active');
      };
      const restart = () => { clearInterval(timer); if (slides.length > 1) timer = setInterval(() => go(cur + 1), d.interval || 5000); };
      $('#prev').addEventListener('click', () => { go(cur - 1); restart(); });
      $('#next').addEventListener('click', () => { go(cur + 1); restart(); });
      const sl = $('#slider');
      sl.addEventListener('mouseenter', () => clearInterval(timer));
      sl.addEventListener('mouseleave', restart);
      let x0 = null;
      sl.addEventListener('touchstart', e => x0 = e.touches[0].clientX, { passive: true });
      sl.addEventListener('touchend', e => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { go(cur + (dx < 0 ? 1 : -1)); restart(); } x0 = null; });
      restart();
    }).catch(() => { wrap.innerHTML = '<div class="loading">Could not load photos.</div>'; });
  }

  /* gallery filter */
  $$('#filters .chip').forEach(btn => btn.addEventListener('click', () => {
    $$('#filters .chip').forEach(b => b.classList.remove('active')); btn.classList.add('active');
    $$('#grid .g-item').forEach(it => it.classList.toggle('hide', btn.dataset.cat !== 'all' && it.dataset.cat !== btn.dataset.cat));
  }));

  /* lightbox */
  const lb = $('#lightbox');
  const closeLb = () => lb.classList.remove('open');
  $$('.grid img[data-full]').forEach(img => img.addEventListener('click', () => {
    $('#lbImg').src = img.dataset.full; $('#lbCap').textContent = img.dataset.title || ''; lb.classList.add('open');
  }));
  lb.addEventListener('click', e => { if (e.target !== $('#lbImg')) closeLb(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLb(); });

  /* contact form (AJAX) */
  const form = $('#contactForm');
  if (form) form.addEventListener('submit', e => {
    e.preventDefault();
    const msg = $('#formMsg'), btn = form.querySelector('button');
    msg.className = 'form-msg'; msg.textContent = '';
    btn.disabled = true; btn.textContent = 'Sending...';
    fetch(APP.api + '/contact.php', { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body: new FormData(form) })
      .then(r => r.json())
      .then(d => { msg.textContent = d.message; msg.classList.add(d.success ? 'ok' : 'err'); if (d.success) form.reset(); })
      .catch(() => { msg.textContent = 'Network error. Please try again.'; msg.classList.add('err'); })
      .finally(() => { btn.disabled = false; btn.textContent = 'Send Message'; });
  });
})();
