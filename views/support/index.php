<?php /** @var array $tickets */ $errors = []; ?>
<div class="page page-narrow">
  <section class="hero-row"><div class="hero-text"><h2>پشتیبانی</h2><p class="muted">مشکلت را بنویس؛ پاسخ در همین صفحه و از طریق اعلان می‌رسد.</p></div></section>
  <section class="card"><form method="post" action="<?= e(url('/support')) ?>" class="form" data-ajax="1">
    <?= csrf_field() ?>
    <?= \App\Core\View::partial('components/form_field', ['name' => 'subject', 'label' => 'موضوع', 'value' => '', 'required' => true, 'errors' => $errors, 'extra' => 'maxlength="120" placeholder="مثلاً: زمان مطالعه اشتباه ثبت می‌شود"']) ?>
    <?= \App\Core\View::partial('components/form_field', ['name' => 'body', 'label' => 'شرح مشکل', 'type' => 'textarea', 'value' => '', 'required' => true, 'errors' => $errors, 'extra' => 'rows="5" maxlength="3000"']) ?>
    <button class="btn btn-primary" type="submit"><?= icon('send') ?> ارسال تیکت</button>
  </form></section>
  <section class="card"><div class="card-head"><h3>تیکت‌های من <span class="tab-count"><?= e(fa(count($tickets))) ?></span></h3></div>
    <?php if ($tickets === []): ?><p class="empty-inline">بدون داده — هنوز تیکتی نفرستاده‌ای.</p><?php else: ?>
    <ul class="ticket-list"><?php foreach ($tickets as $t): ?>
      <li class="ticket-<?= e($t['status']) ?>"><div class="ticket-head"><strong><?= e($t['subject']) ?></strong><span class="chip <?= $t['status'] === 'open' ? 'chip-live' : ($t['status'] === 'answered' ? 'chip-purple' : 'chip-muted') ?>"><?= ['open' => 'باز', 'answered' => 'پاسخ داده شد', 'closed' => 'بسته'][$t['status']] ?? $t['status'] ?></span><small class="muted"><?= e(jdatetime((string)$t['created_at'])) ?></small></div>
        <p><?= nl2br(e($t['body'])) ?></p>
        <?php if (!empty($t['reply'])): ?><div class="ticket-reply"><strong>پاسخ پشتیبانی:</strong><p><?= nl2br(e($t['reply'])) ?></p><small class="muted"><?= e(jdatetime((string)$t['replied_at'])) ?></small></div><?php endif; ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
