<?php /** @var array $topics @var array|null $mine @var int $waitlist_count */ ?>
<div class="page consultation-page">
  <section class="coming-hero">
    <div class="coming-badge">COMING SOON</div>
    <h2>مشاورهٔ تحصیلی اختصاصی</h2>
    <p>برنامه‌ریزی شخصی، تحلیل آزمون‌ها و پاسخ به سؤال‌های تحصیلی با مشاوران درس باکس — این بخش در حال ساخته است.</p>
    <div class="coming-features">
      <div><?= icon('target') ?><strong>برنامهٔ شخصی</strong><span>بر اساس آمار واقعی مطالعهٔ تو</span></div>
      <div><?= icon('chart') ?><strong>تحلیل آزمون</strong><span>نقاط ضعف و اولویت مرور</span></div>
      <div><?= icon('chat') ?><strong>گفت‌وجوی مشاوره</strong><span>پرسش و پاسخ اختصاصی</span></div>
    </div>
  </section>
  <div class="dash-columns">
    <section class="card">
      <div class="card-head"><h3>در فهرست انتظار</h3><span class="muted small"><?= e(fa($waitlist_count)) ?> نفر</span></div>
      <?php if ($mine !== null): ?>
        <div class="notice-inline"><?= icon('check-circle') ?> ثبت شده‌ای (موضوع: <?= e($mine['topic']) ?> — <?= e(jdatetime((string)$mine['created_at'])) ?>). به محض راه‌اندازی اعلان می‌گیری.</div>
      <?php else: ?>
      <form method="post" action="<?= e(url('/consultation/waitlist')) ?>" class="form" data-ajax="1">
        <?= csrf_field() ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'topic', 'label' => 'موضوع مورد علاقه', 'type' => 'select', 'options' => array_combine($topics, $topics), 'value' => $topics[0], 'required' => true, 'errors' => []]) ?>
        <?= \App\Core\View::partial('components/form_field', ['name' => 'note', 'label' => 'چه کمکی می‌خواهی؟ (اختیاری)', 'type' => 'textarea', 'value' => '', 'errors' => [], 'extra' => 'rows="3" maxlength="500"']) ?>
        <button class="btn btn-primary" type="submit">ثبت در فهرست انتظار</button>
      </form>
      <?php endif; ?>
    </section>
    <section class="card">
      <div class="card-head"><h3>تا آن زمان…</h3></div>
      <ul class="link-list">
        <li><a href="<?= e(url('/tools?w=assistant')) ?>"><?= icon('sparkles') ?> از دستیار هوشمند مشاورهٔ شخصی بگیر (بر اساس آمار خودت)</a></li>
        <li><a href="<?= e(url('/tools?w=planner')) ?>"><?= icon('calendar') ?> با برنامه‌ریز هفتگی برنامه بریز</a></li>
        <li><a href="<?= e(url('/profile')) ?>"><?= icon('chart') ?> تحلیل‌گر را ببین</a></li>
        <li><a href="<?= e(url('/support')) ?>"><?= icon('support') ?> سؤال داری؟ تیکت پشتیبانی</a></li>
      </ul>
    </section>
  </div>
</div>
