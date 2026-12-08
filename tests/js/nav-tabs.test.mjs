import { JSDOM, VirtualConsole } from 'jsdom';
import fs from 'node:fs';

/* تست رفتاری ناوبری، تب‌ها و صفحهٔ مقالات (jsdom) — راهنما: tests/js/README.md
   فیکسچرها (HTML/JSON واقعیِ رندرشدهٔ PHP) با tests/js/fixtures.php ساخته می‌شوند. */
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
  const mk = (body, status) => ({ status, ok: status >= 200 && status < 300, headers: { get: (k) => (k.toLowerCase() === 'content-type' ? 'application/json; charset=utf-8' : null) }, json: async () => JSON.parse(body), text: async () => body });
  // fetch stub: جدول مسیرها (pathname+search → فایل JSON)؛ همهٔ فراخوانی‌ها ثبت می‌شوند
  w.fetch = async (input, init) => {
    const u = new URL(typeof input === 'string' ? input : input.url, url);
    const key = u.pathname + u.search;
    fetchLog.push({ key, method: (init && init.method) || 'GET', headers: (init && init.headers) || {} });
    const r = routes[key];
    if (!r) { return mk(JSON.stringify({ ok: false, error: 'not-found' }), 404); }
    await sleep(5);
    return mk(r.body, r.status || 200);
  };
  const boot = (files) => { for (const f of files) { w.eval(src(f)); } };
  return { dom, w, errors, boot };
}
const env = (f) => ({ body: read(f) });
const json = (f) => JSON.parse(read(f));

/* ================================================== ۱) خانه: پنج مسیر اصلی، ناوبری بدون رفرش، Back/Forward، جمع‌کردن سایدبار، نشانگر لغزان */
{
  console.log('\n== خانه: ناوبری پنج‌گانه (سایدبار + نوار پایین)، بدون رفرش، Back/Forward، نشانگر لغزان، جمع‌کردن سایدبار ==');
  const log = []; const routes = {
    '/calendar': env('env_calendar.json'), '/rooms': env('env_rooms.json'), '/dashboard': env('env_dash.json'),
    '/settings?s=account': env('env_settings.json'), '/tools': env('env_tools.json'), '/settings/appearance': { body: JSON.stringify({ ok: true, message: 'ذخیره شد', redirect: '/settings?s=appearance' }) },
  };
  const { w, errors, boot } = makeDom(read('dash.html'), 'https://darsbox.test/dashboard', log, routes);
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'dashboard.js']);
  await sleep(50);
  const d = w.document; const $ = (s) => d.querySelector(s); const $$ = (s) => Array.from(d.querySelectorAll(s));
  check('بدون خطای JS در بارگذاری', errors.length === 0, errors.join(' | '));
  check('خانه: یک صفحهٔ یکپارچه بدون تب محتوایی (بدون dash-tab-*/پنل تنبل)', !!$('.dash-home') && !$('.dash-tab-stats') && ! $('[data-tab-lazy^="/dashboard"]'));
  const sideItems = $$('.sidebar .nav-item[data-nav]').map((a) => a.getAttribute('data-nav'));
  const bnItems = $$('.bottom-nav .bn-item[data-nav]').map((a) => a.getAttribute('data-nav'));
  check('سایدبار دسکتاپ و نوار پایین: دقیقاً ۵ مسیر اصلی به همین ترتیب (خانه/مطالعه/تقویم/ابزارک‌ها/تنظیمات)', JSON.stringify(sideItems) === JSON.stringify(['/dashboard', '/rooms', '/calendar', '/tools', '/settings']) && JSON.stringify(bnItems) === JSON.stringify(['/dashboard', '/rooms', '/calendar', '/tools', '/settings']), JSON.stringify(sideItems) + ' / ' + JSON.stringify(bnItems));
  check('نشانگر لغزان منوی دسکتاپ: عنصر .sb-indicator زیر آیتم فعال نشسته (کلاس has-indicator + متغیر --ind-y)', !!$('.sb-nav .sb-indicator') && $('.sb-nav').classList.contains('has-indicator') && /^\d+px$/.test($('.sb-nav').style.getPropertyValue('--ind-y') || ''));
  check('برچسب‌ها: خانه/مطالعه/تقویم/ابزارک‌ها/تنظیمات (بدون «سالن مطالعه» و بدون مقالات در نوار پنل)؛ نوار پایین آیکون + نام', $$('.bottom-nav .bn-label').map((e) => e.textContent).join('|') === 'خانه|مطالعه|تقویم|ابزارک‌ها|تنظیمات' && d.body.textContent.indexOf('سالن مطالعه') === -1 && $$('.bottom-nav .bn-icon .icon').length === 5 && $$('.sidebar .nav-item .nav-label').map((e) => e.textContent).join('|') === 'خانه|مطالعه|تقویم|ابزارک‌ها|تنظیمات');
  check('وضعیت فعال اولیه در هر دو = خانه (کلاس + aria-current)', $$('.sidebar .nav-item.is-active[data-nav="/dashboard"]').length === 1 && $$('.bottom-nav .bn-item.is-active[data-nav="/dashboard"]').length === 1 && $$('.bottom-nav [aria-current="page"]').length === 1);
  check('بدون سایدبار کشویی/دکمهٔ منو؛ سایدبار «باکس به باکس»: سه جعبه (برند/ناوبری/حساب)؛ کارت حساب با آواتار/نام/وضعیت/پروفایل/خروج', !$('#menuToggle') && !$('#sidebarBackdrop') && $$('#sidebar .sb-box').length === 3 && !!$('.sb-account .account-avatar') && !!$('.account-name') && !!$('.account-status') && !!$('a.account-profile[href="/profile"]') && !!$('form.account-logout[action$="/auth/logout"]'));
  check('«دانلود اپلیکیشن» همیشه نمایان در نوار بالا', !!$('.topbar [data-install-btn]') && $('.topbar [data-install-btn]').hidden === false && $('[data-install-label]').textContent === 'دانلود اپلیکیشن');
  // فیلتر اتاق‌ها (تب مشترک، درون‌صفحه‌ای): بدون fetch
  const n0 = log.length;
  $('#dashrf-tab-all').click(); await sleep(40);
  check('فیلتر «همهٔ اتاق‌ها»: فقط تب عوض می‌شود (بدون درخواست، بدون تغییر آدرس)', $('#dashrf-all').hidden === false && $('#dashrf-mine').hidden === true && log.length === n0 && w.location.search === '');
  // ناوبری با نوار پایین → تقویم
  $('.bottom-nav .bn-item[data-nav="/calendar"]').click(); await sleep(60);
  const cal = log.find((c) => c.key === '/calendar');
  check('کلیک «تقویم» در نوار پایین → پاکت JSON با هدر X-DarsBox-Partial؛ pageRoot عوض شد؛ آدرس /calendar', !!cal && cal.headers['X-DarsBox-Partial'] === '1' && w.location.pathname === '/calendar' && !!$('#pageRoot .calendar-page'), w.location.pathname + ' ' + JSON.stringify(log.map((c) => c.key)));
  check('وضعیت فعال در هر دو ناوبری = تقویم؛ عنوان/تیتر به‌روز؛ اسکریپت calendar.js یک بار', $$('.sidebar .nav-item.is-active[data-nav="/calendar"]').length === 1 && $$('.bottom-nav .bn-item.is-active[data-nav="/calendar"]').length === 1 && d.title.indexOf('تقویم') !== -1 && $('#pageTitle').textContent.indexOf('تقویم') !== -1 && d.querySelectorAll('script[src*="js/calendar.js"]').length === 1);
  // سایدبار → مطالعه (سالن)
  $('.sidebar .nav-item[data-nav="/rooms"]').click(); await sleep(60);
  check('کلیک «مطالعه» در سایدبار → /rooms با پاکت؛ فعال در هر دو', w.location.pathname === '/rooms' && !!$('#pageRoot .rooms-page') && $$('.bottom-nav .bn-item.is-active[data-nav="/rooms"]').length === 1 && $$('.sidebar .nav-item.is-active[data-nav="/rooms"]').length === 1 && d.title.indexOf('مطالعه') !== -1, d.title);
  // Back → تقویم، Forward → rooms
  w.history.back(); await sleep(80);
  check('Back → تقویم (پاکت، بدون رفرش کامل)', w.location.pathname === '/calendar' && !!$('#pageRoot .calendar-page') && $$('.bottom-nav .bn-item.is-active[data-nav="/calendar"]').length === 1);
  w.history.forward(); await sleep(80);
  check('Forward → مطالعه', w.location.pathname === '/rooms' && !!$('#pageRoot .rooms-page'));
  // «ابزارک‌ها» از نوار پایین → پاکت /tools (صفحهٔ «به‌زودی»)؛ فعال در هر دو؛ سپس Back → مطالعه
  $('.bottom-nav .bn-item[data-nav="/tools"]').click(); await sleep(60);
  check('کلیک «ابزارک‌ها» → /tools با پاکت (X-DarsBox-Partial) و صفحهٔ «به‌زودی»؛ فعال = ابزارک‌ها در هر دو ناوبری؛ بدون خطا', w.location.pathname === '/tools' && (log.find((c) => c.key === '/tools') || {}).headers?.['X-DarsBox-Partial'] === '1' && $$('.sidebar .nav-item.is-active[data-nav="/tools"]').length === 1 && $$('.bottom-nav .bn-item.is-active[data-nav="/tools"]').length === 1 && !!$('#pageRoot .soon-page') && $('#pageTitle').textContent === 'ابزارک‌ها' && /ابزارک‌ها · DarsBox/.test(d.title) && errors.length === 0, errors.join(' | ').slice(0, 200));
  w.history.back(); await sleep(80);
  check('Back → مطالعه (فعال = مطالعه در هر دو)', w.location.pathname === '/rooms' && $$('.bottom-nav .bn-item.is-active[data-nav="/rooms"]').length === 1 && $$('.sidebar .nav-item.is-active[data-nav="/rooms"]').length === 1);
  // جمع‌کردن سایدبار
  const n1 = log.length;
  $('#sidebarCollapse').click(); await sleep(30);
  const ap = log.slice(n1).find((c) => c.key === '/settings/appearance');
  check('جمع‌کردن سایدبار: کلاس is-collapsed روی سایدبار و body + aria-expanded=false + ذخیره در تنظیمات ظاهر (POST)', $('#sidebar').classList.contains('is-collapsed') && d.body.classList.contains('sidebar-collapsed') && $('#sidebarCollapse').getAttribute('aria-expanded') === 'false' && !!ap && ap.method === 'POST');
  $('#sidebarCollapse').click(); await sleep(30);
  check('بازکردن سایدبار: کلاس‌ها برمی‌گردند + aria-expanded=true', !$('#sidebar').classList.contains('is-collapsed') && !d.body.classList.contains('sidebar-collapsed') && $('#sidebarCollapse').getAttribute('aria-expanded') === 'true');
  check('بدون خطای JS در کل سناریو', errors.length === 0, errors.join(' | ').slice(0, 300));
}

/* ================================================== ۲) اتاق: حضور زنده با تعویض تب ادامه دارد؛ تب تنبل تنظیمات؛ با ترک صفحه متوقف می‌شود */
{
  console.log('\n== اتاق: حضور زنده هنگام تعویض تب زنده می‌ماند؛ تب تنبل «تنظیمات» فقط همان پنل را می‌گیرد؛ با ترک صفحه متوقف می‌شود ==');
  const log = []; let presence = { ok: true, members_count: 1, online: 1, my_today: 0, pending_breaks: 0, pending_joins: 0, server_time: Math.floor(Date.now() / 1000), members: [] };
  const routes = { '/dashboard': env('env_dash.json'), '/rooms/room/settings?panel=1': env('room_settings_panel.json') };
  const { w, errors, boot } = makeDom(read('room.html'), 'https://darsbox.test/rooms/room', log, routes);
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
  check('در صفحهٔ اتاق، فعال = مطالعه در هر دو ناوبری', !!$('.sidebar .nav-item.is-active[data-nav="/rooms"]') && !!$('.bottom-nav .bn-item.is-active[data-nav="/rooms"]'));
  $('#room-tab-ranking').click(); await sleep(50);
  check('تب «رتبه‌بندی» بدون fetch صفحه: پنل عوض شد و آدرس ?tab=ranking', $('#room-ranking').hidden === false && $('#room-study').hidden === true && w.location.search === '?tab=ranking' && !log.some((c) => c.key.indexOf('/rooms/room?') !== -1), w.location.search);
  await sleep(2300);
  const n2 = log.filter((c) => c.key.indexOf('/presence') !== -1).length;
  check('حضور زنده بعد از تعویض تب ادامه دارد (حداقل ۲ درخواست دیگر)', n2 - n1 >= 2, (n2 - n1) + ' در ۲.۳ ثانیه');
  check('اسکلت اعضا بعد از تیک ۱ ثانیه‌ای جای خود را به داده داده', !$('#membersSkeleton') || $('#membersSkeleton').hidden === true || !d.querySelector('#membersSkeleton .sk-wrap'));
  $('#room-tab-settings').click(); await sleep(60);
  const lazy = log.find((c) => c.key === '/rooms/room/settings?panel=1');
  check('تب «تنظیمات» (تنبل): فقط همان پنل با هدر X-DarsBox-Partial گرفته و پر می‌شود؛ آدرس ?tab=settings', !!lazy && lazy.headers['X-DarsBox-Partial'] === '1' && $('#room-settings').hidden === false && !!$('#room-settings .theme-picker') && w.location.search === '?tab=settings', JSON.stringify(log.map((c) => c.key)));
  (d.querySelector('.bottom-nav .bn-item[data-nav="/dashboard"]') || d.querySelector('.sidebar a[data-nav="/dashboard"]')).click();
  await sleep(60);
  check('ترک اتاق → خانه (پاکت) و صفحهٔ اتاق از DOM رفت', !!$('#pageRoot .dash-home') && !$('#roomPage'));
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
  const d = w.document; d.querySelector('.bottom-nav .bn-item[data-nav="/rooms"]').click();
  await sleep(60);
  check('قطعی شبکه → کارت خطای مشترک (role=alert) با «تلاش دوباره»؛ ناوبری فعال هنوز خانه', !!d.querySelector('#pageRoot .nav-error[role="alert"] [data-nav-retry]') && !!d.querySelector('.bottom-nav .bn-item.is-active[data-nav="/dashboard"]'));
  off = false; d.querySelector('[data-nav-retry]').click(); await sleep(60);
  check('تلاش دوباره → صفحهٔ مطالعه بارگذاری شد و فعال = مطالعه', !!d.querySelector('#pageRoot .rooms-page') && !d.querySelector('#pageRoot .nav-error') && !!d.querySelector('.bottom-nav .bn-item.is-active[data-nav="/rooms"]'));
}
/* ================================================== ۴) مقالات (بخش اصلی سایت، خارج از پنل): فهرست → کارت → جزئیات (پاکت bare)؛ پاک‌سازی سمت سرور؛ فهرست مطالب؛ کپی لینک/اشتراک */
{
  console.log('\n== مقالات (بخش اصلی عمومی): ناوبری بدون رفرش بین فهرست و جزئیات در چیدمان bare؛ بدون script/رویداد در متن؛ فهرست مطالب؛ کپی لینک و اشتراک ==');
  const log = [];
  const routes = { '/articles': { body: read('env_articles.json') }, '/articles/jsdom-article': { body: read('env_article_detail.json') } };
  const { w, errors, boot } = makeDom(read('articles.html'), 'https://darsbox.test/articles', log, routes);
  let copied = null;
  Object.defineProperty(w, 'isSecureContext', { value: true, configurable: true });
  Object.defineProperty(w.navigator, 'clipboard', { value: { writeText: async (t) => { copied = t; } }, configurable: true });
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'articles.js']);
  await sleep(40);
  const d = w.document; const $ = (s) => d.querySelector(s); const $$ = (s) => Array.from(d.querySelectorAll(s));
  check('فهرست مقالات در بخش اصلی (چیدمان bare، بدون سایدبار پنل): نوار عمومی reader-bar، کارت مقاله با عنوان لینک‌دار، دسته، خلاصه، تاریخ، زمان مطالعه', d.body.classList.contains('bare') && !$('#sidebar') && !$('.bottom-nav') && !!$('#pageRoot .reader-bar') && !!$('#pageRoot .articles-page[data-articles="list"]') && $$('#pageRoot .article-card').length === 1 && !!$('#pageRoot .article-card-title a[href="/articles/jsdom-article"]') && !!$('#pageRoot .article-card .article-cat') && !!$('#pageRoot .article-card .article-card-summary') && $$('#pageRoot .article-card time.article-meta-item').length === 1, errors.join(' | ').slice(0, 200));
  const n1 = log.filter((c) => c.key.indexOf('/api/') === -1).length;
  $('#pageRoot .article-card-title a').click(); await sleep(80);
  check('کلیک روی کارت → جزئیات با پاکت (X-DarsBox-Partial در چیدمان bare)؛ آدرس /articles/jsdom-article؛ h1 = عنوان؛ بدون سایدبار پنل', w.location.pathname === '/articles/jsdom-article' && (log.slice(n1).find((c) => c.key === '/articles/jsdom-article') || {}).headers?.['X-DarsBox-Partial'] === '1' && !!$('#pageRoot .article-page[data-article="jsdom-article"]') && $('#pageRoot .article-h1').textContent === 'مقالهٔ آزمایشی jsdom — پومودورو' && !$('#sidebar') && d.title.indexOf('پومودورو') !== -1, w.location.pathname + ' | ' + errors.join(' | ').slice(0, 200));
  const body = $('#pageRoot .article-body');
  check('متن مقاله سمت سرور پاک‌سازی شده: بدون <script>/onclick؛ تیترها شناسهٔ sec-N دارند؛ لینک بیرونی target=_blank + rel=noopener nofollow؛ <strong> می‌ماند', !!body && body.innerHTML.indexOf('<script') === -1 && body.innerHTML.indexOf('onclick') === -1 && body.querySelectorAll('h2[id="sec-1"], h2[id="sec-2"], h3[id="sec-3"]').length === 3 && body.innerHTML.indexOf('rel="noopener nofollow"') !== -1 && body.innerHTML.indexOf('target="_blank"') !== -1 && body.innerHTML.indexOf('<strong>تأکید</strong>') !== -1 && body.textContent.indexOf('پایان.') !== -1, body ? body.innerHTML.slice(0, 300) : 'no body');
  check('فهرست مطالب (≥۳ تیتر): ۳ لینک لنگر با متن تیترها + لینک بازگشت به فهرست + دکمه‌های اشتراک/کپی با آدرس مقاله', $$('#pageRoot [data-toc-link]').length === 3 && $('#pageRoot [data-toc-link="sec-1"]').textContent === 'تیتر اول' && $('#pageRoot [data-toc-link="sec-3"]').textContent === 'زیرتیتر' && !!$('#pageRoot .back-link[href="/articles"]') && $('#pageRoot [data-share-url]').getAttribute('data-share-url') === '/articles/jsdom-article' && $('#pageRoot [data-copy-url]').getAttribute('data-copy-url') === '/articles/jsdom-article');
  $('#pageRoot [data-copy-url]').click(); await sleep(40);
  check('کپی لینک → آدرس مطلق مقاله در کلیپ‌بورد + توست «لینک مقاله کپی شد.» + برچسب موقت «کپی شد»', copied === 'https://darsbox.test/articles/jsdom-article' && !!$('#toasts .toast') && $('#toasts .toast').textContent.indexOf('لینک مقاله کپی شد') !== -1 && $('#pageRoot [data-copy-url] span').textContent === 'کپی شد ✓', String(copied) + ' | ' + ($('#toasts .toast') ? $('#toasts .toast').textContent : 'no toast'));
  copied = null; $('#pageRoot [data-share-url]').click(); await sleep(40);
  check('اشتراک‌گذاری بدون Web Share (jsdom) → همان fallback کپی با آدرس مطلق', copied === 'https://darsbox.test/articles/jsdom-article' && $$('#toasts .toast').length >= 1);
  w.history.back(); await sleep(80);
  check('Back → فهرست مقالات (پاکت)؛ راه‌انداز صفحه دوباره بدون خطا اجرا شد', w.location.pathname === '/articles' && !!$('#pageRoot .articles-page[data-articles="list"]') && $$('#pageRoot .article-card').length === 1);
  check('بدون خطای JS در کل سناریو', errors.length === 0, errors.join(' | ').slice(0, 300));
}
/* ================================================== ۵) پنل مدیریت مقالات: ویرایشگر سبک (همگام‌سازی، دکمه‌ها)، اسلاگ خودکار، شمارندهٔ نویسه، پیش‌نمایش سمت سرور */
{
  console.log('\n== پنل مدیریت مقالات: ویرایشگر متن، اسلاگ خودکار، شمارنده، پیش‌نمایش ==');
  const log = [];
  const routes = {
    '/admin/articles/preview': { body: JSON.stringify({ ok: true, html: '<p>متن پیش‌نمایش پاک‌سازی‌شده</p>', words: 42, reading_minutes: 1, toc: [{ id: 'sec-1', level: 2, text: 'تیتر' }], message: 'پیش‌نمایش به‌روز شد.' }) },
  };
  const { w, errors, boot } = makeDom(read('admin_article_form.html'), 'https://darsbox.test/admin/articles/new', log, routes);
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'admin-articles.js']);
  await sleep(50);
  const d = w.document; const $ = (s) => d.querySelector(s); const $$ = (s) => Array.from(d.querySelectorAll(s));
  check('بدون خطای JS در بارگذاری فرم', errors.length === 0, errors.join(' | '));
  // ویرایشگر فعال شد؛ textarea مخفی شد؛ contenteditable نمایان
  const editor = $('[data-editor]'); const area = $('[data-editor-area]'); const src = $('[data-editor-source]');
  check('ویرایشگر فعال شد (کلاس is-enhanced روی کانتینر؛ textarea مخفی)', !!editor && editor.classList.contains('is-enhanced'));
  // همگام‌سازی محتوای contenteditable → textarea
  area.innerHTML = '<p>سلام <strong>دنیا</strong></p>'; area.dispatchEvent(new w.Event('input', { bubbles: true }));
  check('همگام‌سازی contenteditable → textarea (محتوا با تگ‌ها)', src.value.indexOf('<strong>دنیا</strong>') !== -1, src.value);
  // دکمهٔ پررنگ: بدون execCommand (jsdom) نباید بترکد؛ با DOM دستی اعمال می‌شود؟ نه — فقط نباید خطا دهد
  let threw = false; try { $('[data-cmd="bold"]').click(); } catch (e) { threw = true; }
  check('کلیک دکمهٔ ابزار بدون execCommand خطا نمی‌اندازد', !threw);
  // شمارندهٔ واژه به‌روز می‌شود
  area.innerHTML = '<p>یک دو سه چهار پنج شش</p>'; area.dispatchEvent(new w.Event('input', { bubbles: true }));
  check('شمارش واژه‌ها با ارقام فارسی به‌روز شد (۶ واژه)', $('[data-words]').textContent.indexOf(w.SN.fa('6')) !== -1, $('[data-words]').textContent);
  // اسلاگ خودکار از عنوان (فقط وقتی اسلاگ دست‌نخورده)
  const title = $('[data-slug-source]'); const slug = $('[data-slug-target]');
  title.value = 'Deep Work Session'; title.dispatchEvent(new w.Event('input', { bubbles: true }));
  check('اسلاگ خودکار از عنوان (deep-work-session)', slug.value === 'deep-work-session', slug.value);
  slug.value = 'my-custom-slug'; slug.dispatchEvent(new w.Event('input', { bubbles: true }));
  title.value = 'Deep Work Session Again'; title.dispatchEvent(new w.Event('input', { bubbles: true }));
  check('اسلاگ دستی بعد از ویرایش دستی عنوان بازنویسی نمی‌شود', slug.value === 'my-custom-slug', slug.value);
  // شمارندهٔ نویسهٔ خلاصه با ارقام فارسی
  const sum = $('#f_summary'); sum.value = 'سلام'; sum.dispatchEvent(new w.Event('input', { bubbles: true }));
  check('شمارندهٔ نویسهٔ خلاصه با ارقام فارسی به‌روز شد (۴)', $('#sum_count').textContent.trim() === w.SN.fa('4'), $('#sum_count').textContent);
  // پیش‌نمایش سمت سرور → fetch به /admin/articles/preview و نمایش کارت
  $('[data-preview-btn]').click(); await sleep(40);
  const card = $('[data-preview-card]'); const meta = $('[data-preview-meta]');
  check('پیش‌نمایش → POST fetch به /admin/articles/preview و یک بار صدا زد', log.filter((c) => c.key === '/admin/articles/preview').length === 1);
  check('پیش‌نمایش → کارت نمایان و HTML پاک‌سازی‌شدهٔ سرور در آن', card.hidden === false && $('[data-preview-body]').innerHTML.indexOf('پیش‌نمایش') !== -1);
  check('پیش‌نمایش → متای واژه/زمان با ارقام فارسی (۴۲ واژه)', meta.textContent.indexOf(w.SN.fa('42')) !== -1, meta.textContent);
  check('بدون خطای JS در کل سناریو', errors.length === 0, errors.join(' | ').slice(0, 300));
}

/* ================================================== ۶) سیستم تب‌های متحرک (Animated Tabs): تنظیمات، پروفایل، صفحه‌کلید RTL، یادآوری و تاریخچه */
{
  console.log('\n== تب‌های متحرک (Animated Tabs): تنظیمات ۶بخشی و پروفایل بدون درخواست شبکه، صفحه‌کلید RTL، یادآوری sessionStorage، Back/Forward ==');
  const log = [];
  const navLogs = (arr) => arr.filter((c) => c.key.indexOf('/api/') === -1);
  const { w, errors, boot } = makeDom(read('settings.html'), 'https://darsbox.test/settings', log, {});
  boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'settings.js']);
  await sleep(40);
  const d = w.document; const $ = (s) => d.querySelector(s); const $$ = (s) => Array.from(d.querySelectorAll(s));
  const nav = $('.settings-tabs[data-tabs-animated]');
  check('تنظیمات: نوار تب متحرک با کلاس is-ready (پس از رندر اول) و ۶ پنل با فقط «حساب کاربری» نمایان', !!nav && nav.classList.contains('is-ready') && $$('.settings-body > .tab-panel').length === 6 && !$('#set-account').hidden && $('#set-security').hidden && nav.style.getPropertyValue('--tab-n') === '6' && nav.style.getPropertyValue('--tab-i') === '0');
  // کلیک روی تب امنیت → بدون درخواست شبکهٔ تب/صفحه، پنل عوض می‌شود، آدرس ?s=security، sessionStorage ذخیره می‌شود
  $('#set-tab-security').click(); await sleep(30);
  check('کلیک تب «امنیت و نشست‌ها»: بدون fetch صفحه، پنل نمایان، آدرس ?s=security، --tab-i=2 و ARIA درست', navLogs(log).length === 0 && !$('#set-security').hidden && $('#set-account').hidden && w.location.search === '?s=security' && nav.style.getPropertyValue('--tab-i') === '2' && $('#set-tab-security').getAttribute('aria-selected') === 'true' && $('#set-tab-security').getAttribute('tabindex') === '0' && $('#set-tab-account').getAttribute('aria-selected') === 'false' && $('#set-tab-account').getAttribute('tabindex') === '-1' && w.sessionStorage.getItem('darsbox.tab.settings.sec') === 'security');
  // کلیک دوباره روی همان تب فعال → هیچ کار اضافه / تاریخچهٔ تکراری ندارد
  const hLen = w.history.length;
  $('#set-tab-security').click(); await sleep(20);
  check('کلیک مجدد روی تب فعال: بدون درخواست تکراری و بدون افزودن تاریخچهٔ اضافه', navLogs(log).length === 0 && w.history.length === hLen);
  // ناوبری صفحه‌کلید RTL: ArrowLeft → تب بعدی (notifications, idx=3)؛ ArrowRight → برگشت (security, idx=2)؛ End → آخرین (app, idx=5)؛ Home → اولین (account, idx=0)
  $('#set-tab-security').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true })); await sleep(20);
  check('صفحه‌کلید RTL (ArrowLeft): حرکت به تب بعدی «اعلان‌ها» و فوکوس روی آن', !$('#set-notifications').hidden && d.activeElement === $('#set-tab-notifications') && w.location.search === '?s=notifications');
  $('#set-tab-notifications').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'End', bubbles: true })); await sleep(20);
  check('صفحه‌کلید (End): پرش به آخرین تب «اپلیکیشن» (?s=app)', !$('#set-app').hidden && d.activeElement === $('#set-tab-app') && w.location.search === '?s=app');
  $('#set-tab-app').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Home', bubbles: true })); await sleep(20);
  check('صفحه‌کلید (Home): پرش به اولین تب «حساب کاربری» (?s=account)', !$('#set-account').hidden && d.activeElement === $('#set-tab-account') && w.location.search === '?s=account');
  // Back در تاریخچه → برگشت درون‌صفحه‌ای به ?s=app بدون درخواست شبکه
  w.history.back(); await sleep(40);
  check('Back مرورگر روی تب درون‌صفحه‌ای: برگشت به «اپلیکیشن» بدون fetch', navLogs(log).length === 0 && !$('#set-app').hidden && $('#set-account').hidden && w.location.search === '?s=app');
  check('بدون خطای JS در سناریوی تنظیمات', errors.length === 0, errors.join(' | '));

  // یادآوری تب از sessionStorage در بارگذاری تازهٔ /profile بدون پارامتر ?tab
  const pLog = [];
  const pDom = makeDom(read('profile.html'), 'https://darsbox.test/profile', pLog, {});
  pDom.w.sessionStorage.setItem('darsbox.tab.profile.main', 'achievements');
  pDom.boot(['api.js', 'motion.js', 'nav.js', 'tabs.js', 'app.js', 'profile.js']);
  await sleep(40);
  const pd = pDom.w.document;
  check('پروفایل: بازیابی خودکار تب «دستاوردها» از sessionStorage بدون درخواست شبکه و همگام‌سازی ?tab=achievements با replaceState', navLogs(pLog).length === 0 && !pd.getElementById('prof-achievements').hidden && pd.getElementById('prof-analysis').hidden && pDom.w.location.search === '?tab=achievements');
  pd.getElementById('prof-tab-analysis').click(); await sleep(30);
  check('پروفایل: تعویض به «تحلیل‌گر» بدون درخواست شبکه و نمایش نوار بازهٔ زمانی متحرک', navLogs(pLog).length === 0 && !pd.getElementById('prof-analysis').hidden && pd.getElementById('prof-achievements').hidden && !!pd.getElementById('profper-tab-this_week') && pDom.errors.length === 0, pDom.errors.join(' | '));
}

console.log('\n----------------------------------------\nPASS: ' + pass + '   FAIL: ' + fail + (fails.length ? '\n - ' + fails.join('\n - ') : ''));
process.exit(fail === 0 ? 0 : 1);
