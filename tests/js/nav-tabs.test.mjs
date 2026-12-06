import { JSDOM, VirtualConsole } from 'jsdom';
import fs from 'node:fs';
const ROOT = new URL('../../assets/js/', import.meta.url).pathname;
const FX = process.env.SN_FIXTURES || (new URL('./fixtures/', import.meta.url).pathname);
const src = (f) => fs.readFileSync(ROOT + f, 'utf8');
const read = (f) => fs.readFileSync(FX + f, 'utf8');
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let pass = 0, fail = 0; const fails = [];
const check = (name, cond, detail = '') => { if (cond) { pass++; console.log('  ✔ ' + name); } else { fail++; fails.push(name + (detail ? ' — ' + detail : '')); console.log('  ✘ ' + name + (detail ? '  [' + detail + ']' : '')); } };

function makeDom(html, url, fetchLog, routes) {
  const errors = [];
  const vc = new VirtualConsole(); vc.on('jsdomError', (e) => { errors.push(String(e && e.message || e)); }); vc.on('error', (...a) => errors.push(a.join(' ')));
  const dom = new JSDOM(html.replace(/<script[\s\S]*?<\/script>/gi, ''), { url, runScripts: 'outside-only', pretendToBeVisual: true, virtualConsole: vc });
  const w = dom.window;
  w.matchMedia = (q) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {} });
  w.scrollTo = () => {}; w.HTMLElement.prototype.scrollIntoView = function () {};
  w.addEventListener('error', (e) => errors.push('window error: ' + (e.error && e.error.stack || e.message)));
  // fetch stub: route table (pathname+search → file/json), records calls
  w.fetch = async (input, init) => {
    const u = new URL(typeof input === 'string' ? input : input.url, url);
    const key = u.pathname + u.search;
    fetchLog.push({ key, headers: (init && init.headers) || {} });
    const r = routes[key];
    const mk = (body, status) => ({ status, ok: status >= 200 && status < 300, headers: { get: (k) => (k.toLowerCase() === 'content-type' ? 'application/json; charset=utf-8' : null) }, json: async () => JSON.parse(body), text: async () => body });
    if (!r) { return mk(JSON.stringify({ ok: false, error: 'not-found' }), 404); }
    await sleep(5);
    return mk(r.body, r.status || 200);
  };
  const boot = (files) => { for (const f of files) { w.eval(src(f)); } };
  return { dom, w, errors, boot };
}
const json = (f) => JSON.parse(read(f));
const env = (f) => ({ body: read(f) });

/* ================================================== ۱) داشبورد: تب تنبل + ناوبری + Back */
{
  console.log('\n== داشبورد: تب‌های تنبل، ناوبری بدون رفرش، Back ==');
  const log = []; const routes = {
    '/dashboard?tab=stats&panel=1': env('panel_stats.json'), '/dashboard?tab=plan&panel=1': env('panel_plan.json'), '/dashboard?tab=overview&panel=1': env('panel_overview.json'),
    '/rooms': env('env_rooms.json'), '/dashboard': env('env_dash.json'), '/dashboard?tab=stats': env('env_dash_stats.json'), '/settings?s=account': env('env_settings.json'), '/profile': env('env_profile.json'),
  };
  const { w, errors, boot } = makeDom(read('dash.html'), 'https://darsbox.test/dashboard', log, routes);
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'dashboard.js']);
  await sleep(50);
  const d = w.document; const $ = (s) => d.querySelector(s);
  check('بدون خطای JS در بارگذاری', errors.length === 0, errors.join(' | '));
  check('۶ تب اصلی + ۳ تب فیلتر؛ فقط نمای کلی رندر شده؛ ۵ پنل تنبل', d.querySelectorAll('[data-tabs-animated] > .tab').length === 9 && d.querySelectorAll('[data-tab-lazy]').length === 5 && $('#dash-stats').hidden === true && $('#dash-overview').hidden === false);
  // کلیک تب آمار
  $('#dash-tab-stats').click();
  await sleep(60);
  const lazyCall = log.find((c) => c.key === '/dashboard?tab=stats&panel=1');
  check('کلیک تب «آمار» → فقط همان پنل با هدر X-DarsBox-Partial گرفته می‌شود (نه صفحهٔ کامل)', !!lazyCall && lazyCall.headers['X-DarsBox-Partial'] === '1' && !log.some((c) => c.key === '/dashboard' ), JSON.stringify(log.map((c) => c.key)));
  check('پنل آمار پر و نمایان؛ نمای کلی پنهان؛ ARIA', $('#dash-stats').hidden === false && !!$('#dash-stats .stats-grid') && $('#dash-overview').hidden === true && $('#dash-tab-stats').getAttribute('aria-selected') === 'true' && $('#dash-tab-overview').getAttribute('aria-selected') === 'false');
  check('آدرس ?tab=stats با pushState؛ تب در نشست ذخیره شد', w.location.search === '?tab=stats' && w.sessionStorage.getItem('darsbox.tab.dashboard') === 'stats', w.location.search + ' / ' + w.sessionStorage.getItem('darsbox.tab.dashboard'));
  check('عنوان صفحه عوض نشده (همان صفحه) و sidenav فعال', d.title.indexOf('داشبورد') !== -1 && !!$('.sidebar [data-nav="/dashboard"].is-active'));
  // ناوبری به سالن بدون رفرش
  const roomsLink = $('.sidebar a[data-nav="/rooms"]') || d.querySelector('a[href="/rooms"]');
  roomsLink.click();
  await sleep(60);
  const roomsCall = log.find((c) => c.key === '/rooms');
  check('کلیک «سالن مطالعه» → پاکت JSON /rooms (هدر پارشیال)؛ pageRoot عوض شد؛ تاریخچه push', !!roomsCall && roomsCall.headers['X-DarsBox-Partial'] === '1' && w.location.pathname === '/rooms' && !!$('#pageRoot .rooms-page') && w.history.length >= 2, w.location.pathname);
  check('عنوان/تیتر/منوی فعال به‌روز؛ اسکریپت rooms.js یک بار تزریق شد', d.title.indexOf('سالن مطالعه') !== -1 && $('#pageTitle').textContent.indexOf('سالن') !== -1 && !!$('.sidebar [data-nav="/rooms"].is-active') && d.querySelectorAll('script[src*="js/rooms.js"]').length === 1, d.title + ' | ' + d.querySelectorAll('script[src*="js/rooms.js"]').length);
  // Back → داشبورد
  w.history.back();
  await sleep(80);
  const dashFetches = log.filter((c) => c.key.indexOf('/dashboard') === 0).length;
  check('Back → داشبورد?tab=stats با پاکت JSON (بدون رفرش کامل)', w.location.pathname === '/dashboard' && w.location.search === '?tab=stats' && !!$('#pageRoot .dashboard') && dashFetches === 2, w.location.pathname + w.location.search + ' fetches=' + dashFetches);
  check('بعد از Back تب «آمار» فعال است (از آدرس) و پنل تنبلش گرفته شد', $('#dash-tab-stats').classList.contains('is-active') && $('#dash-stats').hidden === false && log.some((c) => c.key === '/dashboard?tab=stats&panel=1'), $('#dash-stats') && $('#dash-stats').hidden);
  const before = log.length;
  w.history.back();
  await sleep(80);
  check('Back دوباره → /dashboard (نمای کلی): فقط تب عوض می‌شود، بدون درخواست جدید', w.location.search === '' && $('#dash-tab-overview').classList.contains('is-active') && $('#dash-overview').hidden === false && log.length === before, w.location.search + ' new=' + (log.length - before));
  check('بدون خطای JS در کل سناریو', errors.length === 0, errors.join(' | ').slice(0, 300));
}

/* ================================================== ۲) اتاق: حضور زنده با تعویض تب ادامه دارد؛ با ترک صفحه متوقف می‌شود */
{
  console.log('\n== اتاق: تایمر/حضور زنده هنگام تعویض تب زنده می‌ماند و هنگام ترک صفحه متوقف می‌شود ==');
  const log = []; let presence = { ok: true, members_count: 1, online: 1, my_today: 0, pending_breaks: 0, pending_joins: 0, server_time: Math.floor(Date.now() / 1000), members: [] };
  const routes = { '/dashboard': env('env_dash.json') };
  const { w, errors, boot } = makeDom(read('room.html'), 'https://darsbox.test/rooms/room', log, { ...routes, __presence: true });
  const baseFetch = w.fetch;
  w.fetch = async (input, init) => {
    const u = new URL(typeof input === 'string' ? input : input.url, 'https://darsbox.test/rooms/room');
    if (u.pathname.indexOf('/presence') !== -1) { log.push({ key: u.pathname + u.search, headers: {} }); await sleep(5); return { status: 200, ok: true, headers: { get: () => 'application/json' }, json: async () => presence }; }
    return baseFetch(input, init);
  };
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'rooms.js']);
  await sleep(1250);
  const d = w.document; const $ = (s) => d.querySelector(s);
  const n1 = log.filter((c) => c.key.indexOf('/presence') !== -1).length;
  check('نظرسنجی حضور با دورهٔ ~۱ ثانیه شروع شد', n1 >= 1, String(n1));
  // تعویض تب داخل اتاق
  $('#room-tab-ranking').click();
  await sleep(50);
  check('تب «رتبه‌بندی» بدون fetch صفحه: پنل عوض شد و آدرس ?tab=ranking', $('#room-ranking').hidden === false && $('#room-study').hidden === true && w.location.search === '?tab=ranking' && !log.some((c) => c.key.indexOf('/rooms/room?') !== -1), w.location.search);
  await sleep(2300);
  const n2 = log.filter((c) => c.key.indexOf('/presence') !== -1).length;
  check('حضور زنده بعد از تعویض تب ادامه دارد (حداقل ۲ درخواست دیگر)', n2 - n1 >= 2, (n2 - n1) + ' در ۲.۳ ثانیه');
  check('اسکلت اعضا بعد از تیک ۱ ثانیه‌ای جای خود را به داده داده', !$('#membersSkeleton') || $('#membersSkeleton').hidden === true || !d.querySelector('#membersSkeleton .sk-wrap'));
  // ترک صفحه با ناوبری بدون رفرش
  (d.querySelector('.sidebar a[data-nav="/dashboard"]') || d.querySelector('a[href="/dashboard"]')).click();
  await sleep(60);
  check('ترک اتاق → داشبورد (پاکت) و صفحهٔ اتاق از DOM رفت', !!$('#pageRoot .dashboard') && !$('#roomPage'));
  await sleep(2500);
  const n3 = log.filter((c) => c.key.indexOf('/presence') !== -1).length;
  check('نظرسنجی حضور بعد از ترک صفحه متوقف شد (صفر درخواست در ۲.۵ ثانیه)', n3 === n2, (n3 - n2) + ' درخواست اضافه');
  check('بدون خطای JS', errors.length === 0, errors.join(' | ').slice(0, 300));
}

/* ================================================== ۳) خطای شبکه → وضعیت خطای مشترک + تلاش دوباره */
{
  console.log('\n== خطای شبکه: وضعیت خطای مشترک و «تلاش دوباره» ==');
  const log = []; let off = true;
  const routes = { '/rooms': env('env_rooms.json') };
  const { w, boot } = makeDom(read('dash.html'), 'https://darsbox.test/dashboard', log, routes);
  const bf = w.fetch; w.fetch = async (i, init) => { if (off) { throw new TypeError('Failed to fetch'); } return bf(i, init); };
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'dashboard.js']);
  await sleep(30);
  const d = w.document; (d.querySelector('.sidebar a[data-nav="/rooms"]') || d.querySelector('a[href="/rooms"]')).click();
  await sleep(60);
  check('قطعی شبکه → کارت خطای مشترک (role=alert) با «تلاش دوباره»', !!d.querySelector('#pageRoot .nav-error[role="alert"] [data-nav-retry]'));
  off = false; d.querySelector('[data-nav-retry]').click(); await sleep(60);
  check('تلاش دوباره → صفحهٔ سالن بارگذاری شد', !!d.querySelector('#pageRoot .rooms-page') && !d.querySelector('#pageRoot .nav-error'));
}
/* ================================================== ۴) ناوبری موبایل: نوار پایین با چهار مسیر اصلی، بدون رفرش، Back/Forward، هماهنگ با سایدبار */
{
  console.log('\n== نوار پایین (موبایل): چهار مسیر اصلی، ناوبری بدون رفرش، Back/Forward، هماهنگی وضعیت فعال با سایدبار ==');
  const log = []; const routes = { '/calendar': env('env_calendar.json'), '/rooms': env('env_rooms.json'), '/dashboard': env('env_dash.json'), '/settings?s=account': env('env_settings.json') };
  const { w, errors, boot } = makeDom(read('dash.html'), 'https://darsbox.test/dashboard', log, routes);
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'dashboard.js']);
  await sleep(50);
  const d = w.document; const $ = (s) => d.querySelector(s); const $$ = (s) => Array.from(d.querySelectorAll(s));
  check('بدون خطای JS در بارگذاری', errors.length === 0, errors.join(' | '));
  const bn = $('#bottomNav');
  const keys = $$('#bottomNav .bn-item[data-nav]').map((a) => a.getAttribute('data-nav'));
  check('نوار پایین: <nav aria-label> با دقیقاً ۴ آیتم به ترتیب خانه/مطالعه/تقویم/تنظیمات', !!bn && bn.getAttribute('aria-label') === 'ناوبری اصلی' && JSON.stringify(keys) === JSON.stringify(['/dashboard', '/rooms', '/calendar', '/settings']), JSON.stringify(keys));
  check('هر آیتم: آیکون خطی (svg.icon) + نام زیر آن؛ لینک واقعی؛ بدون «سالن مطالعه»', $$('#bottomNav .bn-item').every((a) => a.querySelector('.bn-icon svg.icon') && a.querySelector('.bn-label') && a.getAttribute('href') === a.getAttribute('data-nav')) && $$('#bottomNav .bn-label').map((e) => e.textContent).join('|') === 'خانه|مطالعه|تقویم|تنظیمات' && bn.textContent.indexOf('سالن مطالعه') === -1);
  check('وضعیت فعال اولیه = خانه (is-active + aria-current="page") فقط یک آیتم', $$('#bottomNav .bn-item.is-active').length === 1 && !!$('#bottomNav .bn-item.is-active[data-nav="/dashboard"][aria-current="page"]'));
  check('بدون سایدبار کشویی: #menuToggle/#sidebarBackdrop/#sidebarClose نیست و SN.openSidebar تعریف نشده', !$('#menuToggle') && !$('#sidebarBackdrop') && !$('#sidebarClose') && typeof w.SN.openSidebar === 'undefined');
  check('«دانلود اپلیکیشن» در نوار بالا (data-install-btn + برچسب)؛ «پشتیبانی» در منوی حساب', !!$('.topbar [data-install-btn]') && $('[data-install-label]').textContent === 'دانلود اپلیکیشن' && !!$('#userDropdown a[href="/support"]'));
  // کلیک «تقویم» در نوار پایین → ناوبری بدون رفرش
  $('#bottomNav .bn-item[data-nav="/calendar"]').click(); await sleep(60);
  const cal = log.find((c) => c.key === '/calendar');
  check('کلیک «تقویم» در نوار پایین → پاکت JSON با هدر X-DarsBox-Partial؛ pageRoot عوض شد؛ آدرس /calendar؛ تاریخچه push', !!cal && cal.headers['X-DarsBox-Partial'] === '1' && w.location.pathname === '/calendar' && !!$('#pageRoot .calendar-page') && w.history.length >= 2, w.location.pathname + ' ' + JSON.stringify(log.map((c) => c.key)));
  check('وضعیت فعال در نوار پایین و سایدبار = تقویم؛ عنوان/تیتر به‌روز؛ اسکریپت calendar.js یک بار', $$('#bottomNav .bn-item.is-active[data-nav="/calendar"][aria-current="page"]').length === 1 && $$('#bottomNav .bn-item.is-active').length === 1 && $$('#bottomNav [aria-current]').length === 1 && !!$('.sidebar [data-nav="/calendar"].is-active') && d.title.indexOf('تقویم') !== -1 && $('#pageTitle').textContent.indexOf('تقویم') !== -1 && d.querySelectorAll('script[src*="js/calendar.js"]').length === 1, d.title);
  // کلیک «مطالعه» → /rooms
  $('#bottomNav .bn-item[data-nav="/rooms"]').click(); await sleep(60);
  check('کلیک «مطالعه» در نوار پایین → /rooms با پاکت؛ فعال = مطالعه در هر دو', w.location.pathname === '/rooms' && !!$('#pageRoot .rooms-page') && $$('#bottomNav .bn-item.is-active[data-nav="/rooms"]').length === 1 && !!$('.sidebar [data-nav="/rooms"].is-active'));
  // Back/Forward
  w.history.back(); await sleep(80);
  check('Back → تقویم (پاکت، بدون رفرش کامل) و فعال در نوار پایین = تقویم', w.location.pathname === '/calendar' && !!$('#pageRoot .calendar-page') && $$('#bottomNav .bn-item.is-active[data-nav="/calendar"]').length === 1);
  w.history.forward(); await sleep(80);
  check('Forward → مطالعه', w.location.pathname === '/rooms' && $$('#bottomNav .bn-item.is-active[data-nav="/rooms"]').length === 1);
  check('بدون خطای JS در کل سناریو', errors.length === 0, errors.join(' | ').slice(0, 300));
}
console.log('\n----------------------------------------\nPASS: ' + pass + '   FAIL: ' + fail + (fails.length ? '\n - ' + fails.join('\n - ') : ''));
process.exit(fail === 0 ? 0 : 1);
