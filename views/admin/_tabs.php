<?php /** تب‌های مشترک پنل مدیریت (نمای کلی/کاربران/تیکت‌ها/لاگ‌ها/مقالات) — حالت پیوند: هر تب یک صفحهٔ واقعی است
 * @var string $section  @var array<string, int> $counts */
$articlesCount = (int)($counts['articles'] ?? \App\Models\Article::count());
$adminTabs = [
    ['id' => 'overview', 'label' => 'نمای کلی', 'href' => url('/admin'), 'active' => $section === 'overview'],
    ['id' => 'users', 'label' => 'کاربران', 'href' => url('/admin?s=users'), 'active' => $section === 'users'],
    ['id' => 'tickets', 'label' => 'تیکت‌ها', 'href' => url('/admin?s=tickets'), 'active' => $section === 'tickets', 'count' => (int)($counts['open_tickets'] ?? 0) > 0 ? (int)$counts['open_tickets'] : null],
    ['id' => 'logs', 'label' => 'لاگ‌ها', 'href' => url('/admin?s=logs'), 'active' => $section === 'logs'],
    ['id' => 'articles', 'label' => 'مقالات', 'href' => url('/admin/articles'), 'active' => $section === 'articles', 'count' => $articlesCount > 0 ? $articlesCount : null],
];
?>
<?= \App\Core\View::partial('components/tabs', ['tabs' => $adminTabs, 'prefix' => 'adm-', 'url_key' => 's', 'links' => true, 'label' => 'بخش‌های مدیریت', 'class' => 'admin-tabs']) ?>
