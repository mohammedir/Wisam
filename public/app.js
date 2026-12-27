(() => {
  const base = document.currentScript.src.replace(/app\.js.*$/, ''); // يعمل من جذر النطاق أو من مجلد فرعي
  const all = (s, r = document) => [...r.querySelectorAll(s)];
  // عناوين الأعمدة داخل الجداول على الجوال
  all('table.stack').forEach(t => { const h = all('thead th', t).map(x => x.textContent); all('tbody tr', t).forEach(r => [...r.cells].forEach((c, i) => { if (c.colSpan === 1) c.dataset.l = h[i] || ''; })); });
  const nav = document.getElementById('nav'), menus = all('[data-menu]');
  menus.forEach(m => m.addEventListener('click', () => { const o = nav.classList.toggle('open'); menus.forEach(x => x.setAttribute('aria-expanded', o)); if (o) scrollTo(0, 0); }));
  // تكبير الخط، ويُحفظ الاختيار على الجهاز
  const big = v => v === undefined ? document.body.classList.toggle('big') : document.body.classList.toggle('big', v);
  try { big(localStorage.getItem('big') === '1'); } catch {}
  all('[data-zoom]').forEach(z => { const t = () => z.textContent = document.body.classList.contains('big') ? 'الخط العادي' : 'تكبير الخط'; t(); z.addEventListener('click', () => { const v = big(); try { localStorage.setItem('big', v ? '1' : '0'); } catch {} t(); }); });
  all('[data-print]').forEach(b => b.addEventListener('click', () => print()));
  all('form[data-auto]').forEach(f => f.addEventListener('change', () => f.submit()));
  // تأكيد العمليات الحساسة ومنع الإرسال المزدوج
  const ask = document.getElementById('ask');
  document.addEventListener('submit', e => {
    const f = e.target;
    if (f.dataset.confirm && !f.dataset.sure) {
      e.preventDefault();
      ask.querySelector('p').textContent = f.dataset.confirm;
      ask.onclick = x => { const v = x.target.value; if (!v) return; ask.close(); if (v === 'yes') { f.dataset.sure = 1; f.requestSubmit(); } };
      return ask.showModal();
    }
    if (f.method === 'post' && !('download' in f.dataset)) setTimeout(() => all('button', f).forEach(b => b.disabled = true));
  });
  // قائمة اختيار مع بحث بالكتابة، تتجاهل الهمزات والتشكيل
  const plain = s => s.replace(/[\u064B-\u0652\u0640\u2066\u2069]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').toLowerCase();
  all('select[data-search]').forEach((s, n) => {
    const box = document.createElement('div'), inp = document.createElement('input'), ul = document.createElement('ul');
    const items = [...s.options].filter(o => o.value).map(o => ({ v: o.value, t: o.textContent.trim(), k: plain(o.textContent) }));
    let at = -1, shown = [];
    box.className = 'combo'; ul.id = 'combo' + n; ul.hidden = true; ul.setAttribute('role', 'listbox');
    Object.assign(inp, { type: 'text', placeholder: s.dataset.search, autocomplete: 'off', required: s.required });
    inp.setAttribute('role', 'combobox'); inp.setAttribute('aria-expanded', 'false'); inp.setAttribute('aria-controls', ul.id);
    inp.setAttribute('aria-label', s.closest('label')?.querySelector('span')?.firstChild.textContent.trim() || s.dataset.search);
    s.required = false; s.hidden = true; s.before(box); box.append(inp, ul);
    const sync = () => { inp.value = s.value ? s.selectedOptions[0].textContent.trim() : ''; inp.setCustomValidity(''); };
    const close = () => { ul.hidden = true; at = -1; inp.setAttribute('aria-expanded', 'false'); };
    const pick = i => { s.value = i.v; sync(); close(); s.dispatchEvent(new Event('change', { bubbles: true })); };
    const show = q => {
      shown = items.filter(i => plain(q).split(' ').every(w => i.k.includes(w))).slice(0, 60); at = -1;
      ul.replaceChildren(...shown.map(i => { const li = document.createElement('li'); li.textContent = i.t; li.setAttribute('role', 'option'); li.onmousedown = e => { e.preventDefault(); pick(i); }; li.onclick = e => e.preventDefault(); return li; }));
      if (!shown.length) { const li = document.createElement('li'); li.className = 'none'; li.textContent = 'لا يوجد اسم مطابق'; ul.append(li); }
      ul.hidden = false; inp.setAttribute('aria-expanded', 'true');
    };
    inp.addEventListener('focus', () => { inp.select(); show(''); });
    inp.addEventListener('input', () => { s.value = ''; inp.setCustomValidity(inp.value ? 'اختر من القائمة' : ''); show(inp.value); });
    inp.addEventListener('blur', close);
    inp.addEventListener('keydown', e => {
      if (e.key === 'Escape') return close();
      if (e.key === 'Enter' && !ul.hidden && (at >= 0 || (!s.value && shown.length === 1))) { e.preventDefault(); return pick(shown[Math.max(at, 0)]); }
      if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
      e.preventDefault(); if (ul.hidden) show('');
      at = (at + (e.key === 'ArrowDown' ? 1 : -1) + shown.length) % (shown.length || 1);
      [...ul.children].forEach((l, i) => { l.classList.toggle('on', i === at); if (i === at) l.scrollIntoView({ block: 'nearest' }); });
    });
    sync();
  });
  // تغيير بداية الحصة ينقل نهايتها بالمدة نفسها
  const from = document.getElementById('starts_at'), to = document.getElementById('ends_at'), min = t => t.split(':')[0] * 60 + +t.split(':')[1];
  if (from && to) {
    let was = min(from.value);
    from.addEventListener('change', () => { const e = min(to.value) + min(from.value) - was; was = min(from.value); const v = String(Math.floor(e / 60)).padStart(2, '0') + ':' + String(e % 60).padStart(2, '0'); if ([...to.options].some(o => o.value === v)) to.value = v; });
  }
  addEventListener('pageshow', e => { if (e.persisted) all('form button').forEach(b => b.disabled = false); });
  all('[data-toggle]').forEach(c => c.addEventListener('change', () => document.getElementById(c.dataset.toggle).hidden = !c.checked));
  // إظهار الحقول بحسب النظام المختار
  all('[data-when]').forEach(el => {
    const [n, v] = el.dataset.when.split('='), s = document.getElementById(n), box = el.closest('label');
    const show = () => box.hidden = !v.split(',').includes(s.value);
    s?.addEventListener('change', show); if (s) show();
  });
  // تعبئة نموذج الحجز بالبديل المقترح
  all('[data-fill]').forEach(b => b.addEventListener('click', () => {
    Object.entries(JSON.parse(b.dataset.fill)).forEach(([k, v]) => { const i = document.getElementById(k); if (k === 'date' && document.querySelector('[name=repeat]')?.checked) return; if (i.options && ![...i.options].some(o => o.value === v)) i.add(new Option(v, v)); i.value = v; });
    all('[data-fill]').forEach(x => x.classList.toggle('main', x === b));
    const go = document.querySelector('#booking .btn.main'); go.scrollIntoView({ block: 'center' }); go.focus({ preventScroll: true });
  }));
  all('[data-preset]').forEach(b => b.addEventListener('click', () => { const p = b.dataset.preset.split(','); all('[name="permissions[]"]').forEach(i => i.checked = p.includes(i.value)); }));
  document.querySelector('[data-balance]')?.addEventListener('change', e => { const b = +e.target.selectedOptions[0].dataset.b; document.getElementById('amount').value = b || ''; });
  // تحديد الطلاب للتصدير، ويبقى التحديد عند الانتقال بين الصفحات والبحث
  const sheet = document.getElementById('export');
  if (sheet) {
    let ids = new Set(); try { ids = new Set(JSON.parse(sessionStorage.getItem('picked') || '[]')); } catch {}
    const bar = document.querySelector('.picked'), picks = all('.pick'), every = document.getElementById('pick-all'), scope = v => sheet.querySelector(`[name=scope][value=${v}]`), boxes = all('[name="columns[]"]', sheet), err = sheet.querySelector('.err');
    const draw = () => {
      picks.forEach(p => p.checked = ids.has(p.value));
      if (every) every.checked = picks.length > 0 && picks.every(p => p.checked);
      bar.hidden = !ids.size; bar.querySelector('b').textContent = 'محدد: ' + ids.size + ' طالب';
      sheet.querySelector('output').textContent = ids.size; sheet.querySelector('[name=ids]').value = [...ids].join(','); scope('selected').disabled = !ids.size;
      if (!ids.size) scope('all').checked = true;
      try { sessionStorage.setItem('picked', JSON.stringify([...ids])); } catch {}
    };
    const put = (p, on) => on ? ids.add(p.value) : ids.delete(p.value);
    picks.forEach(p => p.addEventListener('change', () => { put(p, p.checked); draw(); }));
    every?.addEventListener('change', () => { picks.forEach(p => put(p, every.checked)); draw(); });
    document.getElementById('pick-none').addEventListener('click', () => { ids.clear(); draw(); });
    try { const c = JSON.parse(localStorage.getItem('columns')); if (c?.length) boxes.forEach(b => b.checked = c.includes(b.value)); } catch {}
    all('[data-open=export]').forEach(b => b.addEventListener('click', () => { err.textContent = ''; scope(ids.size ? 'selected' : 'all').checked = true; sheet.showModal(); }));
    all('[data-all]', sheet).forEach(b => b.addEventListener('click', () => boxes.forEach(x => x.checked = b.dataset.all === '1')));
    sheet.querySelector('[data-close]').addEventListener('click', () => sheet.close());
    sheet.querySelector('form').addEventListener('submit', e => {
      const c = boxes.filter(b => b.checked).map(b => b.value);
      if (!c.length) { e.preventDefault(); err.textContent = 'اختر معلومة واحدة على الأقل.'; return; }
      try { localStorage.setItem('columns', JSON.stringify(c)); } catch {}
      setTimeout(() => sheet.close(), 300);
    });
    draw();
  }
  // صفحة تصدير التقارير
  const rep = document.getElementById('reports');
  if (rep) {
    const days = all('[data-period]', rep), mark = () => days.forEach(b => b.classList.toggle('on', b.dataset.period === rep.from.value + ',' + rep.to.value));
    days.forEach(b => b.addEventListener('click', () => { [rep.from.value, rep.to.value] = b.dataset.period.split(','); mark(); }));
    const parts = document.getElementById('parts'), show = () => parts.hidden = rep.preset.value !== 'custom';
    rep.addEventListener('change', () => { mark(); show(); }); show();
  }
  // التثبيت كتطبيق
  if ('serviceWorker' in navigator) navigator.serviceWorker.register(base + 'sw.js');
  let promptEvent; const ins = document.getElementById('install');
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); promptEvent = e; if (ins) ins.hidden = false; });
  ins?.addEventListener('click', async () => { promptEvent?.prompt(); await promptEvent?.userChoice; ins.hidden = true; });
})();
