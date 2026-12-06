<?php
/**
 * ابزارها: تایمر / کرنومتر / ماشین‌حساب / برنامه‌ریز / محاسبه‌گر زمان مطالعه / هدف روزانه / دستیار هوشمند
 * @var string $widget @var array $widgets @var string $today @var string $today_jalali @var int $today_minutes @var int $goal @var \App\Models\StudySession|null $running @var string|null $since @var int $streak @var array $chips
 */
$me = current_user(); $pct = min(100, (int)round(100 * $today_minutes / max(1, $goal)));
$meta = ['timer' => ['timer', 'تایمر مطالعه'], 'stopwatch' => ['clock', 'کرنومتر'], 'calculator' => ['calculator', 'ماشین‌حساب'], 'planner' => ['calendar', 'برنامه‌ریز هفتگی'], 'studycalc' => ['trend', 'محاسبه‌گر زمان مطالعه'], 'goal' => ['target', 'هدف روزانه'], 'assistant' => ['sparkles', 'دستیار هوشمند']];
$weekStart = \App\Core\Jalali::weekOf($today)['start'];
?>
<div class="page tools-page" data-page="tools" data-widget="<?= e($widget) ?>" data-server-time="<?= (int)$server_time ?>" data-running-since="<?= e($since ?? '') ?>" data-today="<?= e($today) ?>" data-week-start="<?= e($weekStart) ?>">
  <section class="hero-row">
    <div class="hero-text"><span class="eyebrow"><?= e($today_jalali) ?></span><h2>ابزارک‌ها</h2><p class="muted">ابزارهای مطالعه؛ هر چیزی که ذخیره می‌شود در پایگاه داده است.</p></div>
    <div class="hero-actions"><a class="btn btn-primary" href="<?= e(url('/desk')) ?>"><?= icon('play') ?> <?= $running !== null ? 'ادامهٔ مطالعه' : 'شروع مطالعهٔ واقعی' ?></a></div>
  </section>

  <?php /* تب‌های ابزار با کامپوننت مشترک (tabs.php + tabs.js)؛ آدرس ?w= همگام می‌شود و لینک مستقیم هر ابزار کار می‌کند */ ?>
  <?= \App\Core\View::partial('components/tabs', ['tabs' => array_map(static fn($k, $m): array => ['id' => $k, 'label' => $m[1], 'icon' => $m[0], 'href' => url('/tools/lab?w=' . $k), 'active' => $widget === $k], array_keys($meta), $meta), 'prefix' => 'widget-', 'url_key' => 'w', 'label' => 'ابزارها', 'class' => 'widget-nav']) ?>

  <?= tab_panel('widget-', 'timer', $widget === 'timer', null, 'widget-panel') ?>
    <div class="dash-columns">
      <div class="card pomodoro" id="pomodoro" data-work="25" data-break="5">
        <div class="card-head"><h3><?= icon('timer') ?> پومودورو</h3><div class="segmented seg-sm"><button class="seg is-active" data-mode="work" type="button">کار</button><button class="seg" data-mode="break" type="button">استراحت</button></div></div>
        <div class="pomo-display"><span id="pomoTime">۲۵:۰۰</span><small id="pomoState">آماده</small></div>
        <div class="pomo-controls"><button class="btn btn-accent" id="pomoStart" type="button"><?= icon('play') ?> شروع</button><button class="btn btn-ghost" id="pomoPause" type="button"><?= icon('pause') ?> مکث</button><button class="btn btn-ghost" id="pomoReset" type="button"><?= icon('refresh') ?> بازنشانی</button></div>
        <div class="pomo-rounds" id="pomoRounds" title="دورهای تمام‌شده"></div>
        <p class="muted small">تایمر آموزشی است؛ برای ثبت واقعی زمان، «شروع مطالعهٔ واقعی» را بزن (زمان سروری).</p>
        <div class="inline-row">
          <form method="post" action="<?= e(url('/study/start')) ?>" class="inline-form" data-ajax="1" data-room="" <?= $running !== null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-dark" type="submit"><?= icon('play') ?> شروع مطالعهٔ واقعی</button></form>
          <form method="post" action="<?= e(url('/study/stop')) ?>" class="inline-form" data-ajax="1" data-room="" <?= $running === null ? 'hidden' : '' ?>><?= csrf_field() ?><button class="btn btn-danger" type="submit"><?= icon('stop') ?> پایان مطالعهٔ واقعی</button></form>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h3>امروز</h3></div>
        <div class="progress" role="progressbar" aria-valuenow="<?= $pct ?>"><span style="width: <?= $pct ?>%"></span></div>
        <div class="mini-stats"><span>مطالعه <strong data-my-today><?= e(minutes_fmt($today_minutes)) ?></strong></span><span>هدف <strong><?= e(minutes_fmt($goal)) ?></strong></span><span>زنجیره <strong><?= $streak > 0 ? e(fa($streak)) . ' روز' : 'بدون داده' ?></strong></span></div>
        <p class="muted small">نکته: تایمر و کرنومتر ابزار کمکی‌اند؛ عدد رسمی پروفایل از جلسه‌های سروری و ثبت دستی می‌آید.</p>
      </div>
    </div>
  </section>

  <?= tab_panel('widget-', 'stopwatch', $widget === 'stopwatch', null, 'widget-panel') ?>
    <div class="card stopwatch" id="stopwatch">
      <div class="card-head"><h3><?= icon('clock') ?> کرنومتر</h3></div>
      <div class="pomo-display"><span id="swTime">۰۰:۰۰.۰</span><small>دورها را ثبت کن</small></div>
      <div class="pomo-controls"><button class="btn btn-accent" id="swStart" type="button"><?= icon('play') ?> شروع</button><button class="btn btn-ghost" id="swLap" type="button"><?= icon('flag') ?> دور</button><button class="btn btn-ghost" id="swReset" type="button"><?= icon('refresh') ?> بازنشانی</button></div>
      <ol class="lap-list" id="swLaps"></ol>
    </div>
  </section>

  <?= tab_panel('widget-', 'calculator', $widget === 'calculator', null, 'widget-panel') ?>
    <div class="card calculator" id="calculator">
      <div class="card-head"><h3><?= icon('calculator') ?> ماشین‌حساب</h3></div>
      <div class="calc-screen"><input id="calcExpr" dir="ltr" inputmode="decimal" autocomplete="off" aria-label="عبارت" placeholder="0"><output id="calcOut">۰</output></div>
      <div class="calc-keys">
        <button type="button" data-k="C" class="k-fn">C</button><button type="button" data-k="(" class="k-fn">(</button><button type="button" data-k=")" class="k-fn">)</button><button type="button" data-k="/" class="k-op">÷</button>
        <button type="button" data-k="7">۷</button><button type="button" data-k="8">۸</button><button type="button" data-k="9">۹</button><button type="button" data-k="*" class="k-op">×</button>
        <button type="button" data-k="4">۴</button><button type="button" data-k="5">۵</button><button type="button" data-k="6">۶</button><button type="button" data-k="-" class="k-op">−</button>
        <button type="button" data-k="1">۱</button><button type="button" data-k="2">۲</button><button type="button" data-k="3">۳</button><button type="button" data-k="+" class="k-op">+</button>
        <button type="button" data-k="0">۰</button><button type="button" data-k=".">٫</button><button type="button" data-k="⌫" class="k-fn">⌫</button><button type="button" data-k="=" class="k-eq">=</button>
      </div>
      <p class="muted small">محاسبه در مرورگر (بدون eval؛ تجزیه‌گر امن). درصد: <code dir="ltr">15%*240</code></p>
    </div>
  </section>

  <?= tab_panel('widget-', 'planner', $widget === 'planner', null, 'widget-panel') ?>
    <div class="card planner" id="planner" data-week-start="<?= e($weekStart) ?>">
      <div class="card-head"><h3><?= icon('calendar') ?> برنامه‌ریز هفتگی هوشمند</h3><span class="muted small" id="plannerStep">مرحلهٔ ۱ از ۴</span></div>
      <ol class="steps"><li class="is-active" data-step="1">کارها و درس‌ها</li><li data-step="2">آزمون</li><li data-step="3">زمان آزاد</li><li data-step="4">برنامه</li></ol>
      <div class="planner-body">
        <div class="planner-step" data-step-panel="1">
          <div class="inline-row" id="taskRow"><input id="plTitle" placeholder="درس/کار (مثلاً فصل ۳ ریاضی)"><input id="plHours" type="number" min="0.5" step="0.5" placeholder="ساعت"><input id="plDue" type="date" dir="ltr" title="موعد (اختیاری)"><button class="btn btn-ghost btn-sm" id="plAddTask" type="button"><?= icon('plus') ?> افزودن</button></div>
          <ul class="plan-tasks" id="plTasks"></ul>
          <div class="field field-check"><label class="switch"><input type="checkbox" id="plHasExam"><span class="switch-track"></span><span class="switch-label">آزمون دارم</span></label></div>
          <button class="btn btn-primary" id="plNext1" type="button">مرحلهٔ بعد <?= icon('arrow-left') ?></button>
        </div>
        <div class="planner-step" data-step-panel="2" hidden>
          <div class="grid-2">
            <?= \App\Core\View::partial('components/form_field', ['name' => 'exam_tests', 'label' => 'تعداد تست', 'type' => 'number', 'value' => '', 'errors' => [], 'extra' => 'id="plExamTests" min="0"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'exam_test_min', 'label' => 'زمان هر تست (دقیقه)', 'type' => 'number', 'value' => '', 'errors' => [], 'extra' => 'id="plExamTestMin" min="1"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'exam_samples', 'label' => 'تعداد نمونه‌سؤال', 'type' => 'number', 'value' => '', 'errors' => [], 'extra' => 'id="plExamSamples" min="0"']) ?>
            <?= \App\Core\View::partial('components/form_field', ['name' => 'exam_sample_min', 'label' => 'زمان هر نمونه‌سؤال (دقیقه)', 'type' => 'number', 'value' => '', 'errors' => [], 'extra' => 'id="plExamSampleMin" min="1"']) ?>
          </div>
          <div class="inline-row"><button class="btn btn-ghost" type="button" data-pl-back>بازگشت</button><button class="btn btn-primary" id="plNext2" type="button">مرحلهٔ بعد <?= icon('arrow-left') ?></button></div>
        </div>
        <div class="planner-step" data-step-panel="3" hidden>
          <div class="free-grid" id="plFree"><?php foreach (['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'] as $i => $d): ?><label><span><?= e($d) ?></span><input type="number" min="0" max="16" step="0.5" value="2" data-day="<?= $i ?>"></label><?php endforeach; ?></div>
          <div class="field field-check"><label class="switch"><input type="checkbox" id="plSaveCalendar" checked><span class="switch-track"></span><span class="switch-label">برنامه را در تقویم ذخیره کن</span></label></div>
          <div class="inline-row"><button class="btn btn-ghost" type="button" data-pl-back>بازگشت</button><button class="btn btn-accent" id="plGenerate" type="button"><?= icon('sparkles') ?> ساختن برنامه</button></div>
        </div>
        <div class="planner-step" data-step-panel="4" hidden>
          <div id="plResult" class="plan-result"></div>
          <div class="inline-row"><button class="btn btn-ghost" type="button" data-pl-back>بازگشت</button>
            <form method="post" action="<?= e(url('/calendar/plan')) ?>" id="plSaveForm" class="inline-form"><?= csrf_field() ?><button class="btn btn-primary" type="submit">ذخیره در تقویم</button></form>
            <a class="btn btn-ghost" href="<?= e(url('/calendar')) ?>">رفتن به تقویم</a></div>
        </div>
      </div>
    </div>
  </section>

  <?= tab_panel('widget-', 'studycalc', $widget === 'studycalc', null, 'widget-panel') ?>
    <div class="card studycalc" id="studycalc">
      <div class="card-head"><h3><?= icon('trend') ?> محاسبه‌گر زمان مطالعه</h3></div>
      <div class="grid-3">
        <div class="field"><label for="scPages">تعداد صفحه / سؤال</label><input id="scPages" type="number" min="1" value="100"></div>
        <div class="field"><label for="scRate">زمان هر واحد (دقیقه)</label><input id="scRate" type="number" min="0.5" step="0.5" value="2"></div>
        <div class="field"><label for="scDays">روزهای باقی‌مانده</label><input id="scDays" type="number" min="1" value="14"></div>
      </div>
      <div class="calc-result" id="scResult"></div>
      <div class="field"><label for="scGoal">یا بر اساس هدف روزانه (دقیقه)</label><input id="scGoal" type="number" min="15" step="15" value="<?= (int)$goal ?>"></div>
      <div class="calc-result" id="scResult2"></div>
    </div>
  </section>

  <?= tab_panel('widget-', 'goal', $widget === 'goal', null, 'widget-panel') ?>
    <div class="card goal-widget">
      <div class="card-head"><h3><?= icon('target') ?> هدف روزانه</h3></div>
      <div class="progress big" role="progressbar" aria-valuenow="<?= $pct ?>"><span style="width: <?= $pct ?>%"></span></div>
      <div class="mini-stats"><span>امروز <strong data-my-today><?= e(minutes_fmt($today_minutes)) ?></strong></span><span>هدف <strong><?= e(minutes_fmt($goal)) ?></strong></span><span>مانده <strong><?= e(minutes_fmt(max(0, $goal - $today_minutes))) ?></strong></span></div>
      <form method="post" action="<?= e(url('/settings/goal')) ?>" class="inline-row" data-ajax="1"><?= csrf_field() ?>
        <label for="goalMin">هدف جدید (دقیقه)</label><input id="goalMin" name="daily_goal_min" type="number" min="15" max="900" step="15" value="<?= (int)$goal ?>" required><button class="btn btn-primary" type="submit">ذخیره</button>
      </form>
      <div class="goal-presets"><?php foreach ([60, 120, 180, 240, 300, 360] as $g): ?><button type="button" class="chip-btn" data-goal="<?= $g ?>"><?= e(fa($g)) ?> دقیقه</button><?php endforeach; ?></div>
    </div>
  </section>

  <?= tab_panel('widget-', 'assistant', $widget === 'assistant', null, 'widget-panel') ?>
    <div class="card assistant" id="assistant" data-chips='<?= e(json_encode($chips, JSON_UNESCAPED_UNICODE)) ?>'>
      <div class="card-head"><h3><?= icon('sparkles') ?> دستیار هوشمند</h3><button class="link-btn" id="assistantLearned" type="button">یاد گرفته‌ها</button></div>
      <div class="chat-body assistant-body" id="assistantBody">
        <div class="msg is-system"><span class="msg-text">سلام <?= e($me->displayName()) ?>! دربارهٔ سایت، درس‌ها (ریاضی، فیزیک، شیمی، زیست، ادبیات، عربی، زبان، تاریخ، جغرافیا، دینی) یا مشاورهٔ مطالعه بپرس. می‌توانم از تو هم یاد بگیرم: <b>یاد بده: پرسش = پاسخ</b>.</span></div>
      </div>
      <div class="chips" id="assistantChips"><?php foreach ($chips as $c): ?><button type="button" class="chip-btn"><?= e($c) ?></button><?php endforeach; ?></div>
      <form class="chat-form" id="assistantForm">
        <input type="text" name="q" maxlength="500" placeholder="سؤالت را بنویس…" autocomplete="off" required>
        <button class="btn btn-primary" type="submit" aria-label="بپرس"><?= icon('send') ?></button>
      </form>
      <div class="assistant-learned" id="assistantLearnedList" hidden></div>
    </div>
  </section>
</div>
