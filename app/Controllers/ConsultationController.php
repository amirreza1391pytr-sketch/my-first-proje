<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\Profanity;

/** Study Nest — مشاوره (COMING SOON): رابط اختصاصی + فهرست انتظار واقعی در پایگاه داده */
final class ConsultationController extends Controller
{
    public const TOPICS = ['برنامه‌ریزی درسی', 'کنکور و آزمون‌ها', 'تمرکز و انگیزه', 'اضطراب امتحان', 'انتخاب رشته', 'سایر'];

    public function index(Request $r): Response
    {
        $u = $this->user();
        $mine = Database::one('SELECT * FROM {t:consultations} WHERE user_id = ? ORDER BY created_at DESC LIMIT 1', [(string)$u->id]);
        return Response::view('consultation/index', ['title' => 'مشاوره', 'page_js' => ['assets/js/app.js'], 'topics' => self::TOPICS, 'mine' => $mine, 'waitlist_count' => (int)Database::val('SELECT COUNT(*) FROM {t:consultations}')]);
    }

    public function waitlist(Request $r): Response
    {
        $u = $this->user();
        $mine = Database::one('SELECT id FROM {t:consultations} WHERE user_id = ?', [(string)$u->id]);
        if ($mine !== null) { return $this->fail($r, 'قبلاً در فهرست انتظار ثبت کرده‌ای.', '/consultation'); }
        $v = new Validator($r->post, ['topic' => 'required|in:' . implode(',', self::TOPICS), 'note' => 'max:500'], ['topic' => 'موضوع']);
        $note = clean_text($r->string('note'), 500);
        if ($note !== '' && Profanity::word($note) !== null) { $v->errors['note'] = 'متن مناسب نیست.'; }
        if ($v->fails()) { return $this->fail($r, implode(' ', $v->errors()), '/consultation'); }
        Database::insert('consultations', ['user_id' => (string)$u->id, 'topic' => $r->string('topic'), 'status' => 'waitlist', 'note' => $note, 'created_at' => Database::now()]);
        return $this->done($r, 'در فهرست انتظار مشاوره ثبت شدی؛ به محض راه‌اندازی خبرت می‌کنیم.', '/consultation');
    }
}
