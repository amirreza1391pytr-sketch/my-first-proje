<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Notification;

/** Study Nest — اعلان‌های واقعی (پایگاه داده) */
final class NotificationController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        return Response::view('notifications/index', [
            'title' => 'اعلان‌ها', 'page_js' => ['assets/js/app.js'],
            'items' => Database::all('SELECT * FROM {t:notifications} WHERE user_id = ? ORDER BY created_at DESC LIMIT 200', [(string)$u->id]),
            'unread' => Notification::unreadCount((string)$u->id),
        ]);
    }

    public function read(Request $r, array $p): Response
    {
        $u = $this->user();
        Database::update('notifications', ['read_at' => Database::now()], 'id = ? AND user_id = ? AND read_at IS NULL', [(string)($p['id'] ?? ''), (string)$u->id]);
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'unread' => Notification::unreadCount((string)$u->id)]); }
        return Response::redirect(url('/notifications'));
    }

    public function readAll(Request $r): Response
    {
        $u = $this->user();
        Notification::markAllRead((string)$u->id);
        return $this->done($r, 'همه خوانده شد.', '/notifications');
    }
}
