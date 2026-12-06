<?php /** جست‌وجوی سراسری (اتاق‌ها/کاربران) — در نوار ابزار صفحات؛ پیش‌نمایش زنده با app.js */ ?>
<form class="search dash-search" action="<?= e(url('/search')) ?>" method="get" role="search" id="globalSearch">
  <?= icon('search') ?>
  <input type="search" name="q" placeholder="جست‌وجوی اتاق‌ها و کاربران…" autocomplete="off" aria-label="جست‌وجو" value="">
  <div class="search-suggest" id="searchSuggest" hidden></div>
</form>
