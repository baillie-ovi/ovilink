/* OviLink visual builder.
   Talks to the REST API (/api/v1) with the session cookie + CSRF header,
   and refreshes the live preview iframe after every save. */
(function () {
  'use strict';
  var dataEl = document.getElementById('bld-data');
  if (!dataEl) return;
  var S = JSON.parse(dataEl.textContent);
  var types = {}; S.types.forEach(function (t) { types[t.key] = t; });
  var ICONS = JSON.parse(document.getElementById('bld-icons').textContent);
  var root = document.querySelector('[data-bld]');
  var panel = root.querySelector('[data-panel]');
  var frame = root.querySelector('[data-frame]');
  var device = root.querySelector('[data-device]');
  var saveEl = root.querySelector('[data-save]');
  var view = { tab: root.getAttribute('data-tab') || 'blocks', selected: null, draft: null, scrollY: 0 };

  // ---------------------------------------------------------------- helpers
  function h(tag, attrs, kids) {
    var el = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      var v = attrs[k];
      if (v === null || v === undefined || v === false) return;
      if (k === 'class') el.className = v;
      else if (k === 'text') el.textContent = v;
      else if (k === 'html') el.innerHTML = v; // only used with trusted, static markup
      else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), v);
      else if (k === 'dataset') Object.keys(v).forEach(function (d) { el.dataset[d] = v[d]; });
      else el.setAttribute(k, v === true ? '' : v);
    });
    (kids || []).forEach(function (c) { if (c !== null && c !== undefined && c !== false) el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return el;
  }
  function icon(name) {
    var span = h('span', { class: 'bitem__icon', 'aria-hidden': 'true' });
    span.innerHTML = ICONS[name] || ICONS.square;
    return span;
  }
  function ico(name) { var s = h('span'); s.innerHTML = ICONS[name] || ''; return s.firstChild; }
  var uid = 0; function nextId(p) { uid += 1; return (p || 'f') + uid; }
  function debounce(fn, ms) { var t; return function () { var a = arguments, self = this; clearTimeout(t); t = setTimeout(function () { fn.apply(self, a); }, ms); }; }

  // Save state machine: ok -> dirty (typing) -> saving -> ok | error. Clicking an error retries.
  var saveState = 'ok', lastSavedAt = null, retryFn = null, pendingCount = 0;
  function clock(d) { return d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }); }
  function setSave(state, msg) {
    saveState = state;
    if (state === 'ok') lastSavedAt = new Date();
    saveEl.className = 'bld__save' + (state === 'saving' ? ' is-saving' : state === 'error' ? ' is-error' : state === 'dirty' ? ' is-dirty' : '');
    var live = S.profile && S.profile.is_published;
    saveEl.textContent = msg || (state === 'dirty' ? 'Unsaved changes…' : state === 'saving' ? 'Saving…' : state === 'error' ? 'Couldn’t save — tap to retry'
      : (lastSavedAt ? 'Saved ' + clock(lastSavedAt) : 'Saved') + (live ? ' · live' : ' · draft'));
    saveEl.title = state === 'error' ? 'Retry saving' : (live ? 'Changes save automatically and go live immediately' : 'Changes save automatically. Publish to make the page public');
  }
  saveEl.addEventListener('click', function () { if (saveState === 'error' && retryFn) retryFn(); });
  window.addEventListener('beforeunload', function (e) { if (saveState === 'dirty' || saveState === 'saving' || saveState === 'error') { e.preventDefault(); e.returnValue = ''; } });
  // Like debounce, but flags the page as "unsaved" immediately.
  function debounceSave(fn, ms) { var d = debounce(fn, ms); return function () { setSave('dirty'); return d.apply(this, arguments); }; }
  function paintPublish() {
    var b = root.querySelector('[data-publish]'); if (!b) return;
    var live = !!S.profile.is_published;
    b.className = 'btn btn--publish ' + (live ? 'is-live' : 'is-draft');
    b.textContent = live ? 'Live' : 'Publish';
    b.title = live ? 'Your page is public. Click to unpublish.' : 'Your page is a draft. Click to make it public.';
    b.setAttribute('aria-label', live ? 'Page is live. Unpublish' : 'Publish page');
  }

  function api(method, path, body, isForm) {
    var opts = { method: method, credentials: 'same-origin', headers: { 'X-CSRF-Token': S.csrf, Accept: 'application/json' } };
    if (body !== undefined) {
      if (isForm) opts.body = body;
      else { opts.body = JSON.stringify(body); opts.headers['Content-Type'] = 'application/json'; }
    }
    return fetch(S.urls.api + path, opts).then(function (r) {
      if (r.status === 204) return {};
      return r.json().catch(function () { return {}; }).then(function (d) {
        if (!r.ok) { var e = new Error((d.error && d.error.message) || 'Request failed'); e.fields = (d.error && d.error.fields) || {}; e.status = r.status; throw e; }
        return d;
      });
    });
  }

  // ---------------------------------------------------------------- preview
  var refreshPreview = debounce(function (focusBlock) {
    device.classList.add('is-refreshing');
    var y = view.scrollY;
    frame.onload = function () {
      device.classList.remove('is-refreshing');
      try { frame.contentWindow.postMessage({ type: 'ovl:scroll', y: y, block: focusBlock || null }, location.origin); } catch (e) {}
    };
    frame.src = S.urls.preview + '?t=' + Date.now();
  }, 250);
  window.addEventListener('message', function (e) {
    if (e.origin === location.origin && e.data && e.data.type === 'ovl:scrolled') view.scrollY = e.data.y;
  });
  root.querySelectorAll('[data-device-set]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = b.getAttribute('data-device-set');
      device.className = 'device device--' + d;
      root.querySelectorAll('[data-device-set]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
    });
  });
  root.querySelectorAll('[data-mobile-view]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = b.getAttribute('data-mobile-view') === 'preview';
      root.classList.toggle('show-preview', p);
      root.querySelectorAll('[data-mobile-view]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
      if (p) refreshPreview();
    });
  });

  // ---------------------------------------------------------------- tabs
  root.querySelectorAll('[data-tab-btn]').forEach(function (b) {
    b.addEventListener('click', function () {
      view.tab = b.getAttribute('data-tab-btn'); view.selected = null; view.draft = null;
      history.replaceState(null, '', '?tab=' + view.tab);
      render();
    });
  });

  function render() {
    root.querySelectorAll('[data-tab-btn]').forEach(function (b) { b.setAttribute('aria-selected', String(b.getAttribute('data-tab-btn') === view.tab)); });
    var previewing = root.classList.contains('show-preview');
    root.querySelectorAll('[data-nav-tab]').forEach(function (b) { var t = b.getAttribute('data-nav-tab'); b.setAttribute('aria-current', String(previewing ? t === 'preview' : t === view.tab)); });
    panel.innerHTML = '';
    if (view.tab === 'design') panel.appendChild(renderDesign());
    else if (view.tab === 'page') panel.appendChild(renderPage());
    else if (view.draft) panel.appendChild(renderInspector(view.draft, true));
    else if (view.selected === 'profile') panel.appendChild(renderProfileInspector());
    else if (view.selected) {
      var b = S.blocks.find(function (x) { return x.id === view.selected; });
      if (b) panel.appendChild(renderInspector(b, false)); else { view.selected = null; panel.appendChild(renderBlocks()); }
    } else panel.appendChild(renderBlocks());
    panel.parentElement.scrollTop = 0;
  }

  // ---------------------------------------------------------------- blocks list
  function summary(b) {
    var t = types[b.type]; var d = b.data || {};
    if (!t) return b.type;
    if (b.type === 'social') return (d.items || []).map(function (i) { return (S.social[i.platform] || {}).label || i.platform; }).slice(0, 5).join(', ') || 'No profiles yet';
    if (b.type === 'gallery') return (d.title || 'Gallery') + ' · ' + (d.items || []).length + ' images';
    if (b.type === 'divider') return { line: 'Line', dots: 'Dots', space: 'Spacer' }[d.style] || 'Divider';
    return d.title || d.text || d.heading || d.name || d.caption || d.url || t.label;
  }
  function fmtDate(iso) { if (!iso) return ''; var d = new Date(iso); return d.toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); }
  function scheduleLabel(b) {
    var now = Date.now();
    if (b.starts_at && new Date(b.starts_at).getTime() > now) return { cls: 'pill--warn', text: 'From ' + fmtDate(b.starts_at) };
    if (b.ends_at && new Date(b.ends_at).getTime() <= now) return { cls: 'pill--danger', text: 'Ended' };
    if (b.ends_at) return { cls: 'pill--accent', text: 'Until ' + fmtDate(b.ends_at) };
    return null;
  }

  function renderBlocks() {
    var wrap = h('div', { class: 'stack' });
    var p = S.profile;
    var avatar = p.avatar_file ? h('img', { src: S.urls.media + p.avatar_file, alt: '' }) : h('span', { text: (p.title || '?').slice(0, 1).toUpperCase() });
    wrap.appendChild(h('button', { type: 'button', class: 'bitem', onclick: function () { view.selected = 'profile'; render(); } }, [
      h('span', { class: 'img-field__thumb is-round' }, [avatar]),
      h('span', { class: 'bitem__main' }, [h('strong', { text: p.title || 'Untitled' }), h('span', { text: p.bio ? p.bio.slice(0, 60) : 'Add a photo and bio' })]),
      ico('pencil')
    ]));
    var head = h('div', { class: 'row row--between' }, [h('h2', { text: 'Blocks' }), h('button', { type: 'button', class: 'btn btn--primary btn--sm', onclick: openAdd }, [ico('plus'), 'Add block'])]);
    wrap.appendChild(head);
    if (!S.blocks.length) {
      wrap.appendChild(h('div', { class: 'empty card' }, [ico('layers'), h('h3', { text: 'Your page is empty' }), h('p', { text: 'Add links, text, media, products and more. Drag to reorder.' }), h('p', {}, [h('button', { type: 'button', class: 'btn btn--primary', style: 'margin-top:14px', onclick: openAdd }, [ico('plus'), 'Add your first block'])])]));
      return wrap;
    }
    var list = h('ul', { class: 'blist', 'aria-label': 'Blocks, drag to reorder' });
    S.blocks.forEach(function (b) {
      var t = types[b.type] || { label: b.type, icon: 'square' };
      var sched = scheduleLabel(b);
      var meta = h('span', {}, [t.label]);
      if (b.is_featured) meta.appendChild(h('span', { class: 'pill pill--accent', text: 'Featured' }));
      if (sched) meta.appendChild(h('span', { class: 'pill ' + sched.cls, text: sched.text }));
      if (!b.is_enabled) meta.appendChild(h('span', { class: 'pill', text: 'Hidden' }));
      var vis = h('button', { type: 'button', class: 'btn btn--ghost btn--icon btn--sm', 'aria-label': b.is_enabled ? 'Hide block' : 'Show block', title: b.is_enabled ? 'Hide' : 'Show', onclick: function (e) { e.stopPropagation(); toggleBlock(b, 'is_enabled'); } }, [ico(b.is_enabled ? 'eye' : 'eye-off')]);
      var li = h('li', { class: 'bitem' + (b.is_enabled ? '' : ' is-off'), dataset: { id: String(b.id) } }, [
        h('button', { type: 'button', class: 'bitem__grip', 'aria-label': 'Drag to reorder', title: 'Drag to reorder' }, [ico('grip')]),
        icon(t.icon),
        h('button', { type: 'button', class: 'bitem__main', onclick: function () { view.selected = b.id; render(); } }, [h('strong', { text: summary(b) }), meta]),
        h('span', { class: 'bitem__acts' }, [vis])
      ]);
      list.appendChild(li);
    });
    wrap.appendChild(list);
    wrap.appendChild(h('p', { class: 'help', text: 'Tip: drag the handle to reorder. Hidden and scheduled blocks only appear when visible.' }));
    if (window.Sortable) {
      window.Sortable.create(list, {
        handle: '.bitem__grip', animation: 160, ghostClass: 'sortable-ghost', chosenClass: 'sortable-chosen', dragClass: 'sortable-drag',
        onEnd: function () {
          var order = Array.prototype.map.call(list.children, function (li) { return Number(li.dataset.id); });
          S.blocks.sort(function (a, b) { return order.indexOf(a.id) - order.indexOf(b.id); });
          saveOrder(order);
        }
      });
    }
    return wrap;
  }

  function saveOrder(order) {
    setSave('saving');
    api('POST', '/profiles/' + S.profile.id + '/blocks/reorder', { order: order }).then(function () { setSave('ok'); refreshPreview(); })
      .catch(function (e) { setSave('error'); window.ovlToast(e.message, 'error'); reload(); });
  }
  function move(b, dir) {
    var i = S.blocks.indexOf(b), j = i + dir;
    if (j < 0 || j >= S.blocks.length) return;
    S.blocks.splice(i, 1); S.blocks.splice(j, 0, b);
    saveOrder(S.blocks.map(function (x) { return x.id; }));
    render();
  }
  function toggleBlock(b, key) {
    var body = {}; body[key] = !b[key];
    setSave('saving');
    api('PATCH', '/blocks/' + b.id, body).then(function (r) { Object.assign(b, r.data); setSave('ok'); render(); refreshPreview(b.id); })
      .catch(function (e) { setSave('error'); window.ovlToast(e.message, 'error'); });
  }
  function reload() {
    return api('GET', '/profiles/' + S.profile.id).then(function (r) { S.blocks = r.data.blocks; delete r.data.blocks; S.profile = r.data; render(); });
  }

  // ---------------------------------------------------------------- add block
  var addDlg = document.getElementById('add-dialog');
  function openAdd() {
    var body = addDlg.querySelector('.modal__body');
    body.innerHTML = '';
    var cats = { links: 'Links', content: 'Text', media: 'Media', commerce: 'Commerce', engage: 'Engage', layout: 'Layout' };
    var groups = {};
    S.types.forEach(function (t) { (groups[t.category] = groups[t.category] || []).push(t); });
    Object.keys(groups).sort(function (a, b) { return Object.keys(cats).indexOf(a) - Object.keys(cats).indexOf(b); }).forEach(function (c) {
      body.appendChild(h('div', { class: 'add-cat', text: cats[c] || c }));
      var grid = h('div', { class: 'add-sheet' });
      groups[c].forEach(function (t) {
        grid.appendChild(h('button', { type: 'button', class: 'add-type', onclick: function () { addDlg.close(); startDraft(t); } }, [icon(t.icon), h('span', {}, [h('strong', { text: t.label }), h('small', { text: t.description })])]));
      });
      body.appendChild(grid);
    });
    addDlg.showModal();
  }
  function startDraft(t) {
    view.tab = 'blocks'; view.selected = null;
    view.draft = { id: null, type: t.key, data: JSON.parse(JSON.stringify(t.defaults)), is_enabled: true, is_featured: false, starts_at: null, ends_at: null };
    if (t.key === 'social' && !view.draft.data.items.length) view.draft.data.items = [{ platform: 'instagram', url: '' }];
    if (t.key === 'gallery' && !view.draft.data.items.length) view.draft.data.items = [];
    root.classList.remove('show-preview');
    render();
  }

  // ---------------------------------------------------------------- field rendering
  function fieldEl(f, value, onChange, errors, path) {
    var id = nextId('fld');
    var err = errors && errors[path];
    var label = h('label', { for: id, text: f.label + (f.required ? '' : '') });
    var input;
    switch (f.type) {
      case 'textarea':
        input = h('textarea', { id: id, class: 'textarea', maxlength: f.max || 2000, placeholder: f.placeholder || '', 'aria-invalid': err ? 'true' : null });
        input.value = value || '';
        input.addEventListener('input', function () { onChange(input.value); });
        break;
      case 'select':
        input = h('select', { id: id, class: 'select' });
        Object.keys(f.options).forEach(function (k) { var o = h('option', { value: k, text: f.options[k] }); if (String(value) === k) o.selected = true; input.appendChild(o); });
        input.addEventListener('change', function () { onChange(input.value); });
        break;
      case 'toggle':
        var cb = h('input', { type: 'checkbox', id: id });
        cb.checked = !!value;
        cb.addEventListener('change', function () { onChange(cb.checked); });
        return h('label', { class: 'switch', for: id }, [cb, h('span', { class: 'switch__track' }), h('span', { text: f.label })]);
      case 'image':
        return imageField(f, value, onChange, err);
      case 'list':
        return listField(f, value || [], onChange, errors, path);
      default:
        input = h('input', { id: id, class: 'input', type: f.type === 'url' ? 'url' : f.type === 'email' ? 'email' : 'text', maxlength: f.max || (f.type === 'url' ? 2048 : 200), placeholder: f.placeholder || '', inputmode: f.type === 'url' ? 'url' : null, autocomplete: 'off', 'aria-invalid': err ? 'true' : null });
        if (f.type === 'url') input.type = 'text';
        input.value = value || '';
        input.addEventListener('input', function () { onChange(input.value); });
    }
    var kids = [label, input];
    if (f.help) kids.push(h('span', { class: 'help', text: f.help }));
    if (err) { kids.push(h('span', { class: 'error', id: id + '-err', text: err })); input.setAttribute('aria-describedby', id + '-err'); }
    return h('div', { class: 'field' }, kids);
  }

  function imageField(f, value, onChange, err, round) {
    var thumb = h('span', { class: 'img-field__thumb' + (round ? ' is-round' : '') });
    function paint(v) { thumb.innerHTML = ''; if (v) thumb.appendChild(h('img', { src: S.urls.media + v, alt: '' })); else thumb.appendChild(ico('image')); }
    paint(value);
    var file = h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif', class: 'sr-only', 'aria-label': 'Upload ' + f.label });
    file.addEventListener('change', function () {
      if (!file.files[0]) return;
      upload(file.files[0]).then(function (fn) { paint(fn); onChange(fn); }).catch(function () {});
      file.value = '';
    });
    var remove = h('button', { type: 'button', class: 'btn btn--ghost btn--sm', onclick: function () { paint(''); onChange(''); } }, ['Remove']);
    return h('div', { class: 'field' }, [
      h('span', { class: 'label', text: f.label }),
      h('div', { class: 'img-field' }, [thumb, h('div', { class: 'row' }, [
        h('button', { type: 'button', class: 'btn btn--sm', onclick: function () { file.click(); } }, [ico('upload'), 'Upload']),
        h('button', { type: 'button', class: 'btn btn--sm btn--subtle', onclick: function () { pickMedia(function (fn) { paint(fn); onChange(fn); }); } }, ['Library']),
        value ? remove : null, file
      ])]),
      err ? h('span', { class: 'error', text: err }) : null
    ]);
  }

  function upload(fileObj, kind) {
    var fd = new FormData(); fd.append('file', fileObj);
    setSave('saving', 'Uploading…');
    return api('POST', kind === 'video' ? '/uploads/video' : kind === 'font' ? '/uploads/font' : '/uploads', fd, true).then(function (r) { setSave('ok'); return r.data.filename; })
      .catch(function (e) { setSave('error'); window.ovlToast((e.fields && e.fields.file) || e.message, 'error'); throw e; });
  }

  var mediaDlg = document.getElementById('media-dialog');
  function pickMedia(cb) {
    var body = mediaDlg.querySelector('.modal__body');
    body.innerHTML = '';
    var file = h('input', { type: 'file', accept: 'image/*', class: 'sr-only', multiple: true });
    var drop = h('div', { class: 'drop', tabindex: '0', role: 'button', onclick: function () { file.click(); }, onkeydown: function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); file.click(); } } }, ['Drop images here or click to upload (JPEG, PNG, WebP, GIF · 8 MB max)']);
    ['dragover', 'dragenter'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('is-over'); }); });
    drop.addEventListener('drop', function (e) { e.preventDefault(); handle(e.dataTransfer.files); });
    file.addEventListener('change', function () { handle(file.files); });
    function handle(files) { if (!files.length) return; upload(files[0]).then(function (fn) { mediaDlg.close(); cb(fn); }).catch(function () {}); }
    var grid = h('div', { class: 'media-grid' }, [h('p', { class: 'help', text: 'Loading…' })]);
    body.appendChild(drop); body.appendChild(file); body.appendChild(h('hr')); body.appendChild(grid);
    api('GET', '/uploads').then(function (r) {
      grid.innerHTML = '';
      if (!r.data.length) grid.appendChild(h('p', { class: 'help', text: 'No images yet.' }));
      r.data.filter(function (u) { return /^image\//.test(u.mime || 'image/'); }).forEach(function (u) {
        grid.appendChild(h('button', { type: 'button', 'aria-label': 'Use image', onclick: function () { mediaDlg.close(); cb(u.filename); } }, [h('img', { src: u.url, alt: '', loading: 'lazy' })]));
      });
    });
    mediaDlg.showModal();
  }

  function listField(f, items, onChange, errors, path) {
    var box = h('div', { class: 'stack-sm' });
    function redraw() {
      box.innerHTML = '';
      box.appendChild(h('span', { class: 'label', text: f.label }));
      if (errors && errors[path]) box.appendChild(h('span', { class: 'error', text: errors[path] }));
      items.forEach(function (item, i) {
        var head = h('div', { class: 'list-item__head' }, [
          h('span', { text: f.item_label === 'platform' ? ((S.social[item.platform] || {}).label || 'Item ' + (i + 1)) : (item[f.item_label] || 'Item ' + (i + 1)) }),
          h('button', { type: 'button', class: 'btn btn--ghost btn--icon btn--sm', 'aria-label': 'Move up', disabled: i === 0, onclick: function () { items.splice(i - 1, 0, items.splice(i, 1)[0]); onChange(items); redraw(); } }, ['↑']),
          h('button', { type: 'button', class: 'btn btn--ghost btn--icon btn--sm', 'aria-label': 'Move down', disabled: i === items.length - 1, onclick: function () { items.splice(i + 1, 0, items.splice(i, 1)[0]); onChange(items); redraw(); } }, ['↓']),
          h('button', { type: 'button', class: 'btn btn--ghost btn--icon btn--sm', 'aria-label': 'Remove item', onclick: function () { items.splice(i, 1); onChange(items); redraw(); } }, [ico('trash')])
        ]);
        var card = h('div', { class: 'list-item' }, [head]);
        f.fields.forEach(function (sf) {
          card.appendChild(fieldEl(sf, item[sf.name], function (v) { item[sf.name] = v; onChange(items); if (sf.type === 'select' || sf.type === 'image') redraw(); }, errors, path + '.' + i + '.' + sf.name));
        });
        box.appendChild(card);
      });
      if (items.length < (f.max_items || 20)) {
        box.appendChild(h('button', { type: 'button', class: 'btn btn--subtle btn--sm', onclick: function () {
          var blank = {}; f.fields.forEach(function (sf) { blank[sf.name] = sf.default || ''; });
          items.push(blank); onChange(items); redraw();
        } }, [ico('plus'), 'Add ' + (f.item_label === 'platform' ? 'profile' : 'item')]));
      }
    }
    redraw();
    return box;
  }

  // ---------------------------------------------------------------- block inspector
  function toLocalInput(iso) { if (!iso) return ''; var d = new Date(iso); var off = d.getTimezoneOffset(); return new Date(d.getTime() - off * 60000).toISOString().slice(0, 16); }
  function fromLocalInput(v) { return v ? new Date(v).toISOString() : null; }

  function renderInspector(b, isDraft) {
    var t = types[b.type];
    var errors = {};
    var wrap = h('div', { class: 'inspector' });
    var data = JSON.parse(JSON.stringify(b.data || {}));
    var meta = { is_enabled: b.is_enabled, is_featured: b.is_featured, starts_at: b.starts_at, ends_at: b.ends_at };
    var save = (isDraft ? debounce : debounceSave)(function () {
      if (isDraft) return;
      setSave('saving');
      api('PATCH', '/blocks/' + b.id, Object.assign({ data: data }, meta)).then(function (r) {
        Object.assign(b, r.data); errors = {}; showErrors(); setSave('ok'); refreshPreview(b.id);
      }).catch(function (e) { setSave('error'); retryFn = save; errors = e.fields || {}; showErrors(e.message); });
    }, 650);
    var errBox = h('div', { role: 'alert' });
    function showErrors(msg) {
      errBox.innerHTML = '';
      var list = Object.keys(errors).map(function (k) { return errors[k]; });
      if (list.length || msg) errBox.appendChild(h('div', { class: 'pill pill--danger', style: 'height:auto;padding:8px 12px;white-space:normal;border-radius:10px' }, [list.length ? list.join(' ') : msg]));
    }
    var back = h('button', { type: 'button', class: 'btn btn--ghost btn--icon btn--sm', 'aria-label': 'Back to blocks', onclick: function () { view.selected = null; view.draft = null; render(); } }, [ico('arrow-left')]);
    wrap.appendChild(h('div', { class: 'inspector__head' }, [back, icon(t ? t.icon : 'square'), h('h2', { text: (isDraft ? 'New ' : '') + (t ? t.label : b.type) })]));
    if (!t) { wrap.appendChild(h('p', { text: 'This block type is not installed.' })); return wrap; }
    var fieldsBox = h('div', { class: 'stack' });
    function drawFields() {
      fieldsBox.innerHTML = '';
      t.fields.forEach(function (f) {
        fieldsBox.appendChild(fieldEl(f, data[f.name], function (v) { data[f.name] = v; save(); }, errors, f.name));
      });
    }
    drawFields();
    wrap.appendChild(fieldsBox);

    // Appearance: tile size (grid / bento layouts) and a per-block animation
    var look = h('div', { class: 'stack-sm' }, [h('div', { class: 'section-title', text: 'Appearance' })]);
    [['_size', 'Size in grid & bento layouts', t.sizes], ['_anim', 'Animation', t.anims]].forEach(function (d) {
      if (!d[2]) return;
      var id = nextId('ap'), sel = h('select', { id: id, class: 'select' });
      Object.keys(d[2]).forEach(function (k) { var o = h('option', { value: k, text: d[2][k] }); if ((data[d[0]] || '') === k) o.selected = true; sel.appendChild(o); });
      sel.addEventListener('change', function () { if (sel.value) data[d[0]] = sel.value; else delete data[d[0]]; save(); });
      look.appendChild(h('div', { class: 'field' }, [h('label', { for: id, text: d[1] }), sel]));
    });
    look.appendChild(h('span', { class: 'help', text: 'Size only applies when the Layout (Design tab) is Grid or Bento.' }));
    wrap.appendChild(look);

    // Visibility & scheduling
    var vis = h('div', { class: 'stack-sm' }, [h('div', { class: 'section-title', text: 'Visibility' })]);
    var en = h('input', { type: 'checkbox', id: nextId('en') }); en.checked = meta.is_enabled;
    en.addEventListener('change', function () { meta.is_enabled = en.checked; save(); });
    vis.appendChild(h('label', { class: 'switch', for: en.id }, [en, h('span', { class: 'switch__track' }), h('span', { text: 'Show on page' })]));
    if (t.supports.featured) {
      var ft = h('input', { type: 'checkbox', id: nextId('ft') }); ft.checked = meta.is_featured;
      ft.addEventListener('change', function () { meta.is_featured = ft.checked; save(); });
      vis.appendChild(h('label', { class: 'switch', for: ft.id }, [ft, h('span', { class: 'switch__track' }), h('span', { text: 'Feature this block (highlight it)' })]));
    }
    if (t.supports.schedule) {
      var sId = nextId('s'), eId = nextId('e');
      var st = h('input', { type: 'datetime-local', id: sId, class: 'input', value: toLocalInput(meta.starts_at) });
      var et = h('input', { type: 'datetime-local', id: eId, class: 'input', value: toLocalInput(meta.ends_at) });
      st.addEventListener('change', function () { meta.starts_at = fromLocalInput(st.value); save(); });
      et.addEventListener('change', function () { meta.ends_at = fromLocalInput(et.value); save(); });
      vis.appendChild(h('div', { class: 'grid-2', style: 'gap:10px' }, [
        h('div', { class: 'field' }, [h('label', { for: sId, text: 'Show from' }), st]),
        h('div', { class: 'field' }, [h('label', { for: eId, text: 'Hide after' }), et])
      ]));
      vis.appendChild(h('span', { class: 'help', text: 'Times use your device’s time zone. Leave empty to always show.' }));
    }
    wrap.appendChild(vis);
    wrap.appendChild(errBox);

    if (isDraft) {
      var add = h('button', { type: 'button', class: 'btn btn--primary btn--block btn--lg', onclick: function () {
        add.classList.add('is-busy'); setSave('saving');
        api('POST', '/profiles/' + S.profile.id + '/blocks', Object.assign({ type: b.type, data: data }, meta)).then(function (r) {
          S.blocks.push(r.data); view.draft = null; view.selected = null; setSave('ok'); render(); refreshPreview(r.data.id);
          window.ovlToast(t.label + ' added');
        }).catch(function (e) { add.classList.remove('is-busy'); setSave('error'); errors = e.fields || {}; drawFields(); showErrors(e.message); });
      } }, [ico('plus'), 'Add to page']);
      wrap.appendChild(add);
    } else {
      var i = S.blocks.indexOf(b);
      wrap.appendChild(h('div', { class: 'row' }, [
        h('button', { type: 'button', class: 'btn btn--sm', disabled: i <= 0, onclick: function () { move(b, -1); } }, ['Move up']),
        h('button', { type: 'button', class: 'btn btn--sm', disabled: i >= S.blocks.length - 1, onclick: function () { move(b, 1); } }, ['Move down']),
        h('button', { type: 'button', class: 'btn btn--sm', onclick: function () {
          api('POST', '/blocks/' + b.id + '/duplicate').then(function (r) { S.blocks.splice(i + 1, 0, r.data); return reload(); }).then(function () { window.ovlToast('Duplicated'); refreshPreview(); });
        } }, [ico('copy'), 'Duplicate']),
        h('span', { class: 'grow' }),
        h('button', { type: 'button', class: 'btn btn--sm btn--danger', onclick: function () {
          if (!del.dataset.armed) { del.dataset.armed = '1'; del.lastChild.textContent = 'Click again to delete'; setTimeout(function () { delete del.dataset.armed; if (del.lastChild) del.lastChild.textContent = 'Delete'; }, 3000); return; }
          api('DELETE', '/blocks/' + b.id).then(function () { S.blocks.splice(S.blocks.indexOf(b), 1); view.selected = null; render(); refreshPreview(); window.ovlToast('Block deleted'); });
        } }, [ico('trash'), h('span', { text: 'Delete' })])
      ]));
      var del = wrap.lastChild.lastChild;
    }
    return wrap;
  }

  // ---------------------------------------------------------------- profile inspector
  function saveProfile(changes, quiet) {
    setSave('saving');
    retryFn = function () { saveProfile(changes, true).catch(function () {}); };
    return api('PATCH', '/profiles/' + S.profile.id, changes).then(function (r) {
      S.profile = r.data; setSave('ok'); paintPublish(); refreshPreview();
      var pub = root.querySelector('[data-public-url]');
      if (pub) { pub.href = r.data.url; pub.textContent = r.data.url.replace(/^https?:\/\//, ''); }
      var title = root.querySelector('[data-title]'); if (title) title.textContent = r.data.title;
      S.urls.public = r.data.url;
      return r;
    }).catch(function (e) { setSave('error'); if (!quiet) window.ovlToast(Object.values(e.fields || {})[0] || e.message, 'error'); throw e; });
  }

  function renderProfileInspector() {
    var p = S.profile;
    var wrap = h('div', { class: 'inspector' });
    wrap.appendChild(h('div', { class: 'inspector__head' }, [h('button', { type: 'button', class: 'btn btn--ghost btn--icon btn--sm', 'aria-label': 'Back', onclick: function () { view.selected = null; render(); } }, [ico('arrow-left')]), h('h2', { text: 'Profile' })]));
    var d = { title: p.title, bio: p.bio };
    var save = debounceSave(function () { saveProfile(d).catch(function () {}); }, 650);
    wrap.appendChild(imageField({ label: 'Profile photo' }, p.avatar_file, function (v) { saveProfile({ avatar: v || null }); }, null, true));
    wrap.appendChild(fieldEl({ type: 'text', label: 'Name', max: 120 }, p.title, function (v) { d.title = v; if (v.trim()) save(); }, {}, 'title'));
    wrap.appendChild(fieldEl({ type: 'textarea', label: 'Bio', max: 500, help: 'A sentence or two about you. Shown under your name.' }, p.bio, function (v) { d.bio = v; save(); }, {}, 'bio'));
    return wrap;
  }

  // ---------------------------------------------------------------- design
  function renderDesign() {
    var p = S.profile, design = Object.assign({ bg_type: 'theme' }, p.design || {});
    var wrap = h('div', { class: 'stack-0' });
    var saveDesign = debounceSave(function () { saveProfile({ design: design }).catch(function () {}); }, 350);
    function sec(title, kids, help) {
      var el = h('section', { class: 'dsec' }, [h('h3', { text: title })]);
      if (help) el.appendChild(h('p', { class: 'help', text: help }));
      kids.forEach(function (k) { if (k) el.appendChild(k); });
      wrap.appendChild(el); return el;
    }
    function setKey(key, val, def) { if (val === def || val === '' || val == null) delete design[key]; else design[key] = val; saveDesign(); }
    function choiceRow(label, key, opts, def, artClass) {
      var box = h('div', { class: 'choice', role: 'group', 'aria-label': label });
      opts.forEach(function (o) {
        var cur = design[key] || def;
        var b = h('button', { type: 'button', 'aria-pressed': String(cur === o[0]), onclick: function () {
          setKey(key, o[0], def);
          box.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        } }, [artClass ? h('span', { class: 'choice__art ca-' + o[0], 'aria-hidden': 'true' }, [h('i'), h('i'), h('i'), h('i')]) : null, o[1]]);
        box.appendChild(b);
      });
      return box;
    }
    function selectFrom(label, key, options, defKey, defLabel) {
      var id = nextId('s'), sel = h('select', { id: id, class: 'select' });
      sel.appendChild(h('option', { value: '', text: 'Theme default' + (defLabel ? ' (' + defLabel + ')' : '') }));
      Object.keys(options).forEach(function (k) { var o = h('option', { value: k, text: options[k] }); if (design[key] === k) o.selected = true; sel.appendChild(o); });
      sel.addEventListener('change', function () { setKey(key, sel.value, ''); });
      return h('div', { class: 'field' }, [h('label', { for: id, text: label }), sel]);
    }
    function colorField(label, key, fallback) {
      var id = nextId('c'), val = design[key] || fallback || '#000000';
      var picker = h('input', { type: 'color', value: val, 'aria-label': label + ' picker' });
      var text = h('input', { type: 'text', class: 'input', id: id, value: design[key] || '', placeholder: fallback ? 'Theme' : '', maxlength: 7 });
      picker.addEventListener('input', function () { design[key] = picker.value.toUpperCase(); text.value = design[key]; saveDesign(); });
      text.addEventListener('change', function () {
        var v = text.value.trim();
        if (v === '') { delete design[key]; saveDesign(); return; }
        if (!/^#?[0-9a-f]{6}$/i.test(v)) { text.setAttribute('aria-invalid', 'true'); return; }
        text.removeAttribute('aria-invalid'); design[key] = (v[0] === '#' ? v : '#' + v).toUpperCase(); picker.value = design[key]; saveDesign();
      });
      return h('div', { class: 'field' }, [h('label', { for: id, text: label }), h('div', { class: 'color-input' }, [picker, text])]);
    }
    function rangeField(label, key, min, max, step, def, unit) {
      var id = nextId('r'), val = design[key] == null ? def : design[key];
      var out = h('output', { for: id, text: val + (unit || '') });
      var inp = h('input', { type: 'range', id: id, min: min, max: max, step: step, value: val });
      inp.addEventListener('input', function () { out.textContent = inp.value + (unit || ''); design[key] = Number(inp.value); saveDesign(); });
      return h('div', { class: 'field' }, [h('label', { for: id, text: label }), h('div', { class: 'range' }, [inp, out])]);
    }
    function fileButton(label, accept, kind, onDone, current) {
      var file = h('input', { type: 'file', accept: accept, class: 'sr-only', 'aria-label': label });
      file.addEventListener('change', function () {
        if (!file.files[0]) return;
        upload(file.files[0], kind).then(function (fn) { onDone(fn); }).catch(function () {});
        file.value = '';
      });
      return h('div', { class: 'file-row' }, [h('button', { type: 'button', class: 'btn btn--sm', onclick: function () { file.click(); } }, [ico('upload'), current ? 'Replace' : label]), file,
        current ? h('button', { type: 'button', class: 'btn btn--ghost btn--sm', onclick: function () { onDone(''); } }, ['Remove']) : null,
        current ? h('span', { class: 'pill pill--ok', text: 'Uploaded' }) : null]);
    }

    // ---- Theme gallery with live previews of the user's own page
    var themeBox = h('div', { class: 'thm-mini', role: 'radiogroup', 'aria-label': 'Theme' });
    function scaleThumbs() { themeBox.querySelectorAll('.thm__frame').forEach(function (f) { var w = f.clientWidth || 150; f.firstChild.style.transform = 'scale(' + (w / 390) + ')'; }); }
    S.themes.forEach(function (t) {
      var on = p.theme === t.key;
      var fr = h('iframe', { tabindex: '-1', 'aria-hidden': 'true', title: '', loading: 'lazy', 'data-src': S.urls.preview + '?theme=' + t.key + '&t=' + (design._v || 0) });
      var btn = h('button', { type: 'button', class: 'theme-card' + (on ? ' is-on' : ''), role: 'radio', 'aria-checked': String(on), onclick: function () {
        saveProfile({ theme: t.key }).then(function () { S.profile.theme = t.key; render(); });
      } }, [h('span', { class: 'thm__frame' }, [fr]), h('span', { class: 'theme-card__meta' }, [h('strong', { text: t.name }), h('span', { text: t.tagline })]), h('span', { class: 'theme-card__check' }, [ico('check')])]);
      themeBox.appendChild(btn);
    });
    sec('Theme', [themeBox], 'Previews show your own content in each theme.');
    setTimeout(function () {
      scaleThumbs();
      var frames = themeBox.querySelectorAll('iframe');
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.src = e.target.getAttribute('data-src'); io.unobserve(e.target); } }); }, { root: panel.parentElement, rootMargin: '200px' });
        frames.forEach(function (f) { io.observe(f); });
      } else frames.forEach(function (f) { f.src = f.getAttribute('data-src'); });
    }, 0);

    // ---- Layout
    sec('Layout', [
      choiceRow('Layout', 'layout', Object.keys(S.layouts).map(function (k) { return [k, S.layouts[k]]; }), 'stack', true),
      h('p', { class: 'help', text: 'Grid and bento put links side by side. In bento, give each block a size in its settings.' }),
      h('div', { class: 'field' }, [h('span', { class: 'label', text: 'Spacing' }), choiceRow('Spacing', 'gap', [['tight', 'Tight'], ['normal', 'Normal'], ['relaxed', 'Relaxed'], ['airy', 'Airy']], 'normal')]),
      h('div', { class: 'field' }, [h('span', { class: 'label', text: 'Page width' }), choiceRow('Page width', 'width', [['narrow', 'Narrow'], ['normal', 'Normal'], ['wide', 'Wide']], 'normal')])
    ]);

    // ---- Background
    var bgSec = sec('Background', []);
    function drawBg() {
      bgSec.innerHTML = ''; bgSec.appendChild(h('h3', { text: 'Background' }));
      var types = [['theme', 'Theme'], ['solid', 'Colour'], ['gradient', 'Gradient'], ['image', 'Image'], ['animated', 'Animated'], ['video', 'Video']];
      var seg = h('div', { class: 'choice', role: 'group', 'aria-label': 'Background type' });
      types.forEach(function (o) {
        seg.appendChild(h('button', { type: 'button', 'aria-pressed': String(design.bg_type === o[0]), onclick: function () {
          design.bg_type = o[0];
          if ((o[0] === 'solid' || o[0] === 'gradient') && !design.bg) design.bg = '#1E1B4B';
          if (o[0] === 'gradient' && !design.bg2) design.bg2 = '#0F766E';
          if (o[0] === 'animated' && !design.bg_anim) design.bg_anim = 'aurora';
          drawBg(); if ((o[0] !== 'image' || design.bg_image) && (o[0] !== 'video' || design.bg_video)) saveDesign();
        } }, [o[1]]));
      });
      bgSec.appendChild(seg);
      var t = design.bg_type;
      if (t === 'solid' || t === 'gradient') {
        var row = h('div', { class: 'grid-2', style: 'gap:10px' }, [colorField(t === 'solid' ? 'Colour' : 'From', 'bg')]);
        if (t === 'gradient') {
          row.appendChild(colorField('To', 'bg2'));
          bgSec.appendChild(row);
          bgSec.appendChild(rangeField('Angle', 'bg_angle', 0, 360, 5, 160, '°'));
        } else bgSec.appendChild(row);
      }
      if (t === 'animated') {
        var anims = h('div', { class: 'choice', role: 'group', 'aria-label': 'Animation' });
        Object.keys(S.bgAnims).forEach(function (k) {
          anims.appendChild(h('button', { type: 'button', 'aria-pressed': String((design.bg_anim || 'aurora') === k), onclick: function () {
            design.bg_anim = k; anims.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', String(x.textContent === S.bgAnims[k])); }); saveDesign();
          } }, [S.bgAnims[k]]));
        });
        bgSec.appendChild(anims);
        bgSec.appendChild(h('div', { class: 'grid-2', style: 'gap:10px' }, [colorField('Base colour', 'bg', (S.themes.find(function (x) { return x.key === p.theme; }) || S.themes[0]).bg), colorField('Second colour', 'bg2')]));
        bgSec.appendChild(h('p', { class: 'help', text: 'Colours blend with your accent. Motion stops automatically for visitors who prefer reduced motion.' }));
      }
      if (t === 'image') {
        bgSec.appendChild(imageField({ label: 'Background image' }, design.bg_image, function (v) { design.bg_image = v; if (!v) design.bg_type = 'theme'; saveDesign(); drawBg(); }));
        bgSec.appendChild(rangeField('Soften for readability', 'bg_dim', 0, 80, 5, 35, '%'));
      }
      if (t === 'video') {
        bgSec.appendChild(fileButton('Upload video', 'video/mp4,video/webm', 'video', function (fn) { design.bg_video = fn; if (!fn) design.bg_type = 'theme'; saveDesign(); drawBg(); }, design.bg_video));
        bgSec.appendChild(h('p', { class: 'help', text: 'MP4 (H.264) or WebM, under 12 MB. Loops silently. Keep it short and dark for readable text; it is replaced by your colour when visitors prefer reduced motion.' }));
        bgSec.appendChild(rangeField('Darken for readability', 'bg_dim', 0, 80, 5, 35, '%'));
      }
    }
    drawBg();

    // ---- Colours
    var theme = S.themes.find(function (t) { return t.key === p.theme; }) || S.themes[0];
    sec('Colours', [
      h('div', { class: 'grid-2', style: 'gap:10px' }, [colorField('Text', 'text', theme.text), colorField('Accent', 'accent', theme.accent), colorField('Button', 'btn_bg', theme.btn_bg), colorField('Button text', 'btn_text', theme.btn_text)]),
      h('p', { class: 'help', text: 'Leave a colour empty to use the theme’s. Check contrast so everyone can read your page.' })
    ]);

    // ---- Typography
    var fonts = {}; Object.keys(S.fonts).forEach(function (k) { if (k !== 'custom' || design.font_custom) fonts[k] = k === 'custom' ? 'Your uploaded font' : S.fonts[k]; });
    var fontSec = sec('Typography', [
      h('div', { class: 'grid-2', style: 'gap:10px' }, [selectFrom('Headings', 'font_heading', fonts, '', S.fonts[theme.heading] || theme.heading), selectFrom('Body', 'font_body', fonts, '', theme.body)]),
      rangeField('Text size', 'font_scale', 90, 125, 5, 100, '%'),
      fileButton('Upload your own font (.woff2)', '.woff2,font/woff2', 'font', function (fn) {
        if (fn) { design.font_custom = fn; design.font_heading = design.font_heading || 'custom'; } else { delete design.font_custom; if (design.font_heading === 'custom') delete design.font_heading; if (design.font_body === 'custom') delete design.font_body; }
        saveDesign(); setTimeout(render, 400);
      }, design.font_custom),
      h('p', { class: 'help', text: 'Only upload fonts you have the licence to publish on the web.' })
    ]);

    // ---- Buttons & borders
    sec('Buttons & borders', [
      selectFrom('Button style', 'button', S.buttonStyles, '', S.buttonStyles[theme.button]),
      h('div', { class: 'field' }, [h('span', { class: 'label', text: 'Corners' }), choiceRow('Corners', 'radius', [['theme', 'Theme'], ['square', 'Square'], ['rounded', 'Rounded'], ['pill', 'Pill']], 'theme')]),
      h('div', { class: 'field' }, [h('span', { class: 'label', text: 'Border' }), choiceRow('Border', 'border', [['theme', 'Theme'], ['none', 'None'], ['thin', 'Thin'], ['thick', 'Thick']], 'theme')]),
      h('div', { class: 'field' }, [h('span', { class: 'label', text: 'Alignment' }), choiceRow('Alignment', 'align', [['', 'Theme'], ['center', 'Centre'], ['left', 'Left']], '')]),
      h('div', { class: 'field' }, [h('span', { class: 'label', text: 'Photo shape' }), choiceRow('Photo shape', 'avatar', [['', 'Theme'], ['circle', 'Circle'], ['squircle', 'Soft'], ['square', 'Square'], ['hidden', 'Hide']], '')])
    ]);

    // ---- Motion
    var anim = h('input', { type: 'checkbox', id: nextId('a') }); anim.checked = design.animations !== false;
    anim.addEventListener('change', function () { design.animations = anim.checked; saveDesign(); });
    sec('Motion', [
      selectFrom('Link animation', 'link_anim', S.linkAnims, '', 'None'),
      selectFrom('Entrance', 'entrance', S.entrances, '', 'Rise'),
      h('label', { class: 'switch', for: anim.id }, [anim, h('span', { class: 'switch__track' }), h('span', { text: 'Entrance animations' })]),
      h('p', { class: 'help', text: 'Per-block animations are in each block’s settings. All motion respects visitors’ reduced-motion setting.' })
    ]);

    wrap.appendChild(h('button', { type: 'button', class: 'btn btn--ghost btn--sm', style: 'margin-top:8px', onclick: function () {
      saveProfile({ design: { bg_type: 'theme' } }).then(function () { S.profile.design = { bg_type: 'theme' }; render(); });
    } }, ['Reset all customisations']));
    return wrap;
  }

  // ---------------------------------------------------------------- page settings
  function renderPage() {
    var p = S.profile;
    var wrap = h('div', { class: 'stack' });
    var errors = {};
    wrap.appendChild(h('h2', { text: 'Page' }));
    var pub = h('input', { type: 'checkbox', id: nextId('pub') }); pub.checked = p.is_published;
    pub.addEventListener('change', function () { saveProfile({ is_published: pub.checked }).then(function () { window.ovlToast(pub.checked ? 'Your page is live' : 'Your page is hidden'); }); });
    wrap.appendChild(h('label', { class: 'switch', for: pub.id }, [pub, h('span', { class: 'switch__track' }), h('span', { text: 'Published — anyone with the link can see it' })]));

    var slugId = nextId('slug');
    var slug = h('input', { id: slugId, class: 'input', value: p.slug, maxlength: 64, autocapitalize: 'off', spellcheck: 'false' });
    var slugErr = h('span', { class: 'error' });
    slug.addEventListener('change', function () {
      slugErr.textContent = '';
      saveProfile({ slug: slug.value.trim().toLowerCase() }, true).then(function () { window.ovlToast('URL updated'); }).catch(function (e) { slugErr.textContent = (e.fields && e.fields.slug) || e.message; slug.value = S.profile.slug; });
    });
    wrap.appendChild(h('div', { class: 'field' }, [h('label', { for: slugId, text: 'Page URL' }), h('div', { class: 'input-group' }, [h('span', { class: 'prefix', text: S.urls.base.replace(/^https?:\/\//, '') }), slug]), slugErr]));

    var qr = h('button', { type: 'button', class: 'btn', onclick: openQr }, [ico('qr'), 'QR code']);
    var share = h('button', { type: 'button', class: 'btn', 'data-copy': S.urls.public }, [ico('copy'), 'Copy link']);
    var exp = h('a', { class: 'btn', href: location.pathname + '/export' }, [ico('download'), 'Export']);
    wrap.appendChild(h('div', { class: 'row' }, [qr, share, exp]));

    wrap.appendChild(h('hr'));
    wrap.appendChild(h('h2', { text: 'Search & sharing' }));
    var seo = { seo_title: p.seo_title || '', seo_description: p.seo_description || '' };
    var saveSeo = debounceSave(function () { saveProfile(seo).catch(function () {}); }, 650);
    wrap.appendChild(fieldEl({ type: 'text', label: 'Page title', max: 120, placeholder: p.title, help: 'Shown in browser tabs, search results and link previews.' }, seo.seo_title, function (v) { seo.seo_title = v; saveSeo(); }, errors, 'seo_title'));
    wrap.appendChild(fieldEl({ type: 'textarea', label: 'Description', max: 300, placeholder: 'Defaults to your bio' }, seo.seo_description, function (v) { seo.seo_description = v; saveSeo(); }, errors, 'seo_description'));
    wrap.appendChild(imageField({ label: 'Social sharing image (1200×630 works best)' }, p.og_image_file, function (v) { saveProfile({ og_image: v || null }); }));
    var ni = h('input', { type: 'checkbox', id: nextId('ni') }); ni.checked = p.noindex;
    ni.addEventListener('change', function () { saveProfile({ noindex: ni.checked }); });
    wrap.appendChild(h('label', { class: 'switch', for: ni.id }, [ni, h('span', { class: 'switch__track' }), h('span', { text: 'Ask search engines not to index this page' })]));
    if (S.canHideBranding) {
      var hb = h('input', { type: 'checkbox', id: nextId('hb') }); hb.checked = p.hide_branding;
      hb.addEventListener('change', function () { saveProfile({ hide_branding: hb.checked }); });
      wrap.appendChild(h('label', { class: 'switch', for: hb.id }, [hb, h('span', { class: 'switch__track' }), h('span', { text: 'Hide the footer credit' })]));
    }
    wrap.appendChild(h('hr'));
    var base = location.pathname;
    wrap.appendChild(h('div', { class: 'stack-sm' }, [
      h('a', { class: 'btn btn--subtle', href: base + '/analytics' }, [ico('chart'), 'Analytics']),
      h('a', { class: 'btn btn--subtle', href: base + '/audience' }, [ico('inbox'), 'Subscribers']),
      h('a', { class: 'btn btn--subtle', href: base + '/settings' }, [ico('globe'), 'Custom domain, verification & delete'])
    ]));
    return wrap;
  }

  // ---------------------------------------------------------------- QR
  var qrDlg = document.getElementById('qr-dialog');
  function openQr() {
    if (!window.qrcode) { window.ovlToast('QR library failed to load', 'error'); return; }
    var body = qrDlg.querySelector('.modal__body');
    body.innerHTML = '';
    var fg = '#111111', bg = '#FFFFFF';
    var box = h('div', { class: 'qr-box' });
    function svgString() {
      var q = window.qrcode(0, 'M'); q.addData(S.urls.public); q.make();
      var n = q.getModuleCount(), m = 4, size = n + m * 2, d = '';
      for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (q.isDark(r, c)) d += 'M' + (c + m) + ' ' + (r + m) + 'h1v1h-1z';
      return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="crispEdges" role="img" aria-label="QR code for ' + S.urls.public.replace(/[<>"&]/g, '') + '"><rect width="100%" height="100%" fill="' + bg + '"/><path fill="' + fg + '" d="' + d + '"/></svg>';
    }
    function paint() { box.innerHTML = svgString(); box.style.background = bg; }
    paint();
    var fgIn = h('input', { type: 'color', value: fg, 'aria-label': 'Code colour' });
    var bgIn = h('input', { type: 'color', value: bg, 'aria-label': 'Background colour' });
    fgIn.addEventListener('input', function () { fg = fgIn.value; paint(); });
    bgIn.addEventListener('input', function () { bg = bgIn.value; paint(); });
    function dl(name, href) { var a = h('a', { href: href, download: name }); document.body.appendChild(a); a.click(); a.remove(); }
    body.appendChild(box);
    body.appendChild(h('p', { class: 'help', style: 'text-align:center;margin:10px 0', text: S.urls.public }));
    body.appendChild(h('div', { class: 'row', style: 'justify-content:center' }, [
      h('label', { class: 'row small' }, [fgIn, 'Code']), h('label', { class: 'row small' }, [bgIn, 'Background']),
      h('button', { type: 'button', class: 'btn btn--sm', onclick: function () { dl('ovilink-' + S.profile.slug + '.svg', 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgString())); } }, [ico('download'), 'SVG']),
      h('button', { type: 'button', class: 'btn btn--sm btn--primary', onclick: function () {
        var img = new Image();
        img.onload = function () {
          var cv = document.createElement('canvas'); cv.width = cv.height = 1200;
          var ctx = cv.getContext('2d'); ctx.imageSmoothingEnabled = false; ctx.drawImage(img, 0, 0, 1200, 1200);
          dl('ovilink-' + S.profile.slug + '.png', cv.toDataURL('image/png'));
        };
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgString());
      } }, [ico('download'), 'PNG'])
    ]));
    qrDlg.showModal();
  }
  root.querySelectorAll('[data-open-qr]').forEach(function (b) { b.addEventListener('click', openQr); });
  document.querySelectorAll('dialog [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });

  // Keyboard: "n" opens the add-block sheet when focus isn't in a field.
  document.addEventListener('keydown', function (e) {
    if (e.key === 'n' && !e.metaKey && !e.ctrlKey && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) && !document.querySelector('dialog[open]')) { e.preventDefault(); openAdd(); }
  });


  // ---------------------------------------------------------------- shell: publish, menu, bottom nav
  var pubBtn = root.querySelector('[data-publish]');
  paintPublish();
  setSave('ok', S.profile.is_published ? 'All changes saved · live' : 'All changes saved · draft');
  if (pubBtn) pubBtn.addEventListener('click', function () {
    var next = !S.profile.is_published;
    pubBtn.classList.add('is-busy');
    saveProfile({ is_published: next }, true).then(function () {
      window.ovlToast(next ? 'Published — your page is live' : 'Unpublished — your page is now a draft');
    }).catch(function (e) { window.ovlToast((e.fields && Object.values(e.fields)[0]) || e.message, 'error'); })
      .then(function () { pubBtn.classList.remove('is-busy'); paintPublish(); setSave('ok'); if (view.tab === 'page') render(); });
  });
  var menu = root.querySelector('[data-menu]');
  if (menu) {
    document.addEventListener('click', function (e) { if (menu.open && !menu.contains(e.target)) menu.open = false; });
    menu.addEventListener('click', function (e) { if (e.target.closest('.menu__list button, .menu__list a')) setTimeout(function () { menu.open = false; }, 0); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') menu.open = false; });
    var dup = menu.querySelector('[data-duplicate]');
    if (dup) dup.addEventListener('click', function () {
      api('POST', '/profiles/' + S.profile.id + '/duplicate').then(function (r) { window.ovlToast('Duplicated — opening the copy'); location.href = r.data.edit_url; })
        .catch(function (e) { window.ovlToast(e.message, 'error'); });
    });
  }
  root.querySelectorAll('[data-nav-tab]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-nav-tab');
      if (t === 'preview') { root.classList.add('show-preview'); refreshPreview(); render(); return; }
      root.classList.remove('show-preview'); view.tab = t; view.selected = null; view.draft = null;
      history.replaceState(null, '', '?tab=' + t); render();
    });
  });

  render();
  refreshPreview();
  if (root.getAttribute('data-welcome') === '1' && !S.blocks.length) setTimeout(openAdd, 400);
})();
