<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Jalali;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Follow;
use App\Models\User;
use App\Services\RoomService;
use App\Services\SessionService;
use App\Services\Stats;

/** Study Nest — پروفایل: کارت کاربر، تحلیل‌گر، دستاوردها، دنبال‌کردن */
final class ProfileController extends Controller
{
    public function show(Request $r, array $p = []): Response
    {
        $me = $this->user();
        $username = Validator::normalizeUsername((string)($p['username'] ?? $r->string('username')));
        $user = $username === '' ? $me : User::findByUsername($username);
        if ($user === null) { return (new ErrorController())->notFound($r); }
        $uid = (string)$user->id;
        $isMe = $uid === (string)$me->id;
        $today = Jalali::today();
        $tab = in_array($r->string('tab'), ['analysis', 'achievements'], true) ? $r->string('tab') : 'analysis';
        $period = in_array($r->string('period'), ['this_week', 'last_week', 'this_month', 'last_month'], true) ? $r->string('period') : 'this_week';
        $total = Stats::totalMinutes($uid);
        $report = Stats::periodReport($uid, $period, $today);
        return Response::view('profile/show', [
            'title' => $user->displayName(), 'page_heading' => 'پروفایل', 'page_js' => ['assets/js/profile.js'],
            'profile' => $user, 'is_me' => $isMe, 'tab' => $tab, 'period' => $period,
            'level' => level_for($total), 'total' => $total,
            'followers' => Follow::followersCount($uid), 'following' => Follow::followingCount($uid),
            'is_following' => !$isMe && Follow::isFollowing((string)$me->id, $uid),
            'streak' => Stats::streak($uid, $today), 'report' => $report,
            'achievements' => Stats::achievements($uid, $today),
            'rooms' => RoomService::forUser($uid),
            'recent_sessions' => Database::all('SELECT s.*, r.name AS room_name, r.slug AS room_slug FROM {t:study_sessions} s LEFT JOIN {t:rooms} r ON r.id = s.room_id WHERE s.user_id = ? AND s.ended_at IS NOT NULL ORDER BY s.ended_at DESC LIMIT 10', [$uid]),
            'today' => $today,
        ]);
    }

    public function follow(Request $r, array $p): Response
    {
        $me = $this->user();
        $target = User::findByUsername(Validator::normalizeUsername((string)($p['username'] ?? '')));
        if ($target === null) { return $this->fail($r, 'کاربر پیدا نشد.', '/profile'); }
        if ($target->id === $me->id) { return $this->fail($r, 'نمی‌توانی خودت را دنبال کنی.', '/profile'); }
        if (Follow::follow((string)$me->id, (string)$target->id)) {
            \App\Models\Notification::notify((string)$target->id, 'follow', 'دنبال‌کنندهٔ جدید', $me->displayName() . ' تو را دنبال می‌کند.', '/profile/' . $me->username);
        }
        return $this->done($r, $target->displayName() . ' را دنبال می‌کنی.', '/profile/' . $target->username);
    }

    public function unfollow(Request $r, array $p): Response
    {
        $me = $this->user();
        $target = User::findByUsername(Validator::normalizeUsername((string)($p['username'] ?? '')));
        if ($target === null) { return $this->fail($r, 'کاربر پیدا نشد.', '/profile'); }
        Follow::unfollow((string)$me->id, (string)$target->id);
        return $this->done($r, 'دنبال‌کردن متوقف شد.', '/profile/' . $target->username);
    }
}
