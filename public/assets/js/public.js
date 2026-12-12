/* OviLink public profile script — progressive enhancement only.
   Pages work fully without JavaScript. */
(function () {
  'use strict';
  var root = document.documentElement;
  var base = root.getAttribute('data-base') || '';
  var preview = root.classList.contains('is-preview');

  // Privacy-friendly click counting: no cookies, just the block id.
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-ovl-b]');
    if (!a || preview) return;
    var payload = JSON.stringify({ b: Number(a.getAttribute('data-ovl-b')) });
    try {
      if (navigator.sendBeacon) {
        navigator.sendBeacon(base + '/api/track', new Blob([payload], { type: 'application/json' }));
      } else {
        fetch(base + '/api/track', { method: 'POST', body: payload, headers: { 'Content-Type': 'application/json' }, keepalive: true });
      }
    } catch (err) { /* never block navigation */ }
  }, true);

  // Click-to-load embeds: nothing contacts YouTube/Vimeo/Spotify until play.
  document.querySelectorAll('[data-ovl-embed]').forEach(function (box) {
    var btn = box.querySelector('.ovl-embed__play');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var src = box.getAttribute('data-ovl-embed');
      if (!/^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com|open\.spotify\.com)\//.test(src)) return;
      var f = document.createElement('iframe');
      f.src = src;
      f.title = box.getAttribute('data-title') || 'Embedded media';
      f.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
      f.setAttribute('allowfullscreen', '');
      f.loading = 'lazy';
      f.referrerPolicy = 'strict-origin-when-cross-origin';
      box.innerHTML = '';
      box.appendChild(f);
      f.focus();
    });
  });

  // Email signup without a page reload.
  document.querySelectorAll('form[data-ovl-signup]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) return;
      e.preventDefault();
      var msg = form.querySelector('.ovl-signup__msg');
      var btn = form.querySelector('button[type="submit"]');
      btn.disabled = true;
      msg.classList.remove('is-error');
      msg.textContent = 'Sending…';
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
          if (res.ok && res.d.ok) {
            form.innerHTML = '';
            var p = document.createElement('p');
            p.className = 'ovl-signup__done';
            p.setAttribute('role', 'status');
            p.textContent = res.d.message || msg.getAttribute('data-success');
            form.appendChild(p);
          } else {
            msg.classList.add('is-error');
            msg.textContent = (res.d && (res.d.message || (res.d.error && res.d.error.message))) || 'Something went wrong. Please try again.';
            btn.disabled = false;
          }
        })
        .catch(function () {
          msg.classList.add('is-error');
          msg.textContent = 'Network error. Please try again.';
          btn.disabled = false;
        });
    });
  });

  // In the builder preview, links shouldn't navigate away.
  if (preview) {
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a');
      if (a && !a.hasAttribute('download')) { e.preventDefault(); }
    });
    // Let the builder ask for the scroll position so refreshes don't jump.
    window.addEventListener('message', function (e) {
      if (e.origin !== location.origin || !e.data || e.data.type !== 'ovl:scroll') return;
      window.scrollTo(0, e.data.y || 0);
      if (e.data.block) {
        var el = document.getElementById('block-' + e.data.block);
        if (el) { el.scrollIntoView({ block: 'center' }); el.classList.add('ovl-flash'); }
      }
    });
    window.addEventListener('scroll', function () {
      try { parent.postMessage({ type: 'ovl:scrolled', y: window.scrollY }, location.origin); } catch (err) {}
    }, { passive: true });
  }
})();
