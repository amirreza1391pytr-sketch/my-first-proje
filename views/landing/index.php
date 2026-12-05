<?php
/**
 * لندینگ DarsBox (درس باکس) — صفحهٔ اصلی مهمان‌ها
 * @var array|null $stats @var string $quote @var string $version
 * انیمیشن‌ها: Line Rise (.lr/.lr-in)، Text Reveal (.tr/.tr-in)، Word Rotate ([data-word-rotate])،
 * Scroll Reveal ([data-reveal] با --d برای تأخیر پلکانی)؛ تعریف در assets/css/motion.css و assets/js/motion.js
 */

$u = static fn(string $p): string => url($p);
$features = [
    ['icon' => 'users', 'title' => 'سالن مطالعهٔ زنده', 'text' => 'اتاق‌های مطالعه با حضور لحظه‌ای اعضا؛ ببین چه کسی آنلاین است و چه کسی در حال مطالعه.'],
    ['icon' => 'timer', 'title' => 'تایمر واقعی سمت سرور', 'text' => 'زمان مطالعه روی سرور ثبت می‌شود؛ حتی اگر صفحه را ببندی، جلسه درست و دقیق ثبت می‌ماند.'],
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
      <a href="#features">امکانات</a><a href="#how">چطور کار می‌کند</a><a href="#live">سالن مطالعه</a>
    </nav>
    <div class="ln-nav-actions">
      <button class="btn btn-ghost ln-install" type="button" data-install-btn><?= icon('download') ?> <span data-install-label>دانلود اپلیکیشن</span></button>
      <a class="btn btn-ghost" href="<?= e($u('/login')) ?>">ورود</a>
      <a class="btn btn-accent" href="<?= e($u('/register')) ?>">شروع یادگیری</a>
    </div>
  </div>
</header>

<main id="main">
  <!-- ============================== هیرو ============================== -->
  <section class="ln-hero">
    <div class="ln-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span><span class="ln-grid"></span><span class="ln-glow"></span></div>
    <div class="ln-container ln-hero-grid">
      <div class="ln-hero-copy">
        <span class="ln-badge lr"><span class="lr-in" style="--i:0"><?= icon('sparkles') ?> پلتفرم مطالعهٔ هوشمند · قابل نصب روی گوشی</span></span>
        <h1 class="ln-title" aria-label="درس خوندن، وقتی هوشمندانه باشه، نتیجه می‌ده.">
          <span class="tr"><span class="tr-in" style="--i:0">درس خوندن، وقتی هوشمندانه باشه،</span></span>
          <span class="tr"><span class="tr-in" style="--i:1">نتیجه <em>می‌ده.</em></span></span>
        </h1>
        <p class="ln-rotate lr"><span class="lr-in" style="--i:2">درس باکس برای <span class="wr-slot" data-word-rotate="برنامه‌ریزی دقیق|تمرکز عمیق|رقابت سالم|دنبال‌کردن پیشرفت" data-interval="2400"></span> ساخته شده.</span></p>
        <p class="ln-sub lr"><span class="lr-in" style="--i:3">برنامه‌ریزی کن، پیشرفتت رو دنبال کن، با دیگران رقابت کن و در یک فضای مطالعاتی هوشمند به اهدافت نزدیک‌تر شو.</span></p>
        <div class="ln-cta lr"><span class="lr-in" style="--i:4">
          <a class="btn btn-accent btn-lg pressable" href="<?= e($u('/register')) ?>">شروع یادگیری <?= icon('arrow-left') ?></a>
          <a class="btn btn-ghost btn-lg pressable" href="#features">مشاهده امکانات</a>
          <button class="btn btn-ghost btn-lg pressable ln-install" type="button" data-install-btn title="نصب درس باکس روی گوشی یا کامپیوتر"><?= icon('download') ?> <span data-install-label>دانلود اپلیکیشن</span></button>
        </span></div>
        <p class="ln-hint lr"><span class="lr-in" style="--i:5"><?= icon('check-circle') ?> رایگان · بدون تبلیغ · سالن مطالعهٔ زنده · تایمر مطالعه · تقویم و برنامه‌ریز · رتبه‌بندی و دستاورد</span></p>
      </div>

      <div class="ln-hero-visual" data-reveal style="--d:2">
        <div class="ln-line line-grow" aria-hidden="true"></div>
        <!-- پیش‌نمایش محیط داشبورد (ساخته‌شده با CSS؛ بدون تصویر) -->
        <div class="ln-mock" aria-hidden="true">
          <div class="ln-mock-bar"><span></span><span></span><span></span><i dir="ltr">darsbox · dashboard</i></div>
          <div class="ln-mock-body">
            <aside class="ln-mock-side">
              <div class="ln-mock-brand"><?= brand_mark(22) ?><b>درس باکس</b></div>
              <span class="on"><?= icon('home') ?> خانه</span><span><?= icon('calendar') ?> تقویم</span><span><?= icon('users') ?> سالن مطالعه</span><span><?= icon('grid') ?> ابزارک‌ها</span><span><?= icon('user') ?> پروفایل</span>
            </aside>
            <div class="ln-mock-main">
              <div class="ln-mock-head"><b>سلام، نمونهٔ کاربر</b><small>امروز · <?= e(fa('۱۸۰')) ?> دقیقه هدف</small></div>
              <div class="ln-mock-cards">
                <div class="mc"><span class="mc-ico"><?= icon('timer') ?></span><strong><?= e(fa('۲:۱۵')) ?></strong><small>مطالعهٔ امروز</small><i class="bar"><u style="width:75%"></u></i></div>
                <div class="mc"><span class="mc-ico"><?= icon('flame') ?></span><strong><?= e(fa('۷')) ?> روز</strong><small>پیاپی</small><i class="bar"><u style="width:60%"></u></i></div>
                <div class="mc"><span class="mc-ico"><?= icon('trophy') ?></span><strong>#<?= e(fa('۲')) ?></strong><small>رتبهٔ اتاق</small><i class="bar"><u style="width:82%"></u></i></div>
              </div>
              <div class="ln-mock-room">
                <div class="mr-head"><b>شب‌امتحان ریاضی</b><span class="live"><span class="dot"></span> <?= e(fa('۳')) ?> نفر در حال مطالعه</span></div>
                <div class="mr-seats"><span></span><span></span><span></span><span></span><span class="empty"></span></div>
              </div>
            </div>
          </div>
        </div>
        <div class="ln-float fc-a" aria-hidden="true"><span class="dot"></span><div><b>سارا</b> مطالعه را شروع کرد<small>همین حالا · ۰۰:۱۲</small></div></div>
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
        <span class="ln-eyebrow">سالن مطالعه</span>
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
    <nav aria-label="پیوندهای پانوشت"><a href="<?= e($u('/login')) ?>">ورود</a><a href="<?= e($u('/register')) ?>">ثبت‌نام</a><a href="#features">امکانات</a><a href="<?= e($u('/support')) ?>">پشتیبانی</a></nav>
    <small>© <?= e(fa('۱۴۰۵')) ?> <?= e(brand('fa')) ?> · نسخهٔ <?= e(fa($version)) ?> · ساخته‌شده برای دانش‌آموزان</small>
  </div>
</footer>
