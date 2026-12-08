<?php /** مدیریت مقالات — فرم افزودن/ویرایش (عنوان، اسلاگ، خلاصه، متن با ویرایشگر، تصویر شاخص، دسته، نویسنده، توضیحات سئو، وضعیت)
 * بدون JS هم کامل کار می‌کند: فرم معمولی multipart، textarea برای متن، دکمه‌های ذخیره/انتشار/پیش‌نویس و پیش‌نمایش در تب جدید.
 * @var \App\Models\Article|null $article @var bool $is_new @var array $v @var array $errors @var array $users @var array $categories
 * @var bool $has_seo_column @var int $max_mb @var array $counts @var string $publicUrl @var bool $images_dir_ok */
use App\Core\View;
use App\Services\ArticleContent;

$id = $article !== null ? $article->id() : '';
$action = $article !== null ? url('/admin/articles/' . $id) : url('/admin/articles');
$back = url('/admin/articles');
$bodyHtml = ArticleContent::process((string)$v['body'])['html'];   // محتوای نمایشی ویرایشگر همیشه پاک‌سازی‌شده (حتی ورودی قدیمیِ فرم ناموفق)
$words = ArticleContent::words((string)$v['body']);
$err = static function (string $k) use ($errors): string { return (string)($errors[$k] ?? ''); };
$hasCover = $article !== null && $article->hasCover();
?>
<div class="page admin-page admin-article-form-page" data-admin-articles="form" data-article-id="<?= e($id) ?>" data-upload-url="<?= e(url('/admin/articles/upload-image')) ?>" data-preview-url="<?= e(url('/admin/articles/preview')) ?>" data-list-url="<?= e($back) ?>">
  <section class="hero-row"><div class="hero-text"><span class="eyebrow">مدیریت</span><h2>پنل مدیر</h2></div>
    <?= View::partial('admin/_tabs', ['section' => 'articles', 'counts' => $counts]) ?>
  </section>

  <div class="art-form-head">
    <a class="back-link" href="<?= e($back) ?>"><?= icon('arrow-right') ?> بازگشت به فهرست مقالات</a>
    <div class="inline-row">
      <?php if ($publicUrl !== ''): ?><a class="chip chip-live" href="<?= e($publicUrl) ?>" data-no-nav><?= icon('eye') ?> مشاهده در سایت</a><?php endif; ?>
      <span class="chip chip-soft"><?= $is_new ? 'مقالهٔ جدید' : 'ویرایش' ?></span>
    </div>
  </div>

  <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="art-form" data-article-form>
    <?= csrf_field() ?>
    <input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="art-form-grid">
      <div class="art-main">
        <section class="card">
          <div class="field<?= $err('title') !== '' ? ' has-error' : '' ?>">
            <label for="f_title">عنوان <span class="req">*</span></label>
            <input id="f_title" name="title" type="text" required maxlength="200" value="<?= e($v['title']) ?>" placeholder="مثلاً: تکنیک پومودورو برای مطالعهٔ مؤثر" data-slug-source>
            <?php if ($err('title') !== ''): ?><span class="error" data-error-for="title"><?= e($err('title')) ?></span><?php endif; ?>
          </div>
          <div class="field art-slug-field<?= $err('slug') !== '' ? ' has-error' : '' ?>">
            <label for="f_slug">اسلاگ (آدرس مقاله)</label>
            <div class="inline-row art-slug-row"><span class="art-slug-prefix muted" dir="ltr">/articles/</span><input id="f_slug" name="slug" type="text" dir="ltr" maxlength="140" value="<?= e($v['slug']) ?>" placeholder="auto" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-slug-target autocomplete="off" spellcheck="false"></div>
            <span class="hint">حروف کوچک انگلیسی، عدد و خط تیره. خالی بگذاری تا خودکار از عنوان ساخته شود<?= $is_new ? '' : '؛ تغییر آن آدرس عمومی مقاله را عوض می‌کند' ?>.</span>
            <?php if ($err('slug') !== ''): ?><span class="error" data-error-for="slug"><?= e($err('slug')) ?></span><?php endif; ?>
          </div>
          <div class="field">
            <label for="f_summary">خلاصه</label>
            <textarea id="f_summary" name="summary" rows="3" maxlength="500" data-counter="sum_count" placeholder="یک تا دو جمله برای کارت مقاله و نتایج جست‌وجو"><?= e($v['summary']) ?></textarea>
            <span class="hint"><span id="sum_count" data-counter-out="<?= e(fa((string)mb_strlen($v['summary']))) ?>"></span> از ۵۰۰ نویسه</span>
          </div>

          <div class="field art-editor-field<?= $err('body') !== '' ? ' has-error' : '' ?>">
            <label for="f_body">متن مقاله <span class="hint">(برای انتشار لازم است)</span></label>
            <div class="editor" data-editor>
              <div class="editor-toolbar" role="toolbar" aria-label="ابزارهای ویرایشگر متن" dir="rtl">
                <button type="button" class="ed-btn" data-cmd="bold" title="پررنگ (Ctrl+B)" aria-label="پررنگ"><strong>B</strong></button>
                <button type="button" class="ed-btn" data-cmd="italic" title="مورب (Ctrl+I)" aria-label="مورب"><em>I</em></button>
                <span class="ed-sep" aria-hidden="true"></span>
                <button type="button" class="ed-btn" data-block="h2" title="تیتر بخش (H2)" aria-label="تیتر بخش">H2</button>
                <button type="button" class="ed-btn" data-block="h3" title="زیرتیتر (H3)" aria-label="زیرتیتر">H3</button>
                <button type="button" class="ed-btn" data-block="p" title="متن عادی" aria-label="متن عادی">متن</button>
                <span class="ed-sep" aria-hidden="true"></span>
                <button type="button" class="ed-btn" data-cmd="insertOrderedList" title="فهرست شماره‌دار" aria-label="فهرست شماره‌دار"><?= icon('list') ?></button>
                <button type="button" class="ed-btn" data-cmd="insertUnorderedList" title="فهرست نقطه‌ای" aria-label="فهرست نقطه‌ای"><?= icon('grid') ?></button>
                <button type="button" class="ed-btn" data-block="blockquote" title="نقل‌قول" aria-label="نقل‌قول">❝</button>
                <button type="button" class="ed-btn" data-cmd="hr" title="خط افقی" aria-label="خط افقی">―</button>
                <span class="ed-sep" aria-hidden="true"></span>
                <button type="button" class="ed-btn" data-cmd="link" title="درج لینک" aria-label="درج لینک"><?= icon('link') ?></button>
                <button type="button" class="ed-btn" data-cmd="image" title="درج تصویر (آپلود تا <?= e(fa((string)$max_mb)) ?> مگابایت)" aria-label="درج تصویر"><?= icon('image') ?></button>
                <span class="ed-sep" aria-hidden="true"></span>
                <button type="button" class="ed-btn" data-cmd="undo" title="واگرد (Ctrl+Z)" aria-label="واگرد"><?= icon('refresh') ?></button>
              </div>
              <div class="editor-area article-body" data-editor-area contenteditable="true" role="textbox" aria-multiline="true" aria-label="ویرایشگر متن مقاله" dir="rtl" data-placeholder="متن مقاله را اینجا بنویس…"><?= $bodyHtml ?></div>
              <textarea id="f_body" name="body" class="editor-source" rows="14" data-editor-source placeholder="متن مقاله (HTML یا متن ساده — بدون جاوااسکریپت هم ذخیره می‌شود)"><?= e($v['body']) ?></textarea>
              <div class="editor-foot">
                <span class="hint">خروجی: HTML پاک‌سازی‌شده · تصاویر در <code dir="ltr">uploads/articles</code></span>
                <span class="editor-words muted small" data-words="<?= e(fa((string)$words)) ?>"><?= e(fa((string)$words)) ?> واژه</span>
              </div>
              <div class="editor-upload" data-editor-upload hidden><span class="spin" aria-hidden="true"></span> در حال آپلود تصویر…</div>
              <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-image-input tabindex="-1" aria-hidden="true">
            </div>
            <?php if ($err('body') !== ''): ?><span class="error" data-error-for="body"><?= e($err('body')) ?></span><?php endif; ?>
          </div>
        </section>

        <section class="card art-preview-card" data-preview-card hidden>
          <div class="card-head"><h3><?= icon('eye') ?> پیش‌نمایش</h3><span class="muted small" data-preview-meta></span></div>
          <div class="article-body art-preview-body" data-preview-body></div>
        </section>
      </div>

      <aside class="art-side">
        <section class="card">
          <div class="card-head"><h3><?= icon('rocket') ?> ذخیره و انتشار</h3></div>
          <div class="field">
            <label for="f_status">وضعیت</label>
            <select id="f_status" name="status" data-status-select>
              <option value="draft" <?= $v['status'] === 'draft' ? 'selected' : '' ?>>پیش‌نویس (فقط مدیر)</option>
              <option value="published" <?= $v['status'] === 'published' ? 'selected' : '' ?>>منتشرشده (عمومی)</option>
            </select>
          </div>
          <div class="art-submit">
            <button type="submit" name="action" value="save" class="btn btn-primary" data-submit="save"><?= icon('check') ?> ذخیره</button>
            <button type="submit" name="action" value="publish" class="btn btn-accent" data-submit="publish"><?= icon('rocket') ?> ذخیره و انتشار</button>
            <button type="submit" name="action" value="draft" class="btn btn-ghost" data-submit="draft">ذخیرهٔ پیش‌نویس</button>
          </div>
          <div class="art-form-msg" data-form-msg role="status" aria-live="polite"></div>
          <div class="art-preview-row">
            <button type="submit" class="btn btn-ghost btn-sm" formaction="<?= e(url('/admin/articles/preview')) ?>" formtarget="_blank" formnovalidate data-preview-btn title="پیش‌نمایش متن پاک‌سازی‌شده (بدون ذخیره)"><?= icon('eye') ?> پیش‌نمایش مقاله</button>
          </div>
          <p class="hint">پیش‌نویس فقط در همین پنل دیده می‌شود؛ صفحهٔ عمومی آن ۴۰۴ است.</p>
        </section>

        <section class="card">
          <div class="card-head"><h3><?= icon('image') ?> تصویر شاخص</h3></div>
          <div class="art-cover-box" data-cover-box>
            <?php if ($hasCover): ?><img src="<?= e($article->coverUrl()) ?>" alt="تصویر شاخص فعلی" data-cover-img loading="lazy"><?php else: ?><div class="art-cover-empty" data-cover-empty><?= icon('image') ?><span>بدون تصویر</span></div><?php endif; ?>
          </div>
          <div class="field<?= $err('cover') !== '' ? ' has-error' : '' ?>">
            <label for="f_cover">انتخاب فایل</label>
            <input id="f_cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" data-cover-input>
            <span class="hint">JPEG، PNG یا WebP؛ حداکثر <?= e(fa((string)$max_mb)) ?> مگابایت<?= $images_dir_ok ? '' : ' — پوشهٔ uploads/articles قابل نوشتن نیست' ?>.</span>
            <?php if ($err('cover') !== ''): ?><span class="error" data-error-for="cover"><?= e($err('cover')) ?></span><?php endif; ?>
          </div>
          <?php if ($hasCover): ?><label class="switch art-remove-cover"><input type="checkbox" name="remove_cover" value="1" data-remove-cover><span class="switch-track"></span><span class="switch-label">حذف تصویر شاخص فعلی</span></label><?php endif; ?>
        </section>

        <section class="card">
          <div class="field">
            <label for="f_category">دسته</label>
            <input id="f_category" name="category" type="text" list="art-cats" maxlength="60" value="<?= e($v['category']) ?>" placeholder="مثلاً: تکنیک مطالعه" autocomplete="off">
            <datalist id="art-cats"><?php foreach ($categories as $c): ?><option value="<?= e($c['name']) ?>"></option><?php endforeach; ?></datalist>
          </div>
          <div class="field">
            <label for="f_author">نویسنده</label>
            <select id="f_author" name="author_id">
              <option value="">— بدون نویسنده —</option>
              <?php foreach ($users as $u): ?><option value="<?= e((string)$u['id']) ?>" <?= $v['author_id'] === (string)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (@<?= e($u['username']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
        </section>

        <section class="card">
          <div class="field">
            <label for="f_seo">توضیحات سئو (متا)</label>
            <textarea id="f_seo" name="seo_description" rows="3" maxlength="300" data-counter="seo_count" placeholder="۱۲۰ تا ۱۶۰ نویسه؛ در نتایج جست‌وجو دیده می‌شود"><?= e($v['seo_description']) ?></textarea>
            <span class="hint"><span id="seo_count" data-counter-out="<?= e(fa((string)mb_strlen($v['seo_description']))) ?>"></span> از ۳۰۰ نویسه · خالی = از خلاصه ساخته می‌شود</span>
            <?php if (!$has_seo_column): ?><p class="art-warn" role="alert"><?= icon('alert') ?> ستون <code dir="ltr">seo_description</code> در دیتابیس نیست؛ برای ذخیرهٔ توضیحات سئو «نصب‌کننده / مهاجرت» (<a href="<?= e(url('/install')) ?>">/install</a>) را اجرا کن.</p><?php endif; ?>
          </div>
        </section>
      </aside>
    </div>
  </form>
</div>
