<?php
declare(strict_types=1);
/**
 * DarsBox — تعریف مسیرها (Clean URL؛ بدون پسوند). فایل توسط index.php و install.php و تست‌ها بارگذاری می‌شود.
 * @param \App\Core\Router $r
 */
use App\Controllers\AdminController;
use App\Controllers\AdminArticleController;
use App\Controllers\ArticleController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\CalendarController;
use App\Controllers\ConsultationController;
use App\Controllers\DashboardController;
use App\Controllers\InstallController;
use App\Controllers\LandingController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\PwaController;
use App\Controllers\RoomController;
use App\Controllers\SearchController;
use App\Controllers\SettingsController;
use App\Controllers\StudyController;
use App\Controllers\SupportController;
use App\Controllers\ToolsController;

return static function (\App\Core\Router $r): void {
    // ---------------------------------------------------------------- عمومی
    // صفحهٔ اصلی: مهمان → لندینگ DarsBox؛ کاربر واردشده → داشبورد (میان‌افزار guest)
    $r->get('/', [LandingController::class, 'index'], ['guest']);
    // PWA: manifest پویا و صفحهٔ آفلاین (بدون میان‌افزار installed؛ حتی قبل از نصب جواب می‌دهند)
    $r->get('/manifest.webmanifest', [PwaController::class, 'manifest']);
    $r->get('/offline', [PwaController::class, 'offline']);
    $r->get('/pwa-diag', [PwaController::class, 'diag']);   // تشخیص نصب (عمومی، بدون دیتابیس): خروجی JSON برای کاربر/پشتیبانی
    $r->get('/login', [AuthController::class, 'showLogin'], ['guest']);
    $r->get('/register', [AuthController::class, 'showRegister'], ['guest']);
    $r->post('/auth/login', [AuthController::class, 'login'], ['guest']);
    $r->post('/auth/register', [AuthController::class, 'register'], ['guest']);
    $r->post('/auth/logout', [AuthController::class, 'logout'], ['auth']);

    // ---------------------------------------------------------------- نصب
    $r->get('/install', [InstallController::class, 'show']);
    $r->post('/install', [InstallController::class, 'run']);

    // ---------------------------------------------------------------- داشبورد
    $r->get('/dashboard', [DashboardController::class, 'index'], ['installed', 'auth']);

    // ---------------------------------------------------------------- سالن مطالعه
    $r->get('/rooms', [RoomController::class, 'index'], ['installed', 'auth']);
    $r->get('/rooms/create', [RoomController::class, 'createForm'], ['installed', 'auth']);
    $r->post('/rooms', [RoomController::class, 'store'], ['installed', 'auth']);
    $r->post('/rooms/join', [RoomController::class, 'joinByCode'], ['installed', 'auth']);
    $r->get('/rooms/{slug}', [RoomController::class, 'show'], ['installed', 'auth']);
    $r->get('/rooms/{slug}/settings', [RoomController::class, 'settingsForm'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/settings', [RoomController::class, 'update'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/join', [RoomController::class, 'join'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/leave', [RoomController::class, 'leave'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/delete', [RoomController::class, 'delete'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/members/{user}/{action}', [RoomController::class, 'memberDecide'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/chat', [RoomController::class, 'chat'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/break', [RoomController::class, 'requestBreak'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/break/end', [RoomController::class, 'endBreak'], ['installed', 'auth']);
    $r->post('/rooms/{slug}/break/{id}/{action}', [RoomController::class, 'decideBreak'], ['installed', 'auth']);

    // ---------------------------------------------------------------- مطالعه (میز شخصی + زمان سروری)
    $r->get('/desk', [StudyController::class, 'desk'], ['installed', 'auth']);
    $r->post('/study/start', [StudyController::class, 'start'], ['installed', 'auth']);
    $r->post('/study/stop', [StudyController::class, 'stop'], ['installed', 'auth']);
    $r->post('/study/log', [StudyController::class, 'logManual'], ['installed', 'auth']);

    // ---------------------------------------------------------------- پروفایل
    $r->get('/profile', [ProfileController::class, 'show'], ['installed', 'auth']);
    $r->get('/profile/{username}', [ProfileController::class, 'show'], ['installed', 'auth']);
    $r->post('/profile/{username}/follow', [ProfileController::class, 'follow'], ['installed', 'auth']);
    $r->post('/profile/{username}/unfollow', [ProfileController::class, 'unfollow'], ['installed', 'auth']);

    // ---------------------------------------------------------------- تقویم
    $r->get('/calendar', [CalendarController::class, 'index'], ['installed', 'auth']);
    $r->post('/calendar/events', [CalendarController::class, 'storeEvent'], ['installed', 'auth']);
    $r->post('/calendar/plan', [CalendarController::class, 'savePlan'], ['installed', 'auth']);
    $r->post('/calendar/tasks', [CalendarController::class, 'addTask'], ['installed', 'auth']);
    $r->post('/calendar/events/{id}', [CalendarController::class, 'updateEvent'], ['installed', 'auth']);
    $r->post('/calendar/events/{id}/toggle', [CalendarController::class, 'toggleDone'], ['installed', 'auth']);
    $r->post('/calendar/events/{id}/delete', [CalendarController::class, 'deleteEvent'], ['installed', 'auth']);
    $r->post('/calendar/tasks/{id}/toggle', [CalendarController::class, 'toggleTask'], ['installed', 'auth']);
    $r->post('/calendar/tasks/{id}/delete', [CalendarController::class, 'deleteTask'], ['installed', 'auth']);

    // ---------------------------------------------------------------- مقالات (بخش پنجم ناوبری) — خواندن عمومی؛ نوشتن در پنل مدیریت (مرحلهٔ بعد)
    $r->get('/articles', [ArticleController::class, 'index'], ['installed']);
    $r->get('/articles/{slug}', [ArticleController::class, 'show'], ['installed']);

    // ---------------------------------------------------------------- تنظیمات / اعلان / ابزار / مشاوره / پشتیبانی / جست‌وجو
    $r->get('/settings', [SettingsController::class, 'index'], ['installed', 'auth']);
    $r->post('/settings/account', [SettingsController::class, 'updateAccount'], ['installed', 'auth']);
    $r->post('/settings/avatar', [SettingsController::class, 'avatar'], ['installed', 'auth']);
    $r->post('/settings/avatar/remove', [SettingsController::class, 'removeAvatar'], ['installed', 'auth']);
    $r->post('/settings/password', [SettingsController::class, 'changePassword'], ['installed', 'auth']);
    $r->post('/settings/sessions/revoke', [SettingsController::class, 'revokeSession'], ['installed', 'auth']);
    $r->post('/settings/sessions/revoke-others', [SettingsController::class, 'revokeOthers'], ['installed', 'auth']);
    $r->post('/settings/goal', [SettingsController::class, 'updateGoal'], ['installed', 'auth']);
    $r->post('/settings/notifications', [SettingsController::class, 'updatePrefs'], ['installed', 'auth']);
    $r->post('/settings/appearance', [SettingsController::class, 'updateAppearance'], ['installed', 'auth']);

    $r->get('/notifications', [NotificationController::class, 'index'], ['installed', 'auth']);
    $r->post('/notifications/read-all', [NotificationController::class, 'readAll'], ['installed', 'auth']);
    $r->post('/notifications/{id}/read', [NotificationController::class, 'read'], ['installed', 'auth']);

    $r->get('/tools', [ToolsController::class, 'soon'], ['installed', 'auth']);
    $r->get('/tools/lab', [ToolsController::class, 'index'], ['installed', 'auth']);
    $r->post('/tools/assistant/ask', [ToolsController::class, 'ask'], ['installed', 'auth']);
    $r->post('/tools/assistant/forget/{id}', [ToolsController::class, 'forget'], ['installed', 'auth']);
    $r->get('/tools/assistant/learned', [ToolsController::class, 'learned'], ['installed', 'auth']);

    $r->get('/consultation', [ConsultationController::class, 'index'], ['installed', 'auth']);
    $r->post('/consultation/waitlist', [ConsultationController::class, 'waitlist'], ['installed', 'auth']);

    $r->get('/support', [SupportController::class, 'index'], ['installed', 'auth']);
    $r->post('/support', [SupportController::class, 'store'], ['installed', 'auth']);

    $r->get('/search', [SearchController::class, 'index'], ['installed', 'auth']);

    // ---------------------------------------------------------------- API (JSON)
    $r->get('/api/clock', [ApiController::class, 'clock'], ['installed']);
    $r->post('/api/heartbeat', [ApiController::class, 'heartbeat'], ['installed', 'auth']);
    $r->get('/api/poll', [ApiController::class, 'poll'], ['installed', 'auth']);
    $r->get('/api/study', [StudyController::class, 'state'], ['installed', 'auth']);
    $r->get('/api/rooms/{slug}/chat', [ApiController::class, 'chat'], ['installed', 'auth']);
    $r->get('/api/rooms/{slug}/presence', [ApiController::class, 'presence'], ['installed', 'auth']);

    // ---------------------------------------------------------------- مدیریت
    $r->get('/admin', [AdminController::class, 'index'], ['installed', 'auth', 'admin']);
    $r->post('/admin/users/{id}/role', [AdminController::class, 'setRole'], ['installed', 'auth', 'admin']);
    $r->post('/admin/tickets/{id}/reply', [AdminController::class, 'replyTicket'], ['installed', 'auth', 'admin']);
    $r->post('/admin/tickets/{id}/close', [AdminController::class, 'closeTicket'], ['installed', 'auth', 'admin']);

    // ---------------------------------------------------------------- مدیریت مقالات (مرحلهٔ ۵) — مسیرهای ثابت قبل از {id}
    $r->get('/admin/articles', [AdminArticleController::class, 'index'], ['installed', 'auth', 'admin']);
    $r->get('/admin/articles/new', [AdminArticleController::class, 'create'], ['installed', 'auth', 'admin']);
    $r->get('/admin/articles/{id}/edit', [AdminArticleController::class, 'edit'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles', [AdminArticleController::class, 'store'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/preview', [AdminArticleController::class, 'preview'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/upload-image', [AdminArticleController::class, 'uploadImage'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/cleanup-images', [AdminArticleController::class, 'cleanupImages'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/{id}', [AdminArticleController::class, 'update'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/{id}/delete', [AdminArticleController::class, 'delete'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/{id}/publish', [AdminArticleController::class, 'publish'], ['installed', 'auth', 'admin']);
    $r->post('/admin/articles/{id}/unpublish', [AdminArticleController::class, 'unpublish'], ['installed', 'auth', 'admin']);
};
