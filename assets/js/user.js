(function () {
  document.addEventListener('change', e => {
    const c = e.target;
    if (c.type !== 'file') return;
    if (c.dataset.preview && c.files[0]) { const i = document.querySelector(c.dataset.preview); i.src = URL.createObjectURL(c.files[0]); i.hidden = false; }
    if (c.dataset.previewMulti) {
      const box = document.querySelector(c.dataset.previewMulti); box.innerHTML = '';
      Array.from(c.files).slice(0, 12).forEach(f => { const i = document.createElement('img'); i.src = URL.createObjectURL(f); box.appendChild(i); });
    }
  });
})();
