// Study Nest — پیش‌نمایش محلی با PHP-WASM + SQLite (فقط توسعه؛ روی هاست لازم نیست)
//   npm i @php-wasm/node && node server.mjs [port]
// همهٔ مسیرها (به‌جز /assets و /uploads) به tools/preview/bootstrap.php می‌روند؛ آن فایل index.php را اجرا می‌کند.
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, createNodeFsMountHandler } from '@php-wasm/node';

const ROOT = process.env.SN_ROOT || '/home/user/my-first-proje';
const PORT = Number(process.env.PORT || process.argv[2] || 8080);
const DATA_DIR = '/tmp/sn-preview';
fs.mkdirSync(path.join(DATA_DIR, 'sessions'), { recursive: true });
fs.mkdirSync(path.join(DATA_DIR, 'storage', 'logs'), { recursive: true });

const php = new PHP(await loadNodeRuntime('8.0', { emscriptenOptions: { processId: 7 } }));
await php.mount('/site', createNodeFsMountHandler(ROOT));
await php.mount('/preview', createNodeFsMountHandler(DATA_DIR));

const MIME = { '.css': 'text/css; charset=utf-8', '.js': 'application/javascript; charset=utf-8', '.webmanifest': 'application/manifest+json; charset=utf-8', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.png': 'image/png', '.svg': 'image/svg+xml', '.woff2': 'font/woff2', '.woff': 'font/woff', '.ico': 'image/x-icon', '.html': 'text/html; charset=utf-8', '.json': 'application/json' };
const RIBBON = '<div style="position:fixed;bottom:10px;left:10px;z-index:99999;background:#1e1b2e;color:#fff;font:12px Tahoma,sans-serif;padding:6px 10px;border-radius:8px;direction:rtl">پیش‌نمایش محلی (PHP-WASM + SQLite) — داده‌ها نمونه‌اند</div>';

function safeFile(rel) {
  const p = path.normalize(path.join(ROOT, rel));
  return p.startsWith(ROOT) && fs.existsSync(p) && fs.statSync(p).isFile() ? p : null;
}

let queue = Promise.resolve();
const server = http.createServer((req, res) => {
  const chunks = [];
  req.on('data', (c) => chunks.push(c));
  req.on('end', () => {
    const body = Buffer.concat(chunks);
    queue = queue.then(() => handle(req, body, res)).catch((e) => { res.writeHead(500); res.end('preview error: ' + e.message); });
  });
});

async function handle(req, body, res) {
  const url = new URL(req.url, 'http://' + (req.headers.host || 'localhost'));
  const pathname = decodeURIComponent(url.pathname);
  // فایل‌های ایستا
  if (/^\/(assets|uploads)\//.test(pathname) || pathname === '/favicon.ico' || pathname === '/sw.js') {
    const rel = pathname === '/favicon.ico' ? 'assets/img/favicon.svg' : pathname.slice(1);
    const file = safeFile(rel);
    if (file) { res.writeHead(200, { 'Content-Type': MIME[path.extname(file).toLowerCase()] || 'application/octet-stream', 'Cache-Control': 'no-cache' }); return res.end(fs.readFileSync(file)); }
    res.writeHead(404); return res.end('not found');
  }
  const headers = {};
  for (const [k, v] of Object.entries(req.headers)) { if (!['host', 'connection', 'content-length', 'accept-encoding'].includes(k)) { headers[k] = Array.isArray(v) ? v[0] : v; } }
  headers['host'] = req.headers.host || 'localhost';
  const serverVars = { REQUEST_URI: req.url, REQUEST_METHOD: req.method, SCRIPT_NAME: '/index.php', HTTP_HOST: req.headers.host || 'localhost', HTTPS: 'on', REMOTE_ADDR: req.socket.remoteAddress || '127.0.0.1', SERVER_PORT: '443', CONTENT_TYPE: String(req.headers['content-type'] || '') };
  if (req.headers['x-requested-with']) { serverVars.HTTP_X_REQUESTED_WITH = String(req.headers['x-requested-with']); }
  if (req.headers['accept']) { serverVars.HTTP_ACCEPT = String(req.headers['accept']); }
  const out = await php.run({ scriptPath: '/site/tools/preview/bootstrap.php', relativeUri: req.url, method: req.method, headers, body: body.length ? new Uint8Array(body) : undefined, $_SERVER: serverVars, env: { SN_PREVIEW: '1' } });
  let text = typeof out.text === 'string' ? out.text : Buffer.from(out.bytes || []).toString('utf8');
  const errs = typeof out.errors === 'string' ? out.errors : Buffer.from(out.errors || []).toString('utf8');
  if (errs && errs.trim()) { console.error('[php]', errs.slice(0, 2000)); }
  const m = /\n--SN-HEADERS--\n([\s\S]*?)\n--SN-BODY--\n/.exec(text);
  let status = 200; let hdrs = {};
  if (m) { try { const j = JSON.parse(m[1]); status = j.status || 200; hdrs = j.headers || {}; } catch (e) { /* ignore */ } text = text.slice(m.index + m[0].length); }
  if (/^<html|^<!doctype/i.test(text.trim()) || (hdrs['Content-Type'] || '').includes('text/html')) { text = text.replace('</body>', RIBBON + '</body>'); }
  delete hdrs['Content-Length'];
  const h = {}; for (const [k, v] of Object.entries(hdrs)) { if (k.toLowerCase() === 'content-security-policy') { continue; } h[k] = v; } // در پیش‌نمایش CSP را نمی‌فرستیم (خروجی WASM)
  if (!h['Content-Type']) { h['Content-Type'] = 'text/html; charset=utf-8'; }
  res.writeHead(status, h);
  res.end(text);
}

server.listen(PORT, '0.0.0.0', () => console.log(`Study Nest preview on http://0.0.0.0:${PORT}`));
