(function () {
  'use strict';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const base = document.querySelector('meta[name="base-url"]')?.content || '';

  window.bolFetch = (url, opts = {}) => fetch(url, {
    credentials: 'same-origin',
    ...opts,
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf, ...(opts.headers || {}) },
  });

  // Mobile sidebar
  const sb = document.getElementById('sidebar'), scrim = document.getElementById('scrim');
  document.getElementById('menuBtn')?.addEventListener('click', () => { sb.classList.toggle('open'); scrim.classList.toggle('open'); });
  scrim?.addEventListener('click', () => { sb.classList.remove('open'); scrim.classList.remove('open'); });

  // Confirm dialogs on destructive forms
  document.addEventListener('submit', (e) => {
    const msg = e.target.dataset?.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // Global search with debounce
  const input = document.getElementById('globalSearch'), box = document.getElementById('searchResults');
  if (input) {
    let timer, seq = 0;
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { box.style.display = 'none'; return; }
      timer = setTimeout(async () => {
        const mine = ++seq;
        try {
          const r = await bolFetch(base + '/search?q=' + encodeURIComponent(q));
          const j = await r.json();
          if (mine !== seq) return;
          box.innerHTML = j.results.length
            ? j.results.map((x) => `<a href="${esc(x.url)}"><div>${esc(x.title)}</div><small>${esc(x.type)} · ${esc(x.sub)}</small></a>`).join('')
            : `<div class="p-3 text-muted">${esc(input.dataset.empty || 'No results')}</div>`;
          box.style.display = 'block';
        } catch (_) { box.style.display = 'none'; }
      }, 220);
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('.search-wrap')) box.style.display = 'none'; });
    document.addEventListener('keydown', (e) => { if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); input.focus(); } });
  }

  // Notifications
  document.getElementById('markRead')?.addEventListener('click', async () => {
    await bolFetch(base + '/notifications/read', { method: 'POST' });
    document.getElementById('notifBadge')?.remove();
    document.getElementById('notifList').innerHTML = '';
  });

  // AJAX list filtering (filters + pagination without full reloads)
  document.querySelectorAll('[data-ajax-list]').forEach((wrap) => {
    const form = wrap.querySelector('form[data-filter]'), target = wrap.querySelector('[data-list-target]');
    const load = async (url, push = true) => {
      target.classList.add('loading');
      try {
        const r = await bolFetch(url);
        target.innerHTML = await r.text();
        if (push) history.replaceState(null, '', url);
      } finally { target.classList.remove('loading'); }
    };
    const build = (page) => {
      const p = new URLSearchParams(new FormData(form));
      [...p.keys()].forEach((k) => { if (!p.get(k)) p.delete(k); });
      if (page) p.set('page', page);
      return form.action + (p.toString() ? '?' + p.toString() : '');
    };
    let t;
    form.addEventListener('input', (e) => { clearTimeout(t); t = setTimeout(() => load(build()), e.target.type === 'search' ? 300 : 0); });
    form.addEventListener('submit', (e) => { e.preventDefault(); load(build()); });
    form.querySelector('[data-reset]')?.addEventListener('click', () => { form.reset(); [...form.elements].forEach((el) => { if (el.name) el.value = ''; }); load(build()); });
    target.addEventListener('click', (e) => {
      const a = e.target.closest('a[data-page],a[data-sort]');
      if (!a) return;
      e.preventDefault();
      if (a.dataset.sort) { form.querySelector('[name=sort]').value = a.dataset.sort; form.querySelector('[name=dir]').value = a.dataset.dir; load(build()); }
      else load(build(a.dataset.page));
    });
  });

  // Show/hide fields based on a select value
  document.querySelectorAll('[data-toggle-by]').forEach((el) => {
    const src = document.querySelector(el.dataset.toggleBy);
    const apply = () => { const on = el.dataset.toggleValues.split(',').includes(src.value); el.hidden = !on; el.querySelectorAll('input,select').forEach((i) => (i.disabled = !on)); };
    src.addEventListener('change', apply); apply();
  });

  // Reveal password (audited server side)
  document.querySelectorAll('[data-reveal]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const out = document.getElementById(btn.dataset.target);
      if (out.dataset.shown === '1') { out.textContent = '••••••••••'; out.dataset.shown = '0'; btn.textContent = btn.dataset.labelShow; return; }
      const r = await bolFetch(btn.dataset.reveal, { method: 'POST' });
      const j = await r.json();
      if (j.ok) { out.textContent = j.password; out.dataset.shown = '1'; btn.textContent = btn.dataset.labelHide; setTimeout(() => { out.textContent = '••••••••••'; out.dataset.shown = '0'; btn.textContent = btn.dataset.labelShow; }, 30000); }
    });
  });

  // Customer picker (billing forms)
  document.querySelectorAll('[data-customer-picker]').forEach((wrap) => {
    const hidden = wrap.querySelector('input[type=hidden]'), input = wrap.querySelector('input[type=search]'), list = wrap.querySelector('.list-group');
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let t, seq = 0;
    input.addEventListener('input', () => {
      hidden.value = ''; clearTimeout(t);
      const q = input.value.trim();
      if (q.length < 2) { list.hidden = true; return; }
      t = setTimeout(async () => {
        const mine = ++seq;
        const r = await bolFetch(wrap.dataset.url + '?q=' + encodeURIComponent(q)); const j = await r.json();
        if (mine !== seq) return;
        list.innerHTML = j.results.map((c) => `<button type="button" class="list-group-item list-group-item-action" data-id="${c.id}" data-label="${esc(c.code + ' · ' + c.name + ' · ' + c.phone)}"><strong>${esc(c.name)}</strong> <small class="text-muted">${esc(c.code)} · ${esc(c.phone)}</small></button>`).join('') || '<div class="list-group-item text-muted">—</div>';
        list.hidden = false;
      }, 220);
    });
    list.addEventListener('click', (e) => {
      const b = e.target.closest('button[data-id]'); if (!b) return;
      hidden.value = b.dataset.id; input.value = b.dataset.label; list.hidden = true;
      wrap.dispatchEvent(new CustomEvent('customer:selected', { detail: { id: b.dataset.id } }));
    });
    document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) list.hidden = true; });
  });

  // Copy-to-clipboard helper
  document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', () => navigator.clipboard?.writeText(document.querySelector(b.dataset.copy).textContent.trim())));

  // Dark mode toggle
  (function () {
    const btn = document.getElementById('themeToggle');
    const icon = btn?.querySelector('i');
    const set = (dark) => {
      document.documentElement.classList.toggle('dark', dark);
      localStorage.setItem('bol-theme', dark ? 'dark' : 'light');
      if (icon) { icon.className = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars'; }
    };
    const saved = localStorage.getItem('bol-theme');
    if (saved) { set(saved === 'dark'); }
    else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) { set(true); }
    btn?.addEventListener('click', () => set(document.documentElement.classList.toggle('dark')));

    // Theme selector buttons (light / dark / system)
    document.querySelectorAll('.theme-select').forEach((b) => {
      b.addEventListener('click', () => {
        const theme = b.dataset.theme;
        document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches));
        localStorage.setItem('bol-theme', theme);
        document.querySelectorAll('.theme-select').forEach((x) => {
          x.classList.remove('btn-primary');
          x.classList.add('btn-outline-secondary');
        });
        b.classList.remove('btn-outline-secondary');
        b.classList.add('btn-primary');
      });
    });
  })();
})();
