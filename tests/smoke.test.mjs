/* تست دود (smoke test) منطق سایت بدون مرورگر — اجرا: node tests/smoke.test.mjs */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import assert from 'node:assert/strict';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const files = ['quotes', 'utils', 'avatar', 'store', 'clock', 'planner', 'desk', 'leaderboard', 'assistant'];
const code = files.map((f) => readFileSync(join(root, 'assets/js', `${f}.js`), 'utf8')).join('\n;\n');

// ---------------------------------------------------------------- stubs مرورگر
const mem = new Map();
const localStorage = {
  getItem: (k) => (mem.has(k) ? mem.get(k) : null),
  setItem: (k, v) => mem.set(k, String(v)),
  removeItem: (k) => mem.delete(k),
};
const elementStub = () => {
  const el = { style: {}, dataset: {}, isConnected: true, classList: { add() {}, remove() {}, toggle() {}, contains() { return false; } }, children: [], value: '', textContent: '', innerHTML: '' };
  el.querySelector = () => null; el.querySelectorAll = () => []; el.appendChild = () => el; el.remove = () => {}; el.contains = () => false; el.addEventListener = () => {};
  return el;
};
const document = { addEventListener() {}, createElement: elementStub, querySelector: () => null, querySelectorAll: () => [], body: elementStub(), hidden: false, title: '' };
const window = { addEventListener() {}, crypto: globalThis.crypto, location: { hash: '' } };
globalThis.localStorage = localStorage; globalThis.document = document; globalThis.window = window;
globalThis.location = window.location;
globalThis.requestAnimationFrame = () => 0; globalThis.cancelAnimationFrame = () => {};
Object.defineProperty(globalThis, 'navigator', { value: { clipboard: { writeText: async () => {} } }, configurable: true });
globalThis.innerHeight = 800; globalThis.innerWidth = 1200;

const load = new Function(`${code}\n;return { U, Store, Clock, Planner, Desk, Leaderboard, Assistant, Avatar, QUOTES };`);
const { U, Store, Clock, Planner, Desk, Leaderboard, Assistant, Avatar, QUOTES } = load();

let passed = 0;
const test = async (name, fn) => { try { await fn(); passed++; console.log(`✓ ${name}`); } catch (e) { console.error(`✗ ${name}\n  ${e.message}`); process.exitCode = 1; } };

// ---------------------------------------------------------------- تاریخ شمسی و زمان
await test('تاریخ شمسی: ۲۰۲۴-۰۳-۲۰ = ۱ فروردین ۱۴۰۳', () => {
  const [jy, jm, jd] = U.toJalali(new Date(2024, 2, 20));
  assert.deepEqual([jy, jm, jd], [1403, 1, 1]);
  assert.equal(U.fmtJalali(new Date(2024, 2, 20), false), '۱ فروردین ۱۴۰۳');
  assert.equal(U.WEEKDAYS_FA[U.weekdayIndex(new Date(2024, 2, 20))], 'چهارشنبه');
  assert.equal(U.WEEKDAYS_FA[U.weekdayIndex(new Date(2026, 11, 2))], 'چهارشنبه', 'امروز: ۲ دسامبر ۲۰۲۶ = چهارشنبه');
});
await test('اعداد فارسی و قالب زمان', () => {
  assert.equal(U.fa(1234), '۱۲۳۴'); assert.equal(U.en('۱۲۳۴'), '1234');
  assert.equal(U.fmtHMS(3661), '۱:۰۱:۰۱'); assert.equal(U.fmtHM(3661), '۱:۰۱'); assert.equal(U.fmtDur(3661), '۱ ساعت و ۱ دقیقه');
  assert.equal(U.minToTime(8 * 60 + 5), '08:05'); assert.equal(U.timeToMin('08:05'), 485);
});
await test('ساعت دقیق: elapsed همیشه از ساعت سیستم', () => {
  const start = Date.now() - 5000;
  assert.ok(Math.abs(Clock.elapsed(start) - 5000) < 50);
});
await test('۳۶۶ جملهٔ انگیزشی بارگذاری شده', () => { assert.equal(QUOTES.length, 366); assert.ok(QUOTES.every((q) => q.length > 5)); });

// ---------------------------------------------------------------- فروشگاه
Store.load();
await test('ثبت‌نام، ورود و خروج', async () => {
  const r = await Store.register({ username: 'ali', name: 'علی', pass: '1234', grade: 'دهم' });
  assert.ok(r.ok, r.error);
  assert.equal((await Store.login('ali', 'bad')).ok, false);
  assert.ok((await Store.login('ALI', '1234')).ok);
  assert.equal(Store.me().name, 'علی');
  assert.equal((await Store.register({ username: 'ali', name: 'x', pass: '1234' })).ok, false, 'نام کاربری تکراری');
});
const me = () => Store.me();
await test('گروه: ساخت با کد یکتا، درخواست، تأیید مدیر', async () => {
  const aliId = me().id;
  const other = await Store.register({ username: 'sara2', name: 'سارا ۲', pass: '1234' });   // ثبت‌نام → ورود خودکار به‌عنوان سارا
  assert.equal(me().id, other.id);
  const g = Store.createGroup({ name: 'تست گروه', desc: '', conditions: { minDailyMin: 60 } }, aliId);
  assert.match(g.code, /^SN-[A-Z2-9]{5}$/);
  assert.ok(Store.requestJoin(g.id, other.id, ''));
  assert.equal(Store.pendingOf(other.id).length, 1);
  Store.decideJoin(g.id, other.id, true);
  assert.ok(Store.group(g.id).memberIds.includes(other.id));
  assert.equal(Store.groupsOf(other.id)[0].id, g.id);
  assert.ok((await Store.login('ali', '1234')).ok);   // برگشت به حساب علی
  assert.equal(me().id, aliId);
});
await test('جلسهٔ مطالعه: دقیقه‌ها در آمار روز و هفته', () => {
  const start = Date.now() - 25 * 60000;
  const m = Store.addSession(me().id, { start, end: Date.now(), groupId: null });
  assert.equal(m, 25);
  assert.equal(Store.dayMinutes(me().id), 25);
  assert.equal(Store.daySessions(me().id), 1);
  assert.equal(Store.weekMinutes(me().id), 25);
});

// ---------------------------------------------------------------- برنامه‌ریز هوشمند
const baseWiz = () => ({
  tasks: [{ title: 'تمرین فصل ۳ ریاضی', subject: 'ریاضی', hours: 3, priority: 3, due: '2' }, { title: 'خلاصهٔ زیست', subject: 'زیست‌شناسی', hours: 2, priority: 2, due: '' }],
  exam: { has: true, subject: 'فیزیک', dayOffset: 5, tests: 60, testMin: 1.5, samples: 2, sampleMin: 60, reviews: 2 },
  avail: [3, 3, 3, 3, 3, 4, 4], slots: ['afternoon', 'evening'], sessionLen: 45, breakLen: 10, energy: 'afternoon', strategy: 'auto',
  days: Array.from({ length: 7 }, (_, i) => { const d = new Date(); d.setDate(d.getDate() + i); return d; }),
});
await test('برنامه‌ریز: امتحان → تست‌ها به جلسه تقسیم می‌شوند و قبل از امتحان تمام می‌شوند', () => {
  const p = Planner.buildPlan(baseWiz());
  const tests = p.days.flatMap((d) => d.slots).filter((s) => s.kind === 'test');
  const samples = p.days.flatMap((d) => d.slots).filter((s) => s.kind === 'sample');
  const reviews = p.days.flatMap((d) => d.slots).filter((s) => s.kind === 'review');
  assert.equal(tests.length, 2, '۶۰ تست × ۱٫۵ دقیقه = ۹۰ دقیقه → ۲ جلسهٔ ۴۵ دقیقه‌ای');
  assert.equal(samples.length, 2, 'هر نمونه‌سوال در یک نشست پیوسته'); assert.ok(samples.every((x) => x.minutes === 60)); assert.equal(reviews.length, 2);
  const examDay = U.addDays(U.todayKey(), 5);
  assert.ok(p.days.every((d) => d.date < examDay), 'همهٔ جلسه‌ها قبل از روز امتحان');
  assert.equal(p.horizonLabel.includes('روز'), true);
  assert.ok(p.notes.some((n) => n.includes('تصمیم هوش مصنوعی')));
});
await test('برنامه‌ریز: حجم کم → تصمیم «یک روز»', () => {
  const w = baseWiz(); w.exam.has = false; w.tasks = [{ title: 'لغت زبان', subject: 'زبان انگلیسی', hours: 1.5, priority: 1, due: '' }];
  const p = Planner.buildPlan(w);
  assert.equal(p.days.length, 1); assert.equal(p.days[0].date, U.todayKey()); assert.equal(p.strategy, 'oneday');
});
await test('برنامه‌ریز: زمان‌ها پیوسته و داخل بازه‌های انتخابی', () => {
  const w = baseWiz(); w.strategy = 'spread';
  const p = Planner.buildPlan(w);
  for (const d of p.days) {
    let prev = null;
    for (const s of d.slots) {
      assert.ok(U.timeToMin(s.end) > U.timeToMin(s.start));
      if (prev !== null) assert.equal(U.timeToMin(s.start), prev, 'شروع جلسه = پایان قبلی (بدون هم‌پوشانی)');
      prev = U.timeToMin(s.end);
      assert.ok(U.timeToMin(s.start) >= 16 * 60, `جلسه در بازهٔ عصر/شب: ${s.start}`);
    }
  }
});
await test('برنامه‌ریز: کارهای امروز روی میز می‌نشیند', () => {
  const w = baseWiz(); w.strategy = 'spread';
  const p = Planner.buildPlan(w);
  Store.savePlan(me().id, p);
  const today = Store.dayTasks(me().id, U.todayKey());
  assert.ok(today.length > 0);
  const t = Store.addTask(me().id, { title: 'مرور فرمول‌ها', minutes: 20 });
  assert.equal(Store.dayTasks(me().id, U.todayKey()).length, today.length + 1);
  Store.setTaskDone(me().id, t.id, true);
  assert.ok(Store.dayTasks(me().id, U.todayKey()).find((x) => x.id === t.id).done);
  Store.removeTask(me().id, t.id);
  assert.equal(Store.dayTasks(me().id, U.todayKey()).length, today.length);
});

// ---------------------------------------------------------------- فیلتر فحش و دستیار
await test('فیلتر فحش: پیام بد گرفته می‌شود، پیام عادی رد می‌شود', () => {
  assert.equal(Desk.filter('سلام بچه‌ها، بریم درس بخونیم').flagged, false);
  assert.equal(Desk.filter('تو یه کس هستی').flagged, true);
  assert.equal(Desk.filter('احمق').flagged, true);
});
await test('دستیار: راهنمای سایت، درس، ماشین‌حساب', () => {
  const site = Assistant.respond('چطور گروه مطالعه بسازم؟');
  assert.ok(site.text.includes('SN-'), site.text);
  assert.ok(Assistant.respond('جدول تناوبی را توضیح بده').text.includes('تناوبی'));
  assert.ok(Assistant.respond('استراحت گروهی چطوره؟').text.includes('مدیر'));
  const lesson = Assistant.respond('قوانین نیوتن رو بگو');
  assert.ok(lesson.text.includes('F = m·a'), lesson.text.slice(0, 80));
  const math = Assistant.respond('۱۲ × ۷ + ۳');
  assert.ok(math.text.includes('۸۷'), math.text);
  assert.equal(Assistant.respond('سلام').text.includes('سلام'), true);
});
await test('دستیار: یادگیری با تأیید (یاد بده: پرسش = پاسخ)', () => {
  const r = Assistant.respond('یاد بده: پایتخت فرانسه = پاریس');
  assert.ok(r.text.includes('بله'), r.text);
  const ok = Assistant.respond('بله');
  assert.ok(ok.text.includes('یاد گرفتم'));
  assert.equal(Store.learned(me().id).length, 1);
  const recall = Assistant.respond('پایتخت فرانسه کجاست؟');
  assert.ok(recall.text.includes('پاریس'), recall.text);
  const no = Assistant.respond('یاد بده: x = y'); Assistant.respond('نه');
  assert.equal(Store.learned(me().id).length, 1, 'با «نه» ذخیره نمی‌شود');
});

// ---------------------------------------------------------------- نفرات برتر
await test('نفرات برتر: رتبه‌بندی نزولی بر اساس دقیقه‌های امروز', () => {
  Store.addSession(me().id, { start: Date.now() - 500 * 60000, end: Date.now() });
  const rows = Leaderboard.compute(U.todayKey(), 'today');
  assert.ok(rows.length >= 5, 'شامل نمونه‌ها');
  for (let i = 1; i < rows.length; i++) assert.ok(rows[i - 1].minutes >= rows[i].minutes);
  assert.equal(rows[0].user.id, me().id, 'کاربر با ۵۲۵ دقیقه صدر است');
  const top3 = rows.slice(0, 3); assert.equal(top3.length, 3);
});
await test('آواتار: SVG شخصیت و صحنه ساخته می‌شود', () => {
  assert.ok(Avatar.character({ skin: 1, hair: 2 }).includes('<svg'));
  assert.ok(Avatar.scene(Store.defaultAvatar('ali')).includes('Study Nest'));
  assert.ok(Avatar.chip({}, 40, 'علی').includes('avatar-chip'));
});

console.log(`\n${passed} تست گذشت.`);
