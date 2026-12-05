<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\RoomService;

/** Study Nest — جست‌وجوی اتاق‌ها و کاربران */
final class SearchController extends Controller
{
    public function index(Request $r): Response
    {
        $q = mb_substr(trim($r->string('q')), 0, 60);
        $res = $q === '' ? ['rooms' => [], 'users' => []] : RoomService::search($q);
        if ($r->wantsJson()) { return Response::json(['ok' => true, 'q' => $q, 'rooms' => $res['rooms'], 'users' => $res['users']]); }
        return Response::view('search/index', ['title' => 'جست‌وجو', 'page_js' => ['assets/js/app.js'], 'q' => $q, 'rooms' => $res['rooms'], 'users' => $res['users']]);
    }
}
