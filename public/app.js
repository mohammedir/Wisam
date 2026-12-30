window.wisam = (() => {
  const base = document.currentScript.src.replace(/app\.js.*$/, ''); // يعمل من جذر النطاق أو من مجلد فرعي
  const all = (s, r = document) => [...r.querySelectorAll(s)];
  const nav = document.getElementById('nav'), menus = all('[data-menu]');
  menus.forEach(m => m.addEventListener('click', () => { const o = nav.classList.toggle('open'); menus.forEach(x => x.setAttribute('aria-expanded', o)); if (o) scrollTo(0, 0); }));
  // تكبير الخط، ويُحفظ الاختيار على الجهاز
  const big = v => v === undefined ? document.body.classList.toggle('big') : document.body.classList.toggle('big', v);
  try { big(localStorage.getItem('big') === '1'); } catch {}
  all('[data-zoom]').forEach(z => { const t = () => z.textContent = document.body.classList.contains('big') ? 'الخط العادي' : 'تكبير الخط'; t(); z.addEventListener('click', () => { const v = big(); try { localStorage.setItem('big', v ? '1' : '0'); } catch {} t(); }); });
  document.addEventListener('click', e => { if (e.target.closest('[data-print]')) print(); });
  all('form[data-auto]').forEach(f => f.addEventListener('change', () => f.submit()));
  // تأكيد العمليات الحساسة ومنع الإرسال المزدوج
  const ask = document.getElementById('ask');
  const sure = text => new Promise(yes => { ask.querySelector('p').textContent = text; ask.onclose = () => yes(false); ask.onclick = e => { const v = e.target.value; if (!v) return; ask.onclose = null; ask.close(); yes(v === 'yes'); }; ask.showModal(); });
  document.addEventListener('submit', e => {
    const f = e.target;
    if (f.dataset.confirm && !f.dataset.sure) {
      e.preventDefault();
      return void sure(f.dataset.confirm).then(ok => { if (ok) { f.dataset.sure = 1; f.requestSubmit(); } });
    }
    if (f.method === 'post' && !('download' in f.dataset)) setTimeout(() => all('button', f).forEach(b => b.disabled = true));
  });
  // قائمة اختيار مع بحث بالكتابة، تتجاهل الهمزات والتشكيل
  const plain = s => s.replace(/[\u064B-\u0652\u0640\u2066\u2069]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').toLowerCase();
  const daysText = n => n === 1 ? 'يوم واحد' : n === 2 ? 'يومين' : n % 100 >= 3 && n % 100 <= 10 ? n + ' أيام' : n + ' يوماً';
  /** تجهيز الجداول والقوائم والحقول داخل جزء من الصفحة */
  const enhance = root => {
    // عناوين الأعمدة داخل الجداول على الجوال
    all('table.stack', root).forEach(t => { const h = all('thead th', t).map(x => x.textContent); all('tbody tr', t).forEach(r => [...r.cells].forEach((c, i) => { if (c.colSpan === 1) c.dataset.l = h[i] || ''; })); });
    all('select[data-search]', root).forEach((s, n) => {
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
    // إظهار الحقول بحسب الخيار المحدد، مثل اسم الحساب مع التحويل البنكي
    all('[data-when]', root).forEach(el => {
      const [n, v] = el.dataset.when.split('='), form = el.form || el.closest('form'), box = el.closest('label');
      const show = () => { box.hidden = !v.split(',').includes(form.elements[n].value); };
      form.addEventListener('change', show); show();
    });
    // موعد استحقاق الطالب المختار وأيام تأخره حتى تاريخ الدفع
    const who = root.querySelector('[data-balance]'), note = root.querySelector('#timing');
    if (who) {
      const on = who.form.elements.paid_on, tell = () => {
        const o = who.selectedOptions[0], due = o?.dataset.due, day = on.value || due;
        note.hidden = !who.value; if (!who.value) return;
        const n = due ? Math.round((Date.parse(day) - Date.parse(due)) / 864e5) : 0, at = due && new Intl.DateTimeFormat('ar-EG-u-nu-latn-ca-gregory', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(due));
        note.classList.toggle('is-late', n > 0);
        note.textContent = !due ? 'لا توجد رسوم مستحقة على الطالب الآن. ستُحفظ كدفعة مقدمة.' : n > 0 ? 'الرسوم مستحقة منذ ' + at + '. الطالب متأخر ' + daysText(n) + ' عن موعده.' : n === 0 ? 'موعد الاستحقاق ' + at + '. الدفع في موعده.' : 'موعد الاستحقاق ' + at + '. الدفع قبل موعده.';
      };
      who.addEventListener('change', () => { who.form.elements.amount.value = +who.selectedOptions[0].dataset.b || ''; tell(); });
      on.addEventListener('change', tell); tell();
    }
  };
  enhance(document);
  addEventListener('pageshow', e => { if (e.persisted) all('form button').forEach(b => b.disabled = false); });
  all('[data-toggle]').forEach(c => c.addEventListener('change', () => document.getElementById(c.dataset.toggle).hidden = !c.checked));
  // تعبئة نموذج الحجز بالبديل المقترح
  all('[data-fill]').forEach(b => b.addEventListener('click', () => {
    Object.entries(JSON.parse(b.dataset.fill)).forEach(([k, v]) => { const i = document.getElementById(k); if (k === 'date' && document.querySelector('[name=repeat]')?.checked) return; if (i.options && ![...i.options].some(o => o.value === v)) i.add(new Option(v, v)); i.value = v; });
    all('[data-fill]').forEach(x => x.classList.toggle('main', x === b));
    const go = document.querySelector('#booking .btn.main'); go.scrollIntoView({ block: 'center' }); go.focus({ preventScroll: true });
  }));
  all('[data-preset]').forEach(b => b.addEventListener('click', () => { const p = b.dataset.preset.split(','); all('[name="permissions[]"]').forEach(i => i.checked = p.includes(i.value)); }));
  // تحديد الطلاب للتصدير، ويبقى التحديد عند الانتقال بين الصفحات والبحث
  const sheet = document.getElementById('export'), bar = document.querySelector('.picked');
  if (bar) {
    let ids = new Set(); try { ids = new Set(JSON.parse(sessionStorage.getItem('picked') || '[]')); } catch {}
    const picks = all('.pick'), every = document.getElementById('pick-all'), scope = v => sheet.querySelector(`[name=scope][value=${v}]`);
    const draw = () => {
      picks.forEach(p => p.checked = ids.has(p.value));
      if (every) every.checked = picks.length > 0 && picks.every(p => p.checked);
      bar.hidden = !ids.size; bar.querySelector('b').textContent = 'محدد: ' + ids.size + ' طالب';
      try { sessionStorage.setItem('picked', JSON.stringify([...ids])); } catch {}
      if (!sheet) return;
      sheet.querySelector('output').textContent = ids.size; sheet.querySelector('[name=ids]').value = [...ids].join(','); scope('selected').disabled = !ids.size;
      if (!ids.size) scope('all').checked = true;
    };
    const put = (p, on) => on ? ids.add(p.value) : ids.delete(p.value);
    picks.forEach(p => p.addEventListener('change', () => { put(p, p.checked); draw(); }));
    every?.addEventListener('change', () => { picks.forEach(p => put(p, every.checked)); draw(); });
    document.getElementById('pick-none').addEventListener('click', () => { ids.clear(); draw(); });
    draw();
    if (sheet) {
    const boxes = all('[name="columns[]"]', sheet), err = sheet.querySelector('.err');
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
    }
  }
  // صفحة تصدير التقارير
  const rep = document.getElementById('reports');
  if (rep) {
    const days = all('[data-period]', rep), mark = () => days.forEach(b => b.classList.toggle('on', b.dataset.period === rep.from.value + ',' + rep.to.value));
    days.forEach(b => b.addEventListener('click', () => { [rep.from.value, rep.to.value] = b.dataset.period.split(','); mark(); }));
    const parts = document.getElementById('parts'), show = () => parts.hidden = rep.preset.value !== 'custom';
    rep.addEventListener('change', () => { mark(); show(); }); show();
  }
  // المزامنة في الصفحات العادية: ترفع ما سُجّل بلا إنترنت، وتحدّث نسخة الجهاز
  const strip = document.getElementById('sync-strip');
  if (strip && 'indexedDB' in self) {
    const link = strip.querySelector('a'), mark = async () => {
      const n = (await Sync.ops()).filter(o => o.state !== 'done'), bad = n.filter(o => o.state === 'failed').length;
      strip.hidden = !n.length; strip.classList.toggle('err', bad > 0);
      link.textContent = bad ? bad + ' عملية سجلتها بلا إنترنت تحتاج إلى قرارك' : n.length + ' عملية بانتظار الرفع';
    };
    // يخبر المستخدم هل يستطيع العمل على هذا الجهاز بلا إنترنت
    const sign = document.getElementById('ready'), ready = async r => {
      if (!sign) return;
      const has = async () => 'caches' in self && await caches.has('wisam-v8') && !!(await navigator.serviceWorker.getRegistration(base))?.active?.scriptURL.endsWith('sw.js?v=8') && !!await caches.match(new URL(base + 'offline.html', location).href, { cacheName: 'wisam-v8' }) && !!await Sync.get('data');
      sign.hidden = false; sign.className = 'ready';
      if (r.state === 'ok' && !r.keep) return sign.textContent = 'العمل بلا إنترنت غير مفعّل. اخرج ثم ادخل مع اختيار «أبقني داخل الحساب».';
      sign.textContent = 'جارٍ تجهيز هذا الجهاز للعمل بلا إنترنت…';
      for (let i = 0; i < 30; i++) {
        if (await has()) { sign.textContent = 'هذا الجهاز جاهز للعمل بلا إنترنت'; return sign.classList.add('yes'); }
        await new Promise(y => setTimeout(y, 1000));
      }
      sign.textContent = 'لم يكتمل التجهيز للعمل بلا إنترنت. حدّث الصفحة والإنترنت متصل.';
    };
    const go = async () => {
      const r = await Sync.run(); await mark();
      if (r.token) all('input[name=_token]').forEach(i => i.value = r.token);
      if (r.state === 'login') location.reload();
      if (r.sent && !document.querySelector('main form :focus')) { strip.hidden = false; link.textContent = 'رُفعت ' + r.sent + ' عملية سُجلت بلا إنترنت. اضغط لعرض التفاصيل'; }
      if (r.first) navigator.storage?.persist?.();
      ready(r);
    };
    const safe = () => go().catch(console.error);
    safe(); addEventListener('online', safe);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') safe(); });
    const out = document.querySelector('form[data-logout]');
    out?.addEventListener('submit', async e => {
      e.preventDefault(); e.stopPropagation();
      const n = (await Sync.ops()).filter(o => o.state !== 'done').length;
      if (!await sure(n ? 'لديك ' + n + ' عملية لم تُرفع. ستبقى محفوظة على هذا الجهاز وتُرفع عندما تدخل بالحساب نفسه. هل تريد الخروج؟' : 'سيُطلب منك البريد وكلمة المرور في المرة القادمة، وتُمسح بيانات المركز من هذا الجهاز. هل تريد الخروج؟')) return;
      await Sync.wipe(false); out.submit();
    });
  }
  // التثبيت كتطبيق
  if ('serviceWorker' in navigator) navigator.serviceWorker.register(base + 'sw.js?v=8', { updateViaCache: 'none' }).catch(console.error);
  let promptEvent; const ins = document.getElementById('install');
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); promptEvent = e; if (ins) ins.hidden = false; });
  ins?.addEventListener('click', async () => { promptEvent?.prompt(); await promptEvent?.userChoice; ins.hidden = true; });
  return { enhance, plain, daysText, ask: sure };
})();
