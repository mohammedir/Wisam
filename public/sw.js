// تُخزَّن ملفات التصميم فقط. صفحات النظام لا تُحفظ على الجهاز لأنها تحتوي بيانات مالية.
const CACHE = 'wisam-v4', FILES = ['offline.html', 'app.css?v=4', 'app.js?v=4', 'icons/icon-192.png'].map(f => new URL(f, location).href);
self.addEventListener('install', e => e.waitUntil(caches.open(CACHE).then(c => c.addAll(FILES)).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== CACHE).map(x => caches.delete(x)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin) return;
  if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => caches.match(FILES[0])));
  else if (FILES.includes(u.href)) e.respondWith(caches.match(e.request).then(r => r || fetch(e.request)));
});
