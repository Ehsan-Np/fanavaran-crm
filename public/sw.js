/* Service Worker سامانه CRM فن آوران دریا (v5.16)
 * استراتژی: network-first برای صفحات (داده همیشه تازه)؛
 * cache-first برای فایل‌های ایستا (لوگو/فونت/کتابخانه‌های محلی)؛
 * صفحه آفلاین ساده وقتی شبکه قطع است. */
const CACHE = 'fanavaran-crm-v1';
const OFFLINE_HTML = `<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>آفلاین</title>
<style>body{font-family:Tahoma,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f4f6f9;margin:0}
.box{text-align:center;background:#fff;border-radius:14px;padding:40px;box-shadow:0 4px 20px rgba(0,0,0,.08);max-width:340px}
h1{font-size:42px;margin:0 0 10px}p{color:#555;font-size:14px;line-height:2}</style></head>
<body><div class="box"><h1>📡</h1><p><strong>اتصال اینترنت برقرار نیست</strong><br>
سامانه CRM فن آوران دریا برای کار به اینترنت نیاز دارد.<br>پس از اتصال، صفحه را دوباره باز کنید.</p></div></body></html>`;

self.addEventListener('install', (e) => { self.skipWaiting(); });
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== location.origin) return;

  // فایل‌های ایستا: cache-first
  if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/logo/') || url.pathname.startsWith('/pwa-icon')) {
    e.respondWith(
      caches.match(e.request).then(hit => hit || fetch(e.request).then(res => {
        const copy = res.clone();
        caches.open(CACHE).then(c => c.put(e.request, copy));
        return res;
      }))
    );
    return;
  }

  // صفحات: network-first با صفحه آفلاین
  if (e.request.mode === 'navigate') {
    e.respondWith(
      fetch(e.request).catch(() => new Response(OFFLINE_HTML, { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }))
    );
  }
});
