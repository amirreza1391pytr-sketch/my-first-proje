<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

/**
 * DarsBox — مقالات: مسیر پنجم ناوبری اصلی. تا پیاده‌سازی سیستم مقالات (مرحلهٔ بعد) این کنترلر فقط
 * صفحهٔ «به‌زودی» را نشان می‌دهد تا آیتم منو هیچ‌وقت بن‌بست (۴۰۴) نباشد؛ هیچ دادهٔ ساختگی رندر نمی‌شود.
 */
final class ArticleController extends Controller
{
    /** موضوع‌های در دست ساخت (فقط عنوانِ موضوع‌ها؛ نه مقاله) */
    private const COMING_SOON = ['برنامه‌ریزی درسی', 'تکنیک‌های مطالعه', 'مدیریت زمان', 'آمادگی کنکور', 'یادداشت‌برداری', 'تمرکز و انگیزه'];

    public function index(Request $r): Response
    {
        return Response::view('articles/soon', ['title' => 'مقالات', 'page_heading' => 'مقالات', 'page_js' => [], 'topics' => self::COMING_SOON]);
    }
}
