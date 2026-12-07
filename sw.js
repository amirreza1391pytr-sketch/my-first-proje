/* =====================================================================================
   DarsBox (درس باکس) — Service Worker
   -------------------------------------------------------------------------------------
   استراتژی کش:
   • دارایی‌های ایستا (/assets/*: CSS/JS/فونت/تصویر/آیکون) → stale-while-revalidate (نسخه‌بندی با ?v=)
   • ناوبری صفحات → network-first با مهلت ۴ ثانیه؛ اگر نشد: صفحهٔ عمومیِ کش‌شده، وگرنه /offline
   • فقط صفحه‌های عمومی (/(لندینگ) و /offline) کش می‌شوند؛ صفحه‌های کاربر هرگز کش نمی‌شوند
   • /api/* و /install و هر POST/PUT/DELETE → هرگز کش نمی‌شوند؛ آفلاین → JSON {ok:false,error:"offline"}
   • نسخهٔ جدید: کش‌های نسخه‌های قبلی در activate پاک می‌شوند؛ جایگزینی با پیام SKIP_WAITING از pwa.js
   فایل کاملاً ایستا است؛ مسیر پایه (نصب در زیرپوشه) از self.registration.scope خوانده می‌شود.
   ===================================================================================== */
'use strict';
const VERSION = 'darsbox-3.0.0-10';
const CACHE_SHELL = VERSION + '-shell';    // offline + manifest
const CACHE_PAGES = VERSION + '-pages';   // صفحه‌های عمومی
const CACHE_ASSETS = VERSION + '-assets'; // /assets/*
const NAV_TIMEOUT_MS = 4000;
const PUBLIC_PATHS = ['', 'offline'];      // نسبت به scope (بدون اسلش ابتدایی)
const scope = new URL(self.registration.scope);
const BASE = scope.pathname;                // مثل '/' یا '/study/'
const OFFLINE_URL = scope.origin + BASE + 'offline';

/** مسیر نسبیِ درخواست نسبت به scope؛ null اگر خارج از scope */
function relPath(url) {
  if (url.origin !== scope.origin) { return null; }
  if (!url.pathname.startsWith(BASE)) { return null; }
  return url.pathname.slice(BASE.length).replace(/^\/+|\/+$/g, '');
}
function isPublicPage(p) { return PUBLIC_PATHS.indexOf(p) !== -1; }
function isAsset(p) { return p.indexOf('assets/') === 0 || p.indexOf('uploads/') === 0 || p === 'favicon.ico'; }
function isManifest(p) { return p === 'manifest.webmanifest'; }
/** فقط پاسخ JSON/manifest معتبر است (وگرنه صفحهٔ خطای HTML هاست بوده و نباید کش شود) */
function isManifestResponse(r) { if (!r || !r.ok) { return false; } const ct = (r.headers.get('content-type') || '').toLowerCase(); return ct.indexOf('json') !== -1 || ct.indexOf('manifest') !== -1; }
function isNeverCached(p) { return p.indexOf('api/') === 0 || p === 'install' || p === 'install.php' || p === 'test' || p.indexOf('auth/') === 0 || p.indexOf('study/') === 0; }

async function cachePut(cacheName, request, response) {
  try {
    if (!response || !response.ok || response.type === 'opaque' || response.status === 206) { return; }
    const ct = (response.headers.get('content-type') || '').toLowerCase();
    if (ct.indexOf('text/html') === -1 && ct.indexOf('text/css') === -1 && ct.indexOf('javascript') === -1 && ct.indexOf('image/') === -1 && ct.indexOf('font/') === -1 && ct.indexOf('manifest') === -1 && ct.indexOf('json') === -1) { return; }
    const vary = response.headers.get('vary') || '';
    if (vary.indexOf('*') !== -1) { return; }
    const cache = await caches.open(cacheName);
    await cache.put(request, response.clone());
  } catch (e) { /* کش اختیاری است */ }
}
function offlineJson() {
  // statusText عمداً متمایز است تا در کنسول مرورگر، ۵۰۳ِ ساختهٔ SW از ۵۰۳ِ خود هاست جدا شود
  return new Response(JSON.stringify({ ok: false, error: 'offline' }), { status: 503, statusText: 'Offline (SW)', headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' } });
}
/** manifest: network-first؛ فقط نسخهٔ سالم کش می‌شود؛ آفلاین → آخرین نسخهٔ سالم */
async function manifestFirst(request) {
  const res = await networkFirst(request, NAV_TIMEOUT_MS);
  if (res) { if (isManifestResponse(res)) { await cachePut(CACHE_SHELL, request, res); } return res; }
  const shell = await caches.open(CACHE_SHELL);
  return (await shell.match(request, { ignoreVary: true })) || new Response('{}', { status: 503, statusText: 'Offline (SW)', headers: { 'Content-Type': 'application/manifest+json; charset=utf-8', 'Cache-Control': 'no-store' } });
}
async function networkFirst(request, timeoutMs) {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), timeoutMs);
  try {
    const res = await fetch(request, { signal: ctrl.signal, credentials: 'same-origin' });
    clearTimeout(timer);
    return res;
  } catch (e) {
    clearTimeout(timer);
    return null;
  }
}
async function staleWhileRevalidate(request) {
  const cache = await caches.open(CACHE_ASSETS);
  const cached = await cache.match(request, { ignoreVary: true });
  const network = fetch(request).then((res) => { cachePut(CACHE_ASSETS, request, res); return res; }).catch(() => null);
  return cached || (await network) || (await caches.match(request)) || new Response('', { status: 504, statusText: 'offline' });
}
async function handleNavigation(request) {
  const url = new URL(request.url);
  const p = relPath(url);
  const res = await networkFirst(request, NAV_TIMEOUT_MS);
  if (res) {
    // فقط صفحهٔ عمومیِ بدون ریدایرکت کش می‌شود (res.url بعد از ریدایرکت عوض می‌شود)
    const finalUrl = new URL(res.url || request.url);
    if (res.ok && isPublicPage(p) && relPath(finalUrl) === p) { await cachePut(CACHE_PAGES, request, res); }
    return res;
  }
  const pages = await caches.open(CACHE_PAGES);
  const cachedPage = isPublicPage(p) ? await pages.match(request, { ignoreVary: true }) : null;
  if (cachedPage) { return cachedPage; }
  const offline = await (await caches.open(CACHE_SHELL)).match(OFFLINE_URL, { ignoreVary: true });
  return offline || new Response('<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>آفلاین</title><body style="font-family:Tahoma;text-align:center;padding:40px"><h2>آفلاین هستی</h2><p>اتصال اینترنت برقرار نیست.</p></body></html>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const shell = await caches.open(CACHE_SHELL);
    for (const p of ['offline', 'manifest.webmanifest']) {
      try {
        const r = await fetch(scope.origin + BASE + p, { cache: 'reload', credentials: 'same-origin' });
        if (!r.ok) { continue; }
        if (p === 'manifest.webmanifest' && !isManifestResponse(r)) { continue; }   // صفحهٔ خطای HTML را جایش کش نکن
        await shell.put(scope.origin + BASE + p, r);
      } catch (e) { /* ignore */ }
    }
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const names = await caches.keys();
    await Promise.all(names.filter((n) => [CACHE_SHELL, CACHE_PAGES, CACHE_ASSETS].indexOf(n) === -1).map((n) => caches.delete(n)));
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  const data = event.data || {};
  if (data.type === 'SKIP_WAITING') { self.skipWaiting(); }
  if (data.type === 'CACHE_URLS' && Array.isArray(data.urls)) {
    // فقط دارایی‌های همین سایت و حداکثر ۱۲ فایل (پرهیز از رگبار درخواست به هاست اشتراکی)
    const urls = data.urls.filter((u) => typeof u === 'string' && u.indexOf(scope.origin + BASE + 'assets/') === 0).slice(0, 12);
    event.waitUntil((async () => { const c = await caches.open(CACHE_ASSETS); for (const u of urls) { try { const r = await fetch(u, { cache: 'reload' }); if (r.ok) { await c.put(u, r); } } catch (e) { /* ignore */ } } })());
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') { return; }
  const url = new URL(req.url);
  const p = relPath(url);
  if (p === null) { return; }
  if (isNeverCached(p)) {
    if (p.indexOf('api/') === 0) { event.respondWith(fetch(req).catch(() => offlineJson())); }
    return;
  }
  if (isManifest(p)) { event.respondWith(manifestFirst(req)); return; }
  if (isAsset(p)) { event.respondWith(staleWhileRevalidate(req)); return; }
  if (req.mode === 'navigate') { event.respondWith(handleNavigation(req)); return; }
});
