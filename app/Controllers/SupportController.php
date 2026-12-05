<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\Profanity;
use App\Services\Throttle;

/** Study Nest — پشتیبانی: تیکت‌های واقعی */
final class SupportController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        return Response::view('support/index', [
            'title' => 'پشتیبانی', 'page_js' => ['assets/js/app.js'],
            'tickets' => Database::all('SELECT * FROM {t:support_tickets} WHERE user_id = ? ORDER BY created_at DESC LIMIT 50', [(string)$u->id]),
        ]);
    }

    public function store(Request $r): Response
    {
        $u = $this->user();
        if (!Throttle::hit('ticket:' . (string)$u->id, 10, 86400)) { return $this->fail($r, 'تیکت‌های زیادی فرستاده‌ای؛ فردا دوباره.', '/support'); }
        $v = new Validator($r->post, ['subject' => 'required|min:3|max:120', 'body' => 'required|min:10|max:3000'], ['subject' => 'موضوع', 'body' => 'متن']);
        $subject = clean_text($r->string('subject'), 120); $body = clean_text((string)($r->post['body'] ?? ''), 3000);
        if (Profanity::word($subject . ' ' . $body) !== null) { $v->errors['body'] = 'لطفاً با احترام بنویس.'; }
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), '/support'); }
        Database::insert('support_tickets', ['id' => new_id('tk'), 'user_id' => (string)$u->id, 'subject' => $subject, 'body' => $body, 'status' => 'open', 'reply' => null, 'created_at' => Database::now(), 'replied_at' => null]);
        if ((string)$u->role !== 'admin') {
            foreach (Database::all('SELECT id FROM {t:users} WHERE role = ?', ['admin']) as $a) {
                \App\Models\Notification::notify((string)$a['id'], 'system', 'تیکت پشتیبانی جدید', $u->displayName() . ': ' . $subject, '/admin?s=tickets');
            }
        }
        return $this->done($r, 'تیکت ثبت شد؛ پاسخ در همین صفحه نمایش داده می‌شود.', '/support');
    }
}
