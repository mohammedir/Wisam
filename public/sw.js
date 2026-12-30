// الصفحات تُطلب من السيرفر دائماً. عند انقطاع الإنترنت تُفتح نسخة العمل المحلية offline.html
importScripts('sync.js?v=7');
const at = f => new URL(f, location).href;
const CACHE = 'wisam-v7', FONTS = 'wisam-fonts', OFFLINE = at('offline.html'), LOST = at('lost.html');
const FILES = [OFFLINE, LOST, ...['app.css?v=7', 'app.js?v=7', 'sync.js?v=7', 'offline.js?v=7', 'icons/icon-192.png', 'manifest.json'].map(at)];
const WAIT = 12000; // بعد هذه المدة تُعد الشبكة الضعيفة مقطوعة

self.addEventListener('install', e => e.waitUntil(caches.open(CACHE).then(c => Promise.all(FILES.map(async f => {
  // رقم الإصدار في الرابط يتجاوز أي نسخة قديمة تخزّنها الاستضافة
  const r = await fetch(f.includes('?') ? f : f + '?v=7', { cache: 'reload' });
  if (!r.ok) throw new Error(f + ' ' + r.status);
  await c.put(f, r);
}))).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== CACHE && x !== FONTS).map(x => caches.delete(x)))).then(() => self.clients.claim())));

// الصفحة المقابلة داخل النسخة المحلية
const local = url => {
  const path = url.href.slice(at('./').length).split('?')[0];
  const [, hash] = [['students/create', 'add'], ['students', 'students'], ['schedule/create', 'book'], ['schedule', 'schedule'], ['sessions', 'schedule'], ['payments', 'payments'], ['payouts', 'payouts'], ['expenses', 'expenses'], ['reports', 'reports'], ['courses', 'courses']].find(([p]) => path === p || path.startsWith(p + '/')) || [];
  return Response.redirect(OFFLINE + (hash ? '#' + hash : ''));
};
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (u.hostname === 'fonts.googleapis.com' || u.hostname === 'fonts.gstatic.com') {
    return e.respondWith(caches.open(FONTS).then(async c => await c.match(r) || fetch(r).then(x => { if (x.ok || x.type === 'opaque') c.put(r, x.clone()); return x; })));
  }
  if (u.origin !== location.origin) return;
  const known = FILES.find(f => f === u.href.split('#')[0]);
  if (known && r.method === 'GET') return e.respondWith(caches.match(known).then(x => x || fetch(r)));
  if (r.mode !== 'navigate') return;
  if (r.method !== 'GET') return e.respondWith(fetch(r).catch(() => caches.match(LOST)));
  if (u.pathname.includes('/download')) return e.respondWith(fetch(r).catch(() => local(u)));
  e.respondWith(new Promise(yes => {
    const t = setTimeout(() => yes(local(u)), WAIT);
    fetch(r).then(yes, () => yes(local(u))).finally(() => clearTimeout(t));
  }));
});
// Chrome يوقظ التطبيق عند عودة الاتصال حتى لو كان مغلقاً
self.addEventListener('sync', e => { if (e.tag === 'wisam') e.waitUntil(Sync.run().then(r => { if (r.state === 'offline' || r.state === 'error') throw new Error(r.state); })); });
