<?php
/**
 * لندینگ DarsBox (درس باکس) — صفحهٔ اصلی مهمان‌ها
 * @var array|null $stats @var string $quote @var string $version @var array{android?: string, windows?: string} $downloads
 * هیرو (الگوی hero-app): نشان + تیتر + توضیح + دو CTA + کارت‌های دانلود (اندروید/ویندوز/نسخهٔ وب) + پیش‌نمایش قاب گوشی.
 * انیمیشن‌ها: Line Rise (.lr/.lr-in)، Text Reveal (.tr/.tr-in)، Word Rotate ([data-word-rotate])،
 * Scroll Reveal ([data-reveal] با --d برای تأخیر پلکانی)؛ تعریف در assets/css/motion.css و assets/js/motion.js
 */

$u = static fn(string $p): string => url($p);
// فایل‌های نصب (روی همین هاست؛ مسیرها در config/app.php): نسخهٔ اندروید و ویندوز — دکمه‌های دانلود هیرو
$dl_android = $downloads['android'] ?? '';
$dl_windows = $downloads['windows'] ?? '';
$features = [
    ['icon' => 'users', 'title' => 'اتاق‌های مطالعهٔ زنده', 'text' => 'اتاق‌های مطالعه با حضور لحظه‌ای اعضا؛ ببین چه کسی آنلاین است و چه کسی در حال مطالعه.'],
    ['icon' => 'timer', 'title' => 'ثبت دقیق زمان مطالعه', 'text' => 'با یک لمس شروع کن و وقتی تمام شد ببین هر جلسه چقدر بوده؛ همهٔ جلسه‌ها به آمار و رکوردهایت اضافه می‌شوند.'],
    ['icon' => 'calendar', 'title' => 'تقویم جلالی و برنامه‌ریز', 'text' => 'برنامهٔ هفتگی، کارهای روزانه، یادآور و شمارش معکوس آزمون با تقویم شمسی.'],
    ['icon' => 'chart', 'title' => 'تحلیل پیشرفت و دستاوردها', 'text' => 'نمودار هفتگی، رکوردها، روزهای پیاپی و نشان‌هایی که با مطالعهٔ واقعی باز می‌شوند.'],
    ['icon' => 'trophy', 'title' => 'رقابت و رتبه‌بندی', 'text' => 'رتبه‌بندی روزانهٔ هر اتاق و برترین‌ها؛ رقابتی سالم که به ادامه دادن کمک می‌کند.'],
    ['icon' => 'smartphone', 'title' => 'اپ، نه فقط سایت', 'text' => 'درس باکس را روی گوشی یا کامپیوتر نصب کن؛ سریع باز می‌شود و صفحه‌های عمومی آفلاین هم کار می‌کنند.'],
];
$steps = [
    ['n' => '۱', 'title' => 'حساب بساز', 'text' => 'ثبت‌نام چند ثانیه طول می‌کشد؛ بدون ایمیل، بدون هزینه.'],
    ['n' => '۲', 'title' => 'اتاقت را بساز یا join شو', 'text' => 'با کد اتاق به دوستت‌هایت بپیوند یا اتاق خصوصی خودت را بساز.'],
    ['n' => '۳', 'title' => 'شروع مطالعه را بزن', 'text' => 'تایمر شروع می‌شود، اعضا زنده می‌بینندت و در پایان، آمارت ثبت می‌شود.'],
];
?>
<a class="skip-link" href="#main">رفتن به محتوا</a>
<header class="ln-nav" id="lnNav">
  <div class="ln-container ln-nav-inner">
    <a class="ln-brand" href="<?= e($u('/')) ?>" aria-label="<?= e(brand('fa')) ?>">
      <?= brand_mark(38) ?>
      <span class="ln-brand-text"><strong><?= e(brand('fa')) ?></strong><small dir="ltr"><?= e(brand()) ?></small></span>
    </a>
    <nav class="ln-links" aria-label="بخش‌های صفحه">
      <a href="#features">امکانات</a><a href="#how">چطور کار می‌کند</a><a href="#live">مطالعه</a><a href="<?= e($u('/articles')) ?>">مقالات</a>
    </nav>
    <div class="ln-nav-actions">
      <button class="btn btn-ghost ln-install" type="button" data-install-btn><?= icon('download') ?> <span data-install-label>دانلود اپلیکیشن</span></button>
      <a class="btn btn-ghost" href="<?= e($u('/login')) ?>">ورود</a>
      <a class="btn btn-accent" href="<?= e($u('/register')) ?>">شروع یادگیری</a>
    </div>
  </div>
</header>

<main id="main">
  <!-- ============================== هیرو (الهام‌گرفته از الگوی hero-app: متن + CTA + کارت‌های دانلود، کنار قاب گوشی) ============================== -->
  <section class="ln-hero">
    <div class="ln-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span><span class="ln-grid"></span><span class="ln-glow"></span></div>
    <div class="ln-container ln-hero-grid">
      <div class="ln-hero-copy">
        <span class="ln-badge lr"><span class="lr-in" style="--i:0"><?= icon('sparkles') ?> درس باکس برای <span class="wr-slot" data-word-rotate="برنامه‌ریزی دقیق|مدیریت زمان|رقابت درسی|دنبال‌کردن پیشرفت" data-interval="2400">برنامه‌ریزی دقیق</span></span></span>
        <h1 class="ln-title" aria-label="هوشمندانه‌تر درس بخوان، هدفمندتر پیشرفت کن">
          <span class="tr"><span class="tr-in" style="--i:0">هوشمندانه‌تر درس بخوان،</span></span>
          <span class="tr"><span class="tr-in" style="--i:1"><em>هدفمندتر</em> پیشرفت کن</span></span>
        </h1>
        <p class="ln-sub lr"><span class="lr-in" style="--i:1">با درس‌باکس برنامه‌ریزی مطالعاتی، مدیریت زمان و رقابت درسی را در یک محیط یکپارچه تجربه کن و مسیر پیشرفتت را دقیق‌تر دنبال کن.</span></p>
        <div class="ln-cta lr"><span class="lr-in" style="--i:2">
          <a class="btn btn-accent btn-lg pressable" href="<?= e($u('/register')) ?>">شروع استفاده از درس‌باکس <?= icon('arrow-left') ?></a>
          <a class="btn btn-ghost btn-lg pressable" href="#download" data-dl-link><?= icon('download') ?> دانلود اپلیکیشن</a>
        </span></div>

        <?php /* بخش دانلود: فایل‌های نصب روی همان هاست (config/app.php → downloads)؛ دکمهٔ نسخهٔ وب (PWA) همان قابلیت قبلی «دانلود اپلیکیشن» است */ ?>
        <div class="ln-dl" id="download" data-reveal style="--d:3" aria-label="دانلود اپلیکیشن درس باکس">
          <div class="ln-dl-head"><strong><?= icon('download') ?> دانلود اپلیکیشن</strong><small>نسخهٔ مناسب دستگاهت را انتخاب کن</small></div>
          <div class="ln-dl-grid">
            <a class="ln-dl-card" href="<?= e($dl_android) ?>" download data-os="android" rel="noopener">
              <span class="ln-dl-ico"><?= icon('android') ?></span>
              <span class="ln-dl-text"><strong>نسخهٔ اندروید</strong><small>فایل نصب APK · گوشی و تبلت</small></span>
              <span class="ln-dl-action"><?= icon('download') ?> دریافت اندروید</span>
            </a>
            <a class="ln-dl-card" href="<?= e($dl_windows) ?>" download data-os="windows" rel="noopener">
              <span class="ln-dl-ico"><?= icon('monitor') ?></span>
              <span class="ln-dl-text"><strong>نسخهٔ ویندوز</strong><small>فایل نصب EXE · کامپیوتر و لپ‌تاپ</small></span>
              <span class="ln-dl-action"><?= icon('download') ?> دریافت ویندوز</span>
            </a>
          </div>
          <div class="ln-dl-foot">
            <button class="ln-dl-pwa" type="button" data-install-btn title="نصب نسخهٔ وب درس باکس روی این دستگاه (بدون فایل نصب)"><?= icon('smartphone') ?> <span data-install-label data-install-label="نسخهٔ وب (PWA): نصب مستقیم روی آیفون، اندروید یا دسکتاپ">نسخهٔ وب (PWA): نصب مستقیم روی آیفون، اندروید یا دسکتاپ</span></button>
            <p class="ln-dl-hint" data-dl-hint hidden></p>
          </div>
        </div>

        <p class="ln-hint lr"><span class="lr-in" style="--i:4"><?= icon('check-circle') ?> رایگان · بدون تبلیغ · مناسب کنکور، امتحان و مطالعهٔ روزانه <a class="ln-hint-link" href="#features">مشاهده امکانات <?= icon('chevron-down') ?></a></span></p>
      </div>

      <?php /* پیش‌نمایش محیط واقعی درس باکس (صفحهٔ خانه روی گوشی) با اجزای واقعی رابط؛ همهٔ اعداد نمونه و صرفاً نمایشی‌اند */ ?>
      <div class="ln-hero-visual" data-reveal style="--d:2">
        <div class="ln-line line-grow" aria-hidden="true"></div>
        <div class="ln-phone" role="img" aria-label="پیش‌نمایش صفحهٔ خانهٔ درس باکس روی گوشی: وضعیت مطالعه، هدف روزانه، نمودار هفته و برنامهٔ امروز">
          <div class="ln-phone-frame">
            <span class="ln-phone-notch" aria-hidden="true"></span>
            <div class="ln-phone-screen" aria-hidden="true">
              <div class="ps"><span class="ps-time">۱۲:۳۰</span><span class="ps-ico"><i></i><i></i><i></i></span></div>
              <div class="ph"><div><small>شنبه · ۱۲ آذر</small><b>سلام، نمونه</b></div><span class="ph-av">ن</span></div>
              <div class="pcard-study">
                <span class="live"><span class="dot"></span> در حال مطالعه</span>
                <strong class="timer" dir="ltr">۰۰:۴۲:۱۰</strong>
                <small>اتاق «شب‌امتحان ریاضی» · ۳ نفر همراهت درس می‌خوانند</small>
              </div>
              <div class="ptiles">
                <div class="ptile"><span class="pt-ico"><?= icon('clock') ?></span><b>۲:۱۵</b><small>مطالعهٔ امروز</small><i class="pbar"><u style="width:75%"></u></i></div>
                <div class="ptile"><span class="pt-ico"><?= icon('flame') ?></span><b>۷ روز</b><small>مطالعهٔ پیاپی</small></div>
              </div>
              <div class="prow">
                <div class="pring"><svg viewBox="0 0 48 48" aria-hidden="true"><circle class="ring-bg" cx="24" cy="24" r="20"/><circle class="ring-fg" cx="24" cy="24" r="20" stroke-dasharray="125.6" stroke-dashoffset="35.2"/></svg><b>۷۲٪</b><small>هدف روزانه</small></div>
                <div class="pbars"><i style="--h:45%"><b>ش</b></i><i style="--h:70%"><b>ی</b></i><i style="--h:30%"><b>د</b></i><i style="--h:85%"><b>س</b></i><i style="--h:55%"><b>چ</b></i><i style="--h:100%" class="is-today"><b>پ</b></i><i style="--h:0%"><b>ج</b></i></div>
              </div>
              <div class="pplan">
                <b>برنامهٔ امروز</b>
                <span class="ptask is-done"><?= icon('check-circle') ?> ریاضی — مشتق و کاربرد <small>۴۵ دقیقه</small></span>
                <span class="ptask"><?= icon('target') ?> فیزیک — مدار جریان <small>۳۰ دقیقه</small></span>
              </div>
              <nav class="pnav"><span class="on"><?= icon('home') ?>خانه</span><span><?= icon('book') ?>مطالعه</span><span><?= icon('calendar') ?>تقویم</span><span><?= icon('grid') ?>ابزارک‌ها</span><span><?= icon('settings') ?>تنظیمات</span></nav>
            </div>
          </div>
          <span class="ln-phone-tag">پیش‌نمایش</span>
        </div>
        <div class="ln-float fc-a" aria-hidden="true"><span class="dot"></span><div><b>سارا مطالعه را شروع کرد</b><small>شب‌امتحان ریاضی · همین حالا</small></div></div>
        <div class="ln-float fc-b" aria-hidden="true"><?= icon('check-circle') ?><div><b>جلسه ثبت شد</b><small>۱ ساعت و ۲۵ دقیقه مطالعه</small></div></div>
      </div>
    </div>
    <?php if ($stats !== null): ?>
    <div class="ln-stats" data-reveal aria-label="آمار واقعی درس باکس">
      <div class="ln-stat"><strong data-stat="users"><?= e(fa($stats['users'])) ?></strong><span>دانش‌آموز ثبت‌نام‌شده</span></div>
      <div class="ln-stat"><strong data-stat="hours"><?= e(fa(max(1, (int)$stats['hours']))) ?></strong><span>ساعت مطالعهٔ ثبت‌شده</span></div>
      <div class="ln-stat"><strong data-stat="rooms"><?= e(fa($stats['rooms'])) ?></strong><span>اتاق مطالعه</span></div>
      <div class="ln-stat"><strong data-stat="sessions"><?= e(fa($stats['sessions'])) ?></strong><span>جلسهٔ مطالعه</span></div>
    </div>
    <?php else: ?>
    <p class="ln-stats-empty" data-reveal>اولین نفر باش — تا الان کسی ثبت‌نام نکرده؛ آمار واقعی همین‌جا نمایش داده می‌شود.</p>
    <?php endif; ?>
  </section>

  <!-- ============================== امکانات ============================== -->
  <section class="ln-section" id="features">
    <div class="ln-container">
      <div class="ln-sec-head" data-reveal>
        <span class="ln-eyebrow">امکانات</span>
        <h2>همه‌چیز برای یک مطالعهٔ منظم، <em>در یک‌جا</em></h2>
        <p>هر چیزی که برای ادامه دادن لازم است: زمان واقعی، برنامه، رقابت و بازخورد.</p>
      </div>
      <div class="ln-features">
        <?php foreach ($features as $i => $f): ?>
        <article class="ln-feature" data-reveal style="--d:<?= (int)($i % 3) ?>">
          <span class="ln-feature-ico"><?= icon($f['icon']) ?></span>
          <h3><?= e($f['title']) ?></h3>
          <p><?= e($f['text']) ?></p>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============================== چطور کار می‌کند ============================== -->
  <section class="ln-section ln-how" id="how">
    <div class="ln-container">
      <div class="ln-sec-head" data-reveal><span class="ln-eyebrow">شروع</span><h2>سه قدم تا اولین جلسه</h2></div>
      <ol class="ln-steps">
        <?php foreach ($steps as $i => $s): ?>
        <li class="ln-step" data-reveal style="--d:<?= (int)$i ?>"><span class="ln-step-n"><?= e($s['n']) ?></span><div class="line-grow" aria-hidden="true"></div><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <!-- ============================== سالن مطالعه ============================== -->
  <section class="ln-section ln-live" id="live">
    <div class="ln-container ln-live-grid">
      <div class="ln-live-copy" data-reveal>
        <span class="ln-eyebrow">اتاق‌های مطالعه</span>
        <h2>با دیگران بخوان، <em>انگیزه‌ات را از دست نده</em></h2>
        <p>اتاق مطالعه‌ات را بساز یا با کد به اتاق دوست‌هایت بپیوند؛ هر کس تایمرش را که شروع کند بقیه می‌بینند و در پایان، زمان مطالعهٔ هر نفر ثبت می‌شود.</p>
        <ul class="ln-checks">
          <li><?= icon('check-circle') ?> ساخت اتاق خصوصی یا عمومی و پیوستن با کد اتاق</li>
          <li><?= icon('check-circle') ?> نمایش آنلاین/آفلاین و «در حال مطالعه» هر عضو</li>
          <li><?= icon('check-circle') ?> تایمر مطالعه و ثبت خودکار زمان هر جلسه</li>
          <li><?= icon('check-circle') ?> گفتگوی اتاق، درخواست استراحت و حالت تمرکز</li>
          <li><?= icon('check-circle') ?> رتبه‌بندی روزانه و تاریخچهٔ جلسه‌ها</li>
          <li><?= icon('check-circle') ?> مدیریت اعضا: تأیید پیوستن، حذف و مسدودسازی</li>
        </ul>
        <a class="btn btn-primary" href="<?= e($u('/register')) ?>">ساخت اولین اتاق <?= icon('arrow-left') ?></a>
      </div>
      <div class="ln-live-visual" data-reveal style="--d:1">
        <div class="ln-room-card" aria-hidden="true">
          <div class="rc-head"><b>شب‌امتحان ریاضی</b><span class="chip chip-live"><span class="dot"></span> <?= e(fa('۲')) ?> در حال مطالعه</span></div>
          <div class="rc-tabs"><span class="on">رتبه‌بندی</span><span class="on-underline"></span><span>اتاق مطالعه</span><span>جزئیات</span></div>
          <div class="rc-members">
            <div class="rc-m studying"><span class="av">ع</span><b>علی</b><small>در حال مطالعه · ۰۰:۴۲:۱۰</small></div>
            <div class="rc-m studying"><span class="av">س</span><b>سارا</b><small>در حال مطالعه · ۰۰:۱۲:۳۰</small></div>
            <div class="rc-m online"><span class="av">ر</span><b>رضا</b><small>آنلاین</small></div>
            <div class="rc-m"><span class="av">م</span><b>مینا</b><small>آفلاین</small></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============================== CTA ============================== -->
  <section class="ln-cta-band">
    <div class="ln-container" data-reveal>
      <h2>امروز شروع کن؛ <em>فردا</em> نتیجه‌اش را می‌بینی.</h2>
      <p>«<?= e($quote) ?>»</p>
      <div class="ln-cta-row"><a class="btn btn-accent btn-lg pressable" href="<?= e($u('/register')) ?>">شروع یادگیری <?= icon('arrow-left') ?></a><a class="btn btn-light btn-lg pressable" href="<?= e($u('/login')) ?>">ورود</a></div>
    </div>
  </section>
</main>

<footer class="ln-foot">
  <div class="ln-container ln-foot-inner">
    <a class="ln-brand" href="<?= e($u('/')) ?>"><?= brand_mark(28) ?><span class="ln-brand-text"><strong><?= e(brand('fa')) ?></strong><small dir="ltr"><?= e(brand()) ?></small></span></a>
    <nav aria-label="پیوندهای پانوشت"><a href="<?= e($u('/login')) ?>">ورود</a><a href="<?= e($u('/register')) ?>">ثبت‌نام</a><a href="<?= e($u('/articles')) ?>">مقالات</a><a href="#features">امکانات</a><a href="<?= e($u('/support')) ?>">پشتیبانی</a></nav>
    <small>© <?= e(fa('۱۴۰۵')) ?> <?= e(brand('fa')) ?> · نسخهٔ <?= e(fa($version)) ?> · ساخته‌شده برای دانش‌آموزان</small>
  </div>
</footer>
