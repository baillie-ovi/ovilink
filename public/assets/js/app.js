/* OviLink dashboard: shared behaviours (no framework). */
(function () {
  'use strict';
  var doc = document.documentElement;

  // Light / dark mode toggle (remembers per browser).
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-ui-theme]');
    if (!t) return;
    var dark = doc.dataset.theme ? doc.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
    doc.dataset.theme = dark ? 'light' : 'dark';
    try { localStorage.setItem('ovl-ui-theme', doc.dataset.theme); } catch (err) {}
  });

  // Mobile navigation drawer.
  var shell = document.querySelector('[data-shell]');
  document.addEventListener('click', function (e) {
    if (!shell) return;
    if (e.target.closest('[data-nav-open]')) { shell.classList.add('nav-open'); var f = shell.querySelector('.side a'); if (f) f.focus(); }
    if (e.target.closest('[data-nav-close]')) shell.classList.remove('nav-open');
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && shell) shell.classList.remove('nav-open'); });

  // PWA: register the service worker and offer install.
  var base = (document.documentElement.getAttribute('data-base') || '');
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', function () { navigator.serviceWorker.register(base + '/sw.js').catch(function () {}); });
  }
  var installEvt = null;
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault(); installEvt = e;
    document.querySelectorAll('[data-pwa-install]').forEach(function (b) { b.hidden = false; });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pwa-install]');
    if (!b || !installEvt) return;
    installEvt.prompt(); installEvt.userChoice.finally(function () { installEvt = null; b.hidden = true; });
  });
  window.addEventListener('appinstalled', function () { document.querySelectorAll('[data-pwa-install]').forEach(function (b) { b.hidden = true; }); });
  var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.navigator.standalone;
  if (ios) document.querySelectorAll('[data-pwa-ios]').forEach(function (b) { b.hidden = false; });

  // Toasts.
  window.ovlToast = function (msg, type) {
    var box = document.querySelector('.toasts');
    if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast toast--' + (type === 'error' ? 'error' : 'ok');
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    var s = document.createElement('span');
    s.textContent = msg;
    var close = document.createElement('button');
    close.type = 'button'; close.className = 'toast__close'; close.setAttribute('aria-label', 'Dismiss'); close.textContent = '×';
    close.addEventListener('click', function () { t.remove(); });
    t.appendChild(s); t.appendChild(close);
    box.appendChild(t);
    setTimeout(function () { t.remove(); }, type === 'error' ? 8000 : 3500);
  };
  document.querySelectorAll('[data-toast]').forEach(function (t) {
    var err = t.classList.contains('toast--error');
    setTimeout(function () { t.remove(); }, err ? 9000 : 4500);
  });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-toast-close]');
    if (c) c.closest('.toast').remove();
  });

  // Copy-to-clipboard buttons: <button data-copy="text">.
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]');
    if (!b) return;
    var text = b.getAttribute('data-copy');
    var done = function () { window.ovlToast('Copied to clipboard'); };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, function () { fallback(text); done(); });
    } else { fallback(text); done(); }
  });
  function fallback(text) {
    var ta = document.createElement('textarea');
    ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); } catch (err) {}
    ta.remove();
  }

  // Accessible confirmation dialog for destructive actions: <button data-confirm="Message">.
  var confirmDlg;
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm]');
    if (!b || b.dataset.confirmed === '1') return;
    e.preventDefault();
    if (!confirmDlg) {
      confirmDlg = document.createElement('dialog');
      confirmDlg.className = 'modal';
      confirmDlg.innerHTML = '<div class="modal__head"><h2>Are you sure?</h2></div><div class="modal__body"><p data-msg></p></div><div class="modal__foot"><button type="button" class="btn" data-no>Cancel</button><button type="button" class="btn btn--danger-solid" data-yes>Confirm</button></div>';
      document.body.appendChild(confirmDlg);
      confirmDlg.querySelector('[data-no]').addEventListener('click', function () { confirmDlg.close(); });
    }
    confirmDlg.querySelector('[data-msg]').textContent = b.getAttribute('data-confirm');
    var yes = confirmDlg.querySelector('[data-yes]');
    var fresh = yes.cloneNode(true);
    yes.replaceWith(fresh);
    fresh.addEventListener('click', function () {
      confirmDlg.close();
      b.dataset.confirmed = '1';
      if (b.form && b.type === 'submit') { b.form.requestSubmit ? b.form.requestSubmit(b) : b.form.submit(); }
      else { b.click(); }
      setTimeout(function () { b.dataset.confirmed = ''; }, 500);
    });
    confirmDlg.showModal();
    fresh.focus();
  });

  // Submit a form as soon as a file is chosen.
  document.addEventListener('change', function (e) {
    if (e.target.matches && e.target.matches('[data-autosubmit]') && e.target.form) e.target.form.submit();
  });

  // Live slug preview on "new profile" / register forms.
  document.querySelectorAll('[data-slug-from]').forEach(function (slug) {
    var src = document.querySelector(slug.getAttribute('data-slug-from'));
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = true; });
    if (src) src.addEventListener('input', function () {
      if (touched) return;
      slug.value = src.value.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40);
    });
  });

  // Analytics chart (SVG, no library).
  document.querySelectorAll('[data-chart]').forEach(function (el) {
    var data;
    try { data = JSON.parse(el.getAttribute('data-chart')); } catch (err) { return; }
    if (!data.length) return;
    var W = 800, H = 220, P = { l: 36, r: 8, t: 10, b: 24 };
    var max = Math.max(4, Math.max.apply(null, data.map(function (d) { return Math.max(d.views, d.clicks); })));
    var nice = Math.pow(10, Math.floor(Math.log10(max)));
    max = Math.ceil(max / nice) * nice;
    var x = function (i) { return P.l + (data.length === 1 ? (W - P.l - P.r) / 2 : i * (W - P.l - P.r) / (data.length - 1)); };
    var y = function (v) { return P.t + (H - P.t - P.b) * (1 - v / max); };
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', 'Views and clicks per day');
    var g = function (cls) { var e = document.createElementNS(ns, 'g'); e.setAttribute('class', cls); svg.appendChild(e); return e; };
    var grid = g('grid'), axis = g('axis');
    for (var k = 0; k <= 4; k++) {
      var v = max * k / 4, ly = y(v);
      var ln = document.createElementNS(ns, 'line');
      ln.setAttribute('x1', P.l); ln.setAttribute('x2', W - P.r); ln.setAttribute('y1', ly); ln.setAttribute('y2', ly);
      grid.appendChild(ln);
      var tx = document.createElementNS(ns, 'text');
      tx.setAttribute('x', P.l - 8); tx.setAttribute('y', ly + 4); tx.setAttribute('text-anchor', 'end');
      tx.textContent = v >= 1000 ? (v / 1000).toFixed(1) + 'k' : Math.round(v);
      axis.appendChild(tx);
    }
    var step = Math.ceil(data.length / 7);
    data.forEach(function (d, i) {
      if (i % step !== 0 && i !== data.length - 1) return;
      var tx = document.createElementNS(ns, 'text');
      tx.setAttribute('x', x(i)); tx.setAttribute('y', H - 4); tx.setAttribute('text-anchor', 'middle');
      var dt = new Date(d.day + 'T00:00:00Z');
      tx.textContent = dt.toLocaleDateString(undefined, { day: 'numeric', month: 'short', timeZone: 'UTC' });
      axis.appendChild(tx);
    });
    var path = function (key) { return data.map(function (d, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(d[key]).toFixed(1); }).join(' '); };
    var area = document.createElementNS(ns, 'path');
    area.setAttribute('class', 'area-views');
    area.setAttribute('d', path('views') + ' L' + x(data.length - 1) + ' ' + y(0) + ' L' + x(0) + ' ' + y(0) + ' Z');
    svg.appendChild(area);
    ['views', 'clicks'].forEach(function (key) {
      var p = document.createElementNS(ns, 'path');
      p.setAttribute('class', 'line-' + key);
      p.setAttribute('d', path(key));
      p.setAttribute('vector-effect', 'non-scaling-stroke');
      svg.appendChild(p);
    });
    el.appendChild(svg);
    var tip = document.createElement('div');
    tip.className = 'chart-tip';
    el.appendChild(tip);
    el.addEventListener('pointermove', function (e) {
      var r = svg.getBoundingClientRect();
      var rel = (e.clientX - r.left) / r.width * W;
      var i = Math.max(0, Math.min(data.length - 1, Math.round((rel - P.l) / ((W - P.l - P.r) / Math.max(1, data.length - 1)))));
      var d = data[i];
      tip.textContent = new Date(d.day + 'T00:00:00Z').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' }) + ' · ' + d.views + ' views · ' + d.clicks + ' clicks';
      tip.style.left = (x(i) / W * r.width) + 'px';
      tip.style.top = (y(d.views) / H * r.height + 8) + 'px';
      tip.style.opacity = 1;
    });
    el.addEventListener('pointerleave', function () { tip.style.opacity = 0; });
  });
})();

// New-profile wizard: live previews rendered by the real page renderer.
(function () {
  var f = document.querySelector('[data-newp]'); if (!f) return;
  var ex = f.getAttribute('data-ex'), pv = f.querySelector('[data-pv]');
  var tplRadios = f.querySelectorAll('input[name=template]'), themeRadios = f.querySelectorAll('input[name=theme]');
  var urlPrev = f.querySelector('[data-url-preview]'), slug = f.querySelector('#slug');
  function tpl() { return f.querySelector('input[name=template]:checked'); }
  function theme() { var t = f.querySelector('input[name=theme]:checked'); return t ? t.value : 'ovi'; }
  function q(mini) { var t = tpl(); return '?p=' + t.getAttribute('data-persona') + (t.getAttribute('data-design') ? '&' + t.getAttribute('data-design') : '') + (mini ? '&mini=1' : ''); }
  function main() { pv.src = ex + '/' + theme() + q(false); }
  function thumbs() {
    f.querySelectorAll('iframe[data-thm]').forEach(function (fr) { fr.src = ex + '/' + fr.getAttribute('data-thm') + q(true); });
  }
  tplRadios.forEach(function (r) { r.addEventListener('change', function () {
    var want = r.getAttribute('data-theme'); themeRadios.forEach(function (t) { t.checked = t.value === want; });
    main(); thumbs();
  }); });
  themeRadios.forEach(function (r) { r.addEventListener('change', main); });
  if (slug && urlPrev) slug.addEventListener('input', function () { urlPrev.textContent = urlPrev.textContent.replace(/[^\/]*$/, slug.value); });
  main();
  // Load theme thumbnails when the section scrolls into view.
  if ('IntersectionObserver' in window) { var done = false; new IntersectionObserver(function (es, o) { if (!done && es.some(function (e) { return e.isIntersecting; })) { done = true; thumbs(); o.disconnect(); } }).observe(f.querySelector('.thm-grid')); } else { thumbs(); }
})();
