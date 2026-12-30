/*
 * نواة العمل بلا إنترنت: تخزين البيانات والعمليات على الجهاز، ورفعها عند عودة الاتصال.
 * يعمل هذا الملف داخل الصفحات وداخل Service Worker.
 */
self.Sync = (() => {
  const base = self.document ? document.currentScript.src.replace(/sync\.js.*$/, '') : new URL('./', location.href).href;
  const FRESH = 3 * 60 * 1000; // أقل مدة بين تنزيلين كاملين للبيانات
  const bus = 'BroadcastChannel' in self ? new BroadcastChannel('wisam') : null;
  let opened;
  const db = () => opened ??= new Promise((yes, no) => {
    const r = indexedDB.open('wisam', 1);
    r.onupgradeneeded = () => { r.result.createObjectStore('kv'); r.result.createObjectStore('ops', { keyPath: 'seq', autoIncrement: true }); };
    r.onsuccess = () => { r.result.onversionchange = () => { r.result.close(); opened = null; }; yes(r.result); };
    r.onerror = () => { opened = null; no(r.error); };
  });
  // كل الأوامر في معاملة واحدة: إما أن تنجح كلها أو لا يتغير شيء
  const tx = async (mode, work) => {
    const d = await db();
    return new Promise((yes, no) => { const t = d.transaction(['kv', 'ops'], mode), out = work(t.objectStore('kv'), t.objectStore('ops')); t.oncomplete = () => yes(out?.result); t.onerror = t.onabort = () => no(t.error); });
  };
  const get = k => tx('readonly', kv => kv.get(k));
  const ops = () => tx('readonly', (kv, o) => o.getAll());
  const tell = () => bus?.postMessage('changed');
  const uuid = () => crypto.randomUUID ? crypto.randomUUID() : ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, c => (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16));

  /** يسجل عملية على الجهاز. تُرفع لاحقاً بالترتيب نفسه. */
  async function add(user, type, data, label) {
    const op = { uuid: uuid(), user, type, data, label, at: new Date().toISOString(), state: 'pending' };
    await tx('readwrite', (kv, o) => o.add(op));
    tell();
    try { const r = await navigator.serviceWorker?.getRegistration?.(base); await r?.sync?.register('wisam'); } catch {}
    return op;
  }
  const change = async (seq, patch) => { await tx('readwrite', (kv, o) => { const r = o.get(seq); r.onsuccess = () => r.result && o.put({ ...r.result, ...patch }); }); tell(); };
  const remove = async seq => { await tx('readwrite', (kv, o) => o.delete(seq)); tell(); };
  /** يمسح بيانات المركز من الجهاز. العمليات غير المرفوعة لا تُمسح إلا بطلب صريح. */
  const wipe = async all => { await tx('readwrite', (kv, o) => { kv.clear(); if (all) o.clear(); }); tell(); };

  const call = async (path, body, token) => {
    const c = new AbortController(), t = setTimeout(() => c.abort(), body ? 60000 : 30000);
    try {
      const r = await fetch(base + path, { method: body ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store', signal: c.signal, headers: { Accept: 'application/json', ...(body && { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }) }, body: body && JSON.stringify(body) });
      const json = (r.headers.get('Content-Type') || '').includes('json') ? await r.json() : null;
      // صفحة ليست من النظام (شبكة تطلب تسجيل دخول مثلاً) تُعامل كأن الإنترنت مقطوع
      return { code: json || r.status >= 400 ? r.status : 0, json };
    } catch { return { code: 0 }; } finally { clearTimeout(t); }
  };

  async function work(force) {
    const hi = await call('sync/hello');
    if (hi.code === 401) { await wipe(false); return { state: 'login' }; }
    if (hi.code !== 200 || !hi.json?.token) return { state: 'offline' };
    const me = hi.json, old = await get('data');
    if (old && (old.user.id !== me.user || !me.keep)) await wipe(false); // حساب آخر، أو جهاز غير مسموح له بالحفظ
    let sent = 0;
    const mine = (await ops()).filter(o => o.user === me.user && o.state !== 'done' && o.state !== 'failed');
    for (let i = 0; i < mine.length; i += 25) {
      const part = mine.slice(i, i + 25);
      const r = await call('sync', { ops: part.map(o => ({ uuid: o.uuid, type: o.type, data: o.data })) }, me.token);
      if (r.code !== 200 || !r.json?.results) return { state: r.code ? 'error' : 'offline', token: me.token };
      await tx('readwrite', (kv, o) => {
        const ids = kv.get('ids');
        ids.onsuccess = () => {
          const map = ids.result || {};
          for (const x of r.json.results) {
            const op = part.find(p => p.uuid === x.uuid);
            if (!op) continue;
            if (x.state === 'done') { map[x.uuid] = x.id; sent++; }
            o.put({ ...op, state: x.state === 'waiting' ? 'pending' : x.state, message: x.message || '', choices: x.choices || null, suggest: x.suggest || null });
          }
          kv.put(map, 'ids');
        };
      });
    }
    const left = (await ops()).some(o => o.user === me.user && o.state === 'done');
    const stale = !old || old.user.id !== me.user || Date.now() - ((await get('time')) || 0) > FRESH;
    if (me.keep && (force || sent || left || stale)) {
      const d = await call('sync/data');
      if (d.code !== 200 || !d.json?.user) return { state: d.code ? 'error' : 'offline', token: me.token, sent };
      // تُستبدل البيانات وتُحذف العمليات المرفوعة معاً، فلا يختفي شيء ولا يُحسب مرتين
      await tx('readwrite', (kv, o) => {
        kv.put(d.json, 'data'); kv.put(Date.now(), 'time');
        const r = o.getAll();
        r.onsuccess = () => r.result.forEach(x => x.state === 'done' && x.user === me.user && o.delete(x.seq));
      });
    } else if (!me.keep) await tx('readwrite', (kv, o) => { const r = o.getAll(); r.onsuccess = () => r.result.forEach(x => x.state === 'done' && o.delete(x.seq)); });
    tell();
    return { state: 'ok', token: me.token, user: me.user, keep: me.keep, sent, first: !old && me.keep };
  }
  let running = null;
  /** يرفع العمليات ثم يحدّث البيانات. القفل يمنع نافذتين من العمل معاً. */
  const run = force => running ??= (self.navigator.locks ? navigator.locks.request('wisam-sync', () => work(force)) : work(force)).catch(e => { console.error(e); return { state: 'error' }; }).finally(() => running = null);

  return { base, get, ops, add, change, remove, wipe, run, bus };
})();
