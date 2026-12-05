<?php /** @var string $brand @var string $home — صفحهٔ آفلاین DarsBox: خودکفا (بدون دارایی خارجی) تا Service Worker بتواند آن را همیشه نشان دهد */ ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<title>آفلاین · <?= e($brand) ?></title>
<style>
  :root { --primary:#6d28d9; --accent:#f97316; --text:#1e1b2e; --muted:#6b6784; }
  * { box-sizing:border-box; }
  body { margin:0; min-height:100vh; display:grid; place-items:center; padding:20px; font-family:'Mahoor','Vazirmatn','Segoe UI',Tahoma,sans-serif; color:var(--text); background:radial-gradient(900px 500px at 50% 30%,#f5f3ff 0%,#fff 60%); }
  .wrap { width:min(440px,100%); text-align:center; }
  .mark { width:84px; height:84px; margin:0 auto 14px; border-radius:22px; background:linear-gradient(135deg,#7c3aed,#6d28d9 55%,#f97316); display:grid; place-items:center; box-shadow:0 16px 40px rgba(109,40,217,.25); position:relative; }
  .mark::before { content:''; width:40px; height:30px; border-radius:4px 4px 10px 10px; background:rgba(255,255,255,.95); clip-path:polygon(0 20%,50% 0,100% 20%,100% 100%,50% 80%,0 100%); }
  .mark::after { content:''; position:absolute; top:-6px; inset-inline-end:-6px; width:26px; height:26px; border-radius:50%; background:#fff; border:3px solid var(--accent); }
  h1 { font-size:1.5rem; margin:0 0 6px; }
  p { color:var(--muted); line-height:1.8; margin:0 0 20px; }
  .btn { display:inline-flex; align-items:center; gap:8px; padding:12px 22px; border-radius:999px; background:linear-gradient(135deg,#7c3aed,#6d28d9); color:#fff; font-weight:700; text-decoration:none; box-shadow:0 6px 16px rgba(109,40,217,.25); }
  .btn:active { transform:scale(.98); }
  small { display:block; margin-top:18px; color:var(--muted); font-size:.8rem; }
  @media (prefers-reduced-motion: no-preference) { .wrap { animation:rise .5s cubic-bezier(.16,1,.3,1) both; } @keyframes rise { from { opacity:0; transform:translateY(12px);} to { opacity:1; transform:none;} } }
</style>
</head>
<body>
  <div class="wrap">
    <div class="mark" aria-hidden="true"></div>
    <h1>اینترنت قطع است</h1>
    <p>الان به سرور <?= e($brand) ?> وصل نیستیم. صفحه‌های عمومی از حافظهٔ دستگاه نمایش داده می‌شوند؛ برای سالن مطالعه، ثبت زمان و گفتگو باید دوباره آنلاین شوی.</p>
    <a class="btn" href="<?= e($home) ?>">تلاش دوباره</a>
    <small>وقتی اتصال برگردد، خودکار همگام می‌شوی.</small>
  </div>
</body>
</html>
