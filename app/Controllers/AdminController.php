<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\Installer;
use App\Services\Throttle;

/** DarsBox — مدیریت (فقط role=admin): نمای کلی، کاربران، تیکت‌ها، لاگ (مقالات: AdminArticleController) */
final class AdminController extends Controller
{
    public function index(Request $r): Response
    {
        $s = $r->string('s');
        if ($s === 'articles') { return (new AdminArticleController())->index($r); }   // /admin?s=articles همان فهرست مقالات (تب پنل)
        $s = in_array($s, ['users', 'tickets', 'logs'], true) ? $s : 'overview';
        $data = ['title' => 'مدیریت', 'page_js' => ['assets/js/app.js'], 'section' => $s,
            'counts' => [
                'users' => (int)Database::val('SELECT COUNT(*) FROM {t:users}'), 'rooms' => (int)Database::val('SELECT COUNT(*) FROM {t:rooms} WHERE deleted_at IS NULL'),
                'sessions' => (int)Database::val('SELECT COUNT(*) FROM {t:study_sessions} WHERE ended_at IS NULL'), 'study_logs' => (int)Database::val('SELECT COUNT(*) FROM {t:study_logs}'),
                'open_tickets' => (int)Database::val("SELECT COUNT(*) FROM {t:support_tickets} WHERE status = 'open'"),
                'articles' => (int)Database::val('SELECT COUNT(*) FROM {t:articles}'),
            ],
            'env' => Installer::environment(), 'db' => Installer::dbInfo(), 'installed' => Installer::isInstalled(), 'debug' => (bool)Config::get('app.debug', false),
        ];
        if ($s === 'users') {
            $q = mb_substr(trim($r->string('q')), 0, 40);
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $data['users'] = $q === '' ? Database::all('SELECT id, username, name, role, grade, created_at, last_login, last_seen_at FROM {t:users} ORDER BY created_at DESC LIMIT 300')
                : Database::all('SELECT id, username, name, role, grade, created_at, last_login, last_seen_at FROM {t:users} WHERE username LIKE ? OR name LIKE ? ORDER BY created_at DESC LIMIT 100', [$like, $like]);
            $data['q'] = $q;
        } elseif ($s === 'tickets') {
            $data['tickets'] = Database::all('SELECT t.*, u.username, u.name FROM {t:support_tickets} t LEFT JOIN {t:users} u ON u.id = t.user_id ORDER BY (t.status = \'open\') DESC, t.created_at DESC LIMIT 200');
        } elseif ($s === 'logs') {
            $file = Config::storagePath(Config::root()) . '/logs/app-' . gmdate('Y-m-d') . '.log';
            $lines = is_file($file) ? array_slice(array_reverse(array_slice(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -200)), 0, 200) : [];
            $data['log_lines'] = array_map(static function (string $l): string { return mb_substr($l, 0, 400); }, $lines);
            $data['log_file'] = basename($file);
        }
        return Response::view('admin/index', $data);
    }

    public function setRole(Request $r, array $p): Response
    {
        $me = $this->user();
        $id = (string)($p['id'] ?? '');
        $role = (string)($r->post['role'] ?? '');
        if (!in_array($role, ['user', 'admin'], true)) { return $this->fail($r, 'نقش نامعتبر.', '/admin?s=users'); }
        if ($id === (string)$me->id && $role !== 'admin') { return $this->fail($r, 'نقش خودت را نمی‌توانی پایین بیاوری.', '/admin?s=users'); }
        $n = Database::update('users', ['role' => $role], 'id = ?', [$id]);
        return $n > 0 ? $this->done($r, 'نقش کاربر تغییر کرد.', '/admin?s=users') : $this->fail($r, 'کاربر پیدا نشد.', '/admin?s=users');
    }

    public function replyTicket(Request $r, array $p): Response
    {
        $id = (string)($p['id'] ?? '');
        $t = Database::one('SELECT * FROM {t:support_tickets} WHERE id = ?', [$id]);
        if ($t === null) { return $this->fail($r, 'تیکت پیدا نشد.', '/admin?s=tickets'); }
        $body = clean_text((string)($r->post['reply'] ?? ''), 3000);
        if ($body === '') { return $this->fail($r, 'متن پاسخ را بنویس.', '/admin?s=tickets'); }
        Database::update('support_tickets', ['reply' => $body, 'status' => 'answered', 'replied_at' => Database::now()], 'id = ?', [$id]);
        \App\Models\Notification::notify((string)$t['user_id'], 'system', 'پاسخ پشتیبانی', 'به تیکت «' . $t['subject'] . '» پاسخ داده شد.', '/support');
        return $this->done($r, 'پاسخ ثبت و به کاربر اطلاع داده شد.', '/admin?s=tickets');
    }

    public function closeTicket(Request $r, array $p): Response
    {
        Database::update('support_tickets', ['status' => 'closed'], 'id = ?', [(string)($p['id'] ?? '')]);
        return $this->done($r, 'تیکت بسته شد.', '/admin?s=tickets');
    }
}
