// یکسان‌بودن schema تولید (api/schema.sql — MySQL) با schema تست (tests/php/schema.sqlite.sql — SQLite)
// اگر ستونی در یکی باشد و در دیگری نه، این تست شکست می‌خورد ⇒ منطقی که با SQLite تست شده دقیقاً همان ستون‌های MySQL را پوشش می‌دهد.
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const read = (p) => readFileSync(join(root, p), 'utf8');

/** استخراج { table: [columns] } از یک فایل DDL (MySQL یا SQLite) */
function parseTables(sql) {
  sql = sql.replace(/--[^\n]*/g, '');          // کامنت‌های -- حذف می‌شوند (ممکن است ویرگول/کلمه داشته باشند)
  const tables = {};
  const re = /CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?\s*\(([\s\S]*?)\)\s*(?:ENGINE|;|$)/g;
  let m;
  while ((m = re.exec(sql))) {
    const name = m[1];
    const body = m[2];
    const cols = [];
    // خروجی‌های چندخطی را به خطوط منطقی می‌شکنیم (عمق پرانتز را در نظر می‌گیریم)
    let depth = 0, cur = '';
    for (const ch of body) {
      if (ch === '(') depth++;
      if (ch === ')') depth--;
      if (ch === ',' && depth === 0) { cols.push(cur.trim()); cur = ''; continue; }
      cur += ch;
    }
    if (cur.trim()) cols.push(cur.trim());
    const columns = [];
    const constraints = [];
    for (const c of cols) {
      const first = c.split(/\s+/)[0].replace(/`/g, '');
      if (/^(PRIMARY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN|CHECK)$/i.test(first)) { constraints.push(c); continue; }
      columns.push(first);
    }
    tables[name] = { columns, constraints, bodies: cols };
  }
  return tables;
}

let n = 0, failed = 0;
const ok = (cond, msg) => { n++; if (cond) console.log('✓', msg); else { failed++; console.log('✗', msg); } };

const mysql = parseTables(read('api/schema.sql'));
const sqlite = parseTables(read('tests/php/schema.sqlite.sql'));

const WANT = ['sn_users', 'sn_auth_tokens', 'sn_groups', 'sn_group_members', 'sn_join_requests', 'sn_messages', 'sn_break_requests', 'sn_plans', 'sn_plan_days', 'sn_plan_slots', 'sn_tasks', 'sn_sessions', 'sn_daily_stats', 'sn_presence', 'sn_learned', 'sn_celebrations', 'sn_throttle'];
ok(Object.keys(mysql).length === WANT.length, `MySQL: ${Object.keys(mysql).length} جدول درست parsing شد`);
ok(WANT.every((t) => mysql[t]), 'MySQL: همهٔ ۱۶ جدول مورد انتظار وجود دارد: ' + WANT.join(', '));
ok(WANT.every((t) => sqlite[t]), 'SQLite: همهٔ ۱۶ جدول آینه وجود دارد');

for (const t of WANT) {
  const a = mysql[t].columns, b = sqlite[t].columns;
  ok(a.join(',') === b.join(','), `${t}: ستون‌ها یکسان و هم‌ترتیب (${a.length} ستون)`);
}

// کلیدهای خارجی: نام و هدف در MySQL باید با SQLite یکی باشد
function fks(tables) {
  const out = new Set();
  for (const [t, v] of Object.entries(tables)) for (const c of v.constraints) {
    const m = c.match(/FOREIGN KEY\s*\((\w+)\)\s*REFERENCES\s*(\w+)\s*\((\w+)\)/i);
    if (m) out.add(`${t}.${m[1]}→${m[2]}.${m[3]}`);
  }
  return out;
}
const fkm = fks(mysql), fksq = fks(sqlite);
ok(fkm.size === 22 && fksq.size === 22, `۲۲ کلید خارجی در هر دو schema (MySQL: ${fkm.size}, SQLite: ${fksq.size})`);
ok([...fkm].every((x) => fksq.has(x)) && [...fksq].every((x) => fkm.has(x)), 'اهداف کلیدهای خارجی یکسان');

// کلیدهای اصلی و یکتا
// PRIMARY KEY: در سطح جدول (هر دو) یا درون‌خطی روی ستون (SQLite)
function pk(tables, t) {
  const tl = (tables[t].constraints.find((c) => /^PRIMARY KEY/i.test(c)) || '').match(/\(([^)]*)\)/)?.[1];
  if (tl) return tl.replace(/\s/g, '');
  const bodies = tables[t].bodies.filter((b) => /\bPRIMARY KEY\b/i.test(b));
  return bodies.map((b) => b.split(/\s+/)[0]).join(',');
}
const expectPK = { sn_users: 'id', sn_auth_tokens: 'seq', sn_groups: 'id', sn_group_members: 'group_id,user_id', sn_join_requests: 'id', sn_messages: 'seq', sn_break_requests: 'id', sn_plans: 'user_id', sn_plan_days: 'id', sn_plan_slots: 'id', sn_tasks: 'id', sn_sessions: 'id', sn_daily_stats: 'date_key,user_id', sn_presence: 'user_id', sn_learned: 'id', sn_celebrations: 'date_key', sn_throttle: 'bucket' };
ok(WANT.every((t) => pk(mysql, t) === expectPK[t]), 'MySQL: PRIMARY KEYها مطابق طرح');
ok(WANT.every((t) => pk(sqlite, t) === expectPK[t]), 'SQLite: PRIMARY KEYها مطابق طرح');

// ایمنی: schema هیچ دستور مخربی ندارد
const ddl = read('api/schema.sql').replace(/--[^\n]*/g, '');
ok(!/^\s*(DROP|TRUNCATE|ALTER|DELETE|UPDATE|INSERT|REPLACE)\b/im.test(ddl), 'schema.sql بدون دستور مخرب در سطح statement (DROP/TRUNCATE/ALTER/DELETE/UPDATE/INSERT)');
ok(!/CREATE\s+DATABASE|USE\s+\w/i.test(ddl), 'schema.sql بدون CREATE DATABASE/USE (سازگار با هاست اشتراکی)');
ok((ddl.match(/ENGINE=InnoDB/g) || []).length === 17, 'همهٔ جداول InnoDB (پشتیبانی از FK/تراکنش)');
ok((ddl.match(/utf8mb4_unicode_ci/g) || []).length === 17, 'همهٔ جداول utf8mb4_unicode_ci');

console.log(failed ? `\n✗ ${failed} مورد از ${n} ناموفق` : `\n✓ همهٔ ${n} بررسی گذشت`);
process.exit(failed ? 1 : 0);
