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


  // Carousels: dots, arrows, optional autoplay (paused on hover/focus/touch and for reduced motion).
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('.ovl-carousel').forEach(function (c) {
    var track = c.querySelector('.ovl-carousel__track');
    var slides = track ? track.querySelectorAll('.ovl-slide') : [];
    if (!track || slides.length < 2) return;
    var nav = document.createElement('div'); nav.className = 'ovl-carousel__nav';
    var prev = document.createElement('button'); prev.type = 'button'; prev.className = 'ovl-carousel__btn'; prev.setAttribute('aria-label', 'Previous slide'); prev.textContent = '‹';
    var next = document.createElement('button'); next.type = 'button'; next.className = 'ovl-carousel__btn'; next.setAttribute('aria-label', 'Next slide'); next.textContent = '›';
    var dots = slides.length <= 8 ? Array.prototype.map.call(slides, function (sl, i) {
      var d = document.createElement('button'); d.type = 'button'; d.className = 'ovl-carousel__dot'; d.setAttribute('aria-label', 'Go to slide ' + (i + 1));
      d.addEventListener('click', function () { go(i); }); return d;
    }) : [];
    nav.appendChild(prev); dots.forEach(function (d) { nav.appendChild(d); }); nav.appendChild(next);
    c.appendChild(nav);
    function index() {
      var x = track.scrollLeft, best = 0, bd = 1e9;
      slides.forEach(function (sl, i) { var d = Math.abs(sl.offsetLeft - track.offsetLeft - x); if (d < bd) { bd = d; best = i; } });
      return best;
    }
    function paint() { var i = index(); dots.forEach(function (d, n) { d.classList.toggle('is-on', n === i); }); prev.disabled = i === 0; next.disabled = i === slides.length - 1; }
    function go(i) { i = Math.max(0, Math.min(slides.length - 1, i)); track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft, behavior: reduce ? 'auto' : 'smooth' }); }
    prev.addEventListener('click', function () { go(index() - 1); });
    next.addEventListener('click', function () { go(index() + 1); });
    track.addEventListener('scroll', function () { window.requestAnimationFrame(paint); }, { passive: true });
    track.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { e.preventDefault(); go(index() + 1); } if (e.key === 'ArrowLeft') { e.preventDefault(); go(index() - 1); } });
    paint();
    if (c.getAttribute('data-autoplay') === '1' && !reduce) {
      var paused = false;
      ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) { c.addEventListener(ev, function () { paused = true; }, { passive: true }); });
      ['mouseleave', 'focusout'].forEach(function (ev) { c.addEventListener(ev, function () { paused = false; }); });
      setInterval(function () { if (paused || document.hidden) return; var i = index(); go(i >= slides.length - 1 ? 0 : i + 1); }, 4500);
    }
  });

  // Product galleries.
  document.querySelectorAll('[data-gallery]').forEach(function (g) {
    var imgs = g.querySelectorAll('.ovl-product__img'), dots = g.querySelectorAll('.ovl-product__dots button');
    function show(i) { imgs.forEach(function (im, n) { im.classList.toggle('is-on', n === i); }); dots.forEach(function (d, n) { d.classList.toggle('is-on', n === i); d.setAttribute('aria-pressed', String(n === i)); }); }
    dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); }); });
    var n = 0;
    g.addEventListener('mousemove', function (e) { if (imgs.length < 2) return; var r = g.getBoundingClientRect(); var i = Math.min(imgs.length - 1, Math.floor((e.clientX - r.left) / r.width * imgs.length)); if (i !== n) { n = i; show(i); } });
  });

  // Don't burn battery on a hidden background video.
  var bgv = document.querySelector('.ovl-bg__video');
  if (bgv) document.addEventListener('visibilitychange', function () { if (document.hidden) bgv.pause(); else bgv.play().catch(function () {}); });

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
