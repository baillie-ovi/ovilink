/* OviLink marketing page — progressive enhancement. */
(function () {
  'use strict';
  document.documentElement.classList.add('js');
  var nav = document.querySelector('[data-nav]');
  var burger = document.querySelector('[data-burger]');
  if (nav && burger) {
    burger.addEventListener('click', function () { var o = nav.classList.toggle('is-open'); burger.setAttribute('aria-expanded', String(o)); });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) { nav.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { nav.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); } });
  }

  function press(group, btn) { group.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); }); }

  // Hero demo: persona + theme.
  var demo = document.querySelector('[data-demo]');
  if (demo) {
    var frame = demo.querySelector('[data-demo-frame]');
    var st = { p: 'maya', theme: 'ovi' };
    function setHero() { frame.src = demo.getAttribute('data-ex') + '/' + st.theme + '?p=' + st.p; }
    demo.querySelectorAll('[data-persona]').forEach(function (b) { b.addEventListener('click', function () { st.p = b.getAttribute('data-persona'); press(b.parentNode, b); setHero(); }); });
    demo.querySelectorAll('[data-theme]').forEach(function (b) { b.addEventListener('click', function () { st.theme = b.getAttribute('data-theme'); press(b.parentNode, b); setHero(); }); });
  }

  // Layout / background / animation playground.
  var tryEl = document.querySelector('[data-try]');
  if (tryEl) {
    var f = tryEl.querySelector('[data-try-frame]');
    var s = { theme: 'dusk', layout: 'bento', bg_anim: '', link_anim: 'none' };
    function setTry() {
      var q = '?p=band&layout=' + s.layout + '&link_anim=' + s.link_anim + (s.bg_anim ? '&bg_anim=' + s.bg_anim : '');
      f.src = tryEl.getAttribute('data-ex') + '/' + s.theme + q;
    }
    tryEl.querySelectorAll('button[data-k]').forEach(function (b) {
      b.addEventListener('click', function () { s[b.getAttribute('data-k')] = b.getAttribute('data-v'); press(b.parentNode, b); setTry(); });
    });
  }

  // Copy buttons.
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy').replace(/&amp;/g, '&');
      (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () { var o = b.textContent; b.textContent = 'Copied'; setTimeout(function () { b.textContent = o; }, 1600); }).catch(function () {});
    });
  });

  // Scroll reveal.
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } }); }, { rootMargin: '0px 0px -8% 0px' });
    document.querySelectorAll('.mk-card,.mk-theme,.mk-list,.mk-sec__head,.mk-code').forEach(function (el) { el.classList.add('mk-reveal'); io.observe(el); });
  }
})();
