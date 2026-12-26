{{-- Smart Map V0.9E.3 - Custom icon library (module). Included by page.blade.php. --}}
<style>
.nst-il{width:min(860px,96vw);max-height:90vh;overflow:auto;border:1px solid #94a3b8;border-radius:10px;padding:0;background:#fff;color:#172033}
.nst-il::backdrop{background:#0f172a66}
.nst-il header{position:sticky;top:0;z-index:2;display:flex;align-items:center;gap:8px;padding:12px 16px;background:#fff;border-bottom:1px solid #e2e8f0}
.nst-il header h3{margin:0;font-size:17px;flex:1}
.nst-il .nst-il-body{padding:12px 16px}
.nst-il .nst-il-tabs button{border:1px solid #cbd5e1;background:#f8fafc;border-radius:5px;padding:4px 10px;margin-right:4px}
.nst-il .nst-il-tabs button[aria-selected=true]{background:#1e40af;color:#fff;border-color:#1e40af}
.nst-il .nst-il-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:8px}
.nst-il .nst-il-card{border:1px solid #cbd5e1;border-radius:8px;padding:8px;font-size:12px;display:flex;flex-direction:column;gap:4px}
.nst-il .nst-il-card img,.nst-il-pick img{width:100%;height:56px;object-fit:contain;background:#334155;border-radius:5px}
.nst-il input,.nst-il select{font-size:12px;padding:3px 5px;border:1px solid #cbd5e1;border-radius:4px;max-width:100%}
.nst-il table{width:100%;font-size:12px;border-collapse:collapse}
.nst-il td,.nst-il th{padding:4px;border-bottom:1px solid #e2e8f0;vertical-align:middle;text-align:left}
.nst-il .nst-il-note{font-size:12px;color:#475569}
.nst-il .nst-il-err{color:#b91c1c;font-size:12px}
.nst-il footer{position:sticky;bottom:0;display:flex;gap:8px;justify-content:flex-end;padding:10px 16px;background:#fff;border-top:1px solid #e2e8f0}
.nst-il-picksec{margin-top:14px}
.nst-il-picksec .nst-il-tools{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin:6px 0}
.nst-il-pick{white-space:normal;padding:8px}
</style>
<script>
/* Pure module: no access to map internals except through ctx callbacks. */
function NSTIconLibrary(ctx) {
  'use strict';
  const LIMITS = { icons: 60, iconBytes: 49152, totalBytes: 614400, dim: 256, rules: 100, uploadBytes: 524288 };
  const FIELDS = ['os', 'hardware', 'sysName', 'hostname', 'type'];
  const OPS = ['contains', 'starts', 'equals'];
  const ID_RE = /^[a-z0-9-]{8,64}$/;
  const PRESETS = [
    ['hardware', 'contains', 'NE8000', 'Core Router'],
    ['hardware', 'contains', 'CE6851', 'Core Switch'],
    ['hardware', 'contains', 'S6730', 'Distribution Switch'],
    ['hardware', 'contains', 'S6720', 'Distribution Switch'],
    ['os', 'equals', 'smartax', 'OLT'],
    ['hardware', 'contains', 'CCR', 'MikroTik Router'],
    ['os', 'equals', 'routeros', 'MikroTik Router'],
    ['os', 'starts', 'ios', 'Switch'],
    ['os', 'equals', 'nxos', 'Switch'],
    ['os', 'equals', 'procurve', 'Switch'],
    ['os', 'equals', 'comware', 'Switch'],
    ['os', 'equals', 'arubaos-cx', 'Switch'],
    ['os', 'equals', 'mypoweros', 'Switch'],
  ];
  let lib = normalize(ctx.initial);
  const urls = new Map();

  function newId() {
    const c = globalThis.crypto;
    if (c && c.randomUUID) return c.randomUUID();
    return (Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12)).replace(/[^a-z0-9-]/g, '');
  }
  function text(v, max) { return typeof v === 'string' ? v.replace(/[\u0000-\u001f\u007f]+/g, ' ').trim().slice(0, max) : ''; }
  function b64bytes(b64) { const pad = b64.endsWith('==') ? 2 : b64.endsWith('=') ? 1 : 0; return Math.floor(b64.length * 3 / 4) - pad; }

  /* Mirrors Support/IconLibrary.php::sanitize (the server is the authority; this keeps the UI honest). */
  function normalize(raw) {
    const out = { version: 1, icons: [], rules: [] };
    if (!raw || typeof raw !== 'object') return out;
    const ids = new Set(); let total = 0;
    for (const i of Array.isArray(raw.icons) ? raw.icons : []) {
      if (!i || !ID_RE.test(i.id) || ids.has(i.id) || typeof i.data !== 'string' || !/^[A-Za-z0-9+/]+={0,2}$/.test(i.data)) continue;
      const bytes = b64bytes(i.data);
      if (bytes > LIMITS.iconBytes || out.icons.length >= LIMITS.icons || total + bytes > LIMITS.totalBytes) continue;
      ids.add(i.id); total += bytes;
      out.icons.push({ id: i.id, name: text(i.name, 60) || 'Icon', category: text(i.category, 40) || 'General', data: i.data,
        w: Number(i.w) || 0, h: Number(i.h) || 0, bytes });
    }
    for (const r of Array.isArray(raw.rules) ? raw.rules : []) {
      if (out.rules.length >= LIMITS.rules || !r || !ID_RE.test(r.id) || !FIELDS.includes(r.field) || !OPS.includes(r.op)) continue;
      const value = text(r.value, 80); const target = typeof r.icon === 'string' ? r.icon : '';
      const ok = (target.startsWith('lib:') && ids.has(target.slice(4))) || ctx.builtinTypes.includes(target);
      if (!value || !ok) continue;
      out.rules.push({ id: r.id, field: r.field, op: r.op, value, icon: target, enabled: r.enabled === true });
    }
    return out;
  }
  function stored(l) { /* what is written to settings.smart_icons_v1 */
    return { version: 1, icons: l.icons.map(({ id, name, category, data, w, h }) => ({ id, name, category, data, w, h })),
      rules: l.rules.map(r => ({ ...r })) };
  }

  function get(id) { return lib.icons.find(i => i.id === id) || null; }
  function url(icon) {
    let u = urls.get(icon.id);
    if (!u) {
      const bin = atob(icon.data), arr = new Uint8Array(bin.length);
      for (let k = 0; k < bin.length; k++) arr[k] = bin.charCodeAt(k);
      u = URL.createObjectURL(new Blob([arr], { type: 'image/png' }));
      urls.set(icon.id, u);
    }
    return u;
  }
  function resetUrls() { for (const u of urls.values()) URL.revokeObjectURL(u); urls.clear(); }
  function validRef(v) { return v == null || v === '' || ctx.builtinTypes.includes(v) || (typeof v === 'string' && /^lib:[a-z0-9-]{8,64}$/.test(v)); }
  function manualLib(n) { return typeof n.icon === 'string' && n.icon.startsWith('lib:') ? get(n.icon.slice(4)) : null; }
  /* A manual choice that no longer exists (deleted library icon) behaves as Automatic. */
  function isAutomatic(n) { return !n.icon || (n.icon.startsWith('lib:') && !manualLib(n)); }
  function matches(r, d) {
    const v = String(d[r.field] ?? '').toLowerCase(), p = r.value.toLowerCase();
    return r.op === 'equals' ? v === p : r.op === 'starts' ? v.startsWith(p) : v.includes(p);
  }
  function ruleFor(d, rules = lib.rules) { return rules.find(r => r.enabled && matches(r, d)) || null; }
  function ruleTarget(n) {
    if (!isAutomatic(n)) return null;
    const r = ruleFor(n);
    if (!r) return null;
    if (r.icon.startsWith('lib:')) return get(r.icon.slice(4)) ? r.icon : null;
    return r.icon;
  }
  /* Library icon to draw for n, or null (built-in drawing then applies). */
  function resolveLib(n) {
    const m = manualLib(n); if (m) return m;
    const t = ruleTarget(n);
    return t && t.startsWith('lib:') ? get(t.slice(4)) : null;
  }
  function drawImage(icon, n, g) {
    const a = ctx.shape('g', { transform: `translate(${n.x} ${n.y})`, 'pointer-events': 'none' }, null, g);
    ctx.shape('image', { href: url(icon), x: -44, y: -20, width: 88, height: 40, preserveAspectRatio: 'xMidYMid meet' }, null, a);
  }
  function describe(n) {
    if (!isAutomatic(n)) { const m = manualLib(n); return m ? 'Library: ' + m.name : n.icon; }
    const r = ruleFor(n);
    if (r) { const t = r.icon.startsWith('lib:') ? get(r.icon.slice(4)) : null; return 'Automatic (rule: ' + r.field + ' ' + r.op + ' "' + r.value + '" → ' + (t ? t.name : r.icon) + ')'; }
    return 'Automatic';
  }

  /* ---------- upload: rasterise to PNG in the browser ---------- */
  async function rasterize(file) {
    const okType = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'].includes(file.type) || /\.(png|jpe?g|webp|svg)$/i.test(file.name);
    if (!okType) throw Error('Only PNG, JPEG, WebP or SVG files');
    if (file.size > LIMITS.uploadBytes) throw Error('File larger than 512 KiB');
    /* <img> loads SVG in secure static mode: no scripts, no external resources. */
    const src = URL.createObjectURL(file);
    try {
      const img = new Image();
      await new Promise((res, rej) => { img.onload = res; img.onerror = () => rej(Error('Image could not be decoded')); img.src = src; });
      const w0 = img.naturalWidth || 128, h0 = img.naturalHeight || 128;
      for (const box of [128, 96, 64, 48]) {
        const s = Math.min(1, box / Math.max(w0, h0)), w = Math.max(1, Math.round(w0 * s)), h = Math.max(1, Math.round(h0 * s));
        const c = document.createElement('canvas'); c.width = w; c.height = h;
        const g = c.getContext('2d'); g.drawImage(img, 0, 0, w, h);
        let data;
        try { data = c.toDataURL('image/png').split(',')[1]; } catch (e) { throw Error('Browser blocked reading this image; export it as PNG and retry'); }
        if (b64bytes(data) <= LIMITS.iconBytes) return { data, w, h, bytes: b64bytes(data) };
      }
      throw Error('Image too detailed: over 48 KiB even at 48 px');
    } finally { URL.revokeObjectURL(src); }
  }

  /* ---------- small DOM helpers ---------- */
  function h(tag, attrs = {}, ...kids) {
    const e = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'on') for (const [ev, fn] of Object.entries(v)) e.addEventListener(ev, fn);
      else if (k in e && typeof v !== 'string') e[k] = v; else e.setAttribute(k, v);
    }
    for (const k of kids) if (k != null) e.append(k);
    return e;
  }
  function categories(l = lib) { return [...new Set(l.icons.map(i => i.category))].sort(); }
  function filterBox(onChange, l = lib) {
    const q = h('input', { type: 'search', placeholder: 'Search icons', 'aria-label': 'Search icons' });
    const cat = h('select', { 'aria-label': 'Category' }, new Option('All categories', ''));
    for (const c of categories(l)) cat.add(new Option(c, c));
    const fire = () => onChange(q.value.trim().toLowerCase(), cat.value);
    q.addEventListener('input', fire); cat.addEventListener('change', fire);
    return { el: h('div', { class: 'nst-il-tools' }, q, cat), fire };
  }

  /* ---------- section inside the existing per-device icon picker ---------- */
  function pickerSection(container, n, onPick) {
    const sec = h('div', { class: 'nst-il-picksec' }, h('h4', {}, 'Custom icon library'));
    if (!lib.icons.length) sec.append(h('p', { class: 'nst-il-note' }, 'No custom icons yet.'));
    const grid = h('div', { style: 'display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px' });
    const f = filterBox((q, c) => {
      grid.replaceChildren();
      for (const i of lib.icons) {
        if (c && i.category !== c) continue;
        if (q && !(i.name + ' ' + i.category).toLowerCase().includes(q)) continue;
        const b = h('button', { type: 'button', class: 'btn btn-default nst-il-pick', title: i.category }, h('img', { src: url(i), alt: '' }), i.name);
        if (n.icon === 'lib:' + i.id) b.style.border = '2px solid #2563eb';
        b.onclick = () => onPick('lib:' + i.id);
        grid.append(b);
      }
    });
    if (lib.icons.length) sec.append(f.el, grid);
    sec.append(h('p', { class: 'nst-il-note' }, 'Current: ' + describe(n)));
    const tools = h('div', { class: 'nst-il-tools' });
    tools.append(h('button', { type: 'button', class: 'btn btn-default btn-sm', on: { click: () => onPick('') } }, 'Reset to Automatic'));
    if (ctx.isAdmin() && ctx.isEditing()) tools.append(h('button', { type: 'button', class: 'btn btn-default btn-sm', on: { click: () => { container.close?.(); openManager(); } } }, 'Manage icon library…'));
    sec.append(tools);
    container.append(sec);
    f.fire();
  }

  /* ---------- library manager ---------- */
  function usage(ref) { return ctx.usage(ref); }

  function openManager() {
    if (!ctx.isAdmin() || !ctx.isEditing()) { ctx.msg('Icon library: edit mode and plugin admin required'); return; }
    document.getElementById('nst-icon-library-dialog')?.remove();
    let draft = JSON.parse(JSON.stringify(lib)), tab = 'icons', dirty = false;
    const dlg = h('dialog', { id: 'nst-icon-library-dialog', class: 'nst-il', 'aria-label': 'Icon library' });
    const tabs = h('div', { class: 'nst-il-tabs', role: 'tablist' });
    const body = h('div', { class: 'nst-il-body' });
    const status = h('span', { class: 'nst-il-note', role: 'status' });
    const saveBtn = h('button', { type: 'button', class: 'btn btn-primary btn-sm' }, 'Save library to server');
    const closeBtn = h('button', { type: 'button', class: 'btn btn-default btn-sm' }, 'Close');
    dlg.append(h('header', {}, h('h3', {}, 'Icon library'), tabs), body, h('footer', {}, status, saveBtn, closeBtn));
    const touch = () => { dirty = true; status.textContent = 'Unsaved changes'; };
    const totals = () => { const t = draft.icons.reduce((a, i) => a + i.bytes, 0); return draft.icons.length + '/' + LIMITS.icons + ' icons · ' + (t / 1024).toFixed(1) + '/' + (LIMITS.totalBytes / 1024) + ' KiB'; };

    function drawTabs() {
      tabs.replaceChildren();
      for (const [k, label] of [['icons', 'Icons'], ['rules', 'Automatic rules']]) {
        const b = h('button', { type: 'button', role: 'tab', 'aria-selected': String(tab === k) }, label);
        b.onclick = () => { tab = k; drawTabs(); draw(); };
        tabs.append(b);
      }
    }
    function draw() { body.replaceChildren(); tab === 'icons' ? drawIcons() : drawRules(); }

    function drawIcons() {
      const err = h('div', { class: 'nst-il-err', role: 'alert' });
      const file = h('input', { type: 'file', accept: '.png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml', 'aria-label': 'Icon file' });
      const name = h('input', { type: 'text', placeholder: 'Name (e.g. NE8000 F1A)', maxLength: 60 });
      const cat = h('input', { type: 'text', placeholder: 'Category (e.g. Core Router)', maxLength: 40, list: 'nst-il-cats' });
      const cats = h('datalist', { id: 'nst-il-cats' }); for (const c of categories(draft)) cats.append(new Option(c));
      const preview = h('img', { alt: '', style: 'width:88px;height:40px;object-fit:contain;background:#334155;border-radius:4px;display:none' });
      const add = h('button', { type: 'button', class: 'btn btn-default btn-sm', disabled: true }, 'Add to library');
      let pending = null;
      file.onchange = async () => {
        err.textContent = ''; pending = null; add.disabled = true; preview.style.display = 'none';
        const f = file.files[0]; if (!f) return;
        try {
          pending = await rasterize(f);
          preview.src = 'data:image/png;base64,' + pending.data; preview.style.display = 'inline-block';
          if (!name.value) name.value = f.name.replace(/\.[^.]+$/, '').slice(0, 60);
          add.disabled = false;
          err.textContent = 'Converted to PNG ' + pending.w + '×' + pending.h + ', ' + (pending.bytes / 1024).toFixed(1) + ' KiB';
          err.style.color = '#15803d';
        } catch (e) { err.style.color = ''; err.textContent = e.message; }
      };
      add.onclick = () => {
        if (!pending) return;
        const total = draft.icons.reduce((a, i) => a + i.bytes, 0);
        if (draft.icons.length >= LIMITS.icons) { err.textContent = 'Library full (' + LIMITS.icons + ' icons)'; return; }
        if (total + pending.bytes > LIMITS.totalBytes) { err.textContent = 'Library size limit reached'; return; }
        draft.icons.push({ id: newId(), name: text(name.value, 60) || 'Icon', category: text(cat.value, 40) || 'General', ...pending });
        touch(); draw();
      };
      body.append(
        h('p', { class: 'nst-il-note' }, 'Upload your own or licensed icons only. Every file is converted to PNG (max 128 px, 48 KiB) in this browser before saving; SVG scripts and external links are not kept. ' + totals()),
        h('div', { class: 'nst-il-tools', style: 'display:flex;gap:6px;flex-wrap:wrap;align-items:center' }, file, name, cat, cats, preview, add), err);
      const grid = h('div', { class: 'nst-il-grid' });
      const f = filterBox((q, c) => {
        grid.replaceChildren();
        for (const i of draft.icons) {
          if (c && i.category !== c) continue;
          if (q && !(i.name + ' ' + i.category).toLowerCase().includes(q)) continue;
          const src = i.data ? 'data:image/png;base64,' + i.data : '';
          const nm = h('input', { type: 'text', value: i.name, maxLength: 60, 'aria-label': 'Icon name' });
          nm.onchange = () => { i.name = text(nm.value, 60) || 'Icon'; touch(); };
          const ct = h('input', { type: 'text', value: i.category, maxLength: 40, list: 'nst-il-cats', 'aria-label': 'Icon category' });
          ct.onchange = () => { i.category = text(ct.value, 40) || 'General'; touch(); };
          const u = usage('lib:' + i.id);
          const del = h('button', { type: 'button', class: 'btn btn-danger btn-xs' }, 'Remove');
          del.onclick = () => {
            const ruleCount = draft.rules.filter(r => r.icon === 'lib:' + i.id).length;
            const text1 = 'Remove icon "' + i.name + '" from the library?\n\nManually assigned to ' + u.devices + ' device(s) on ' + u.maps + ' map(s); those devices fall back to Automatic.' + (ruleCount ? '\n' + ruleCount + ' automatic rule(s) using it will also be removed.' : '') + '\n\nNothing changes on the server until you press "Save library to server".';
            if (!confirm(text1)) return;
            draft.icons = draft.icons.filter(x => x !== i);
            draft.rules = draft.rules.filter(r => r.icon !== 'lib:' + i.id);
            touch(); draw();
          };
          grid.append(h('div', { class: 'nst-il-card' }, h('img', { src, alt: '' }), nm, ct,
            h('span', { class: 'nst-il-note' }, i.w + '×' + i.h + ' · ' + (i.bytes / 1024).toFixed(1) + ' KiB · used ' + u.devices), del));
        }
        if (!grid.children.length) grid.append(h('p', { class: 'nst-il-note' }, draft.icons.length ? 'No icons match.' : 'Library is empty.'));
      }, draft);
      body.append(f.el, grid); f.fire();
    }

    function iconSelect(value) {
      const s = h('select', { 'aria-label': 'Icon' });
      const g1 = h('optgroup', { label: 'Built-in' }); for (const t of ctx.builtinTypes) g1.append(new Option(t, t));
      const g2 = h('optgroup', { label: 'Library' }); for (const i of draft.icons) g2.append(new Option(i.name, 'lib:' + i.id));
      s.append(g1, g2); s.value = value; return s;
    }
    function drawRules() {
      const devices = ctx.devices();
      body.append(h('p', { class: 'nst-il-note' }, 'Applies only to devices whose icon is "Automatic". First enabled matching rule wins; manual icon choices always take priority. Match counts use the current LibreNMS inventory, so check them before enabling a rule.'));
      const table = h('table', {}, h('tr', {}, ...['On', 'Field', 'Match', 'Value', 'Icon', 'Devices', ''].map(t => h('th', {}, t))));
      draft.rules.forEach((r, idx) => {
        const on = h('input', { type: 'checkbox', checked: r.enabled, 'aria-label': 'Enabled' }); on.onchange = () => { r.enabled = on.checked; touch(); draw(); };
        const field = h('select', {}); for (const f of FIELDS) field.add(new Option(f, f)); field.value = r.field; field.onchange = () => { r.field = field.value; touch(); draw(); };
        const op = h('select', {}); for (const o of OPS) op.add(new Option(o, o)); op.value = r.op; op.onchange = () => { r.op = op.value; touch(); draw(); };
        const val = h('input', { type: 'text', value: r.value, maxLength: 80, style: 'width:120px' }); val.onchange = () => { r.value = text(val.value, 80); touch(); draw(); };
        const icon = iconSelect(r.icon); icon.onchange = () => { r.icon = icon.value; touch(); };
        const count = r.value ? devices.filter(d => matches(r, d)).length : 0;
        const won = devices.filter(d => ruleFor(d, draft.rules) === r).length;
        const move = (d) => { const j = idx + d; if (j < 0 || j >= draft.rules.length) return; [draft.rules[idx], draft.rules[j]] = [draft.rules[j], draft.rules[idx]]; touch(); draw(); };
        const tools = h('span', {},
          h('button', { type: 'button', class: 'btn btn-default btn-xs', title: 'Move up', on: { click: () => move(-1) } }, '↑'),
          h('button', { type: 'button', class: 'btn btn-default btn-xs', title: 'Move down', on: { click: () => move(1) } }, '↓'),
          h('button', { type: 'button', class: 'btn btn-danger btn-xs', on: { click: () => { if (confirm('Delete this rule?')) { draft.rules.splice(idx, 1); touch(); draw(); } } } }, 'Delete'));
        table.append(h('tr', {}, h('td', {}, on), h('td', {}, field), h('td', {}, op), h('td', {}, val), h('td', {}, icon),
          h('td', { title: 'matching / effective (after earlier rules)' }, count + (r.enabled ? ' / ' + won : '')), h('td', {}, tools)));
      });
      body.append(table);
      const err = h('div', { class: 'nst-il-err' });
      const addRule = h('button', { type: 'button', class: 'btn btn-default btn-sm' }, 'Add rule');
      addRule.onclick = () => { if (draft.rules.length >= LIMITS.rules) { err.textContent = 'Rule limit reached'; return; } draft.rules.push({ id: newId(), field: 'hardware', op: 'contains', value: '', icon: 'Switch', enabled: false }); touch(); draw(); };
      const presets = h('button', { type: 'button', class: 'btn btn-default btn-sm' }, 'Add vendor presets (disabled)');
      presets.onclick = () => {
        let added = 0;
        for (const [field, op, value, icon] of PRESETS) {
          if (draft.rules.length >= LIMITS.rules) break;
          if (draft.rules.some(r => r.field === field && r.op === op && r.value.toLowerCase() === value.toLowerCase())) continue;
          draft.rules.push({ id: newId(), field, op, value, icon, enabled: false }); added++;
        }
        touch(); draw(); status.textContent = added + ' preset rule(s) added, all disabled: check match counts, then enable.';
      };
      body.append(h('div', { class: 'nst-il-tools', style: 'margin-top:8px' }, addRule, presets), err);
    }

    saveBtn.onclick = async () => {
      const bad = draft.rules.find(r => !r.value);
      if (bad) { status.textContent = 'Every rule needs a value'; return; }
      const next = normalize(stored(draft));
      if (next.icons.length !== draft.icons.length || next.rules.length !== draft.rules.length) { status.textContent = 'Some entries are invalid; fix them before saving'; return; }
      saveBtn.disabled = true; status.textContent = 'Saving…';
      try {
        const verified = await ctx.publish(stored(next));
        lib = normalize(verified); resetUrls(); draft = JSON.parse(JSON.stringify(lib)); dirty = false;
        status.textContent = 'Saved and verified on server'; ctx.onChange(); draw();
      } catch (e) { status.textContent = 'Save failed: ' + e.message; } finally { saveBtn.disabled = false; }
    };
    closeBtn.onclick = () => { if (dirty && !confirm('Discard unsaved icon library changes?')) return; dlg.close(); };
    dlg.addEventListener('cancel', e => { if (dirty && !confirm('Discard unsaved icon library changes?')) e.preventDefault(); });
    dlg.addEventListener('close', () => dlg.remove());
    document.body.append(dlg); drawTabs(); draw(); dlg.showModal();
  }

  return { icons: () => lib.icons, get, validRef, isAutomatic, ruleTarget, resolveLib, drawImage, describe, pickerSection, openManager,
    limits: LIMITS, normalize, stored, current: () => stored(lib) };
}
</script>
