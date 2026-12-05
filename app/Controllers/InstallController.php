<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\Installer;

/** Study Nest — نصب‌کننده (از مسیر /install یا فایل install.php): ساخت جداول + مهاجرت غیرمخرب + گزارش */
final class InstallController extends Controller
{
    public function show(Request $r): Response
    {
        $cfg = Config::get('db', []);
        $state = self::state();
        $report = Session::pull('install_report');
        return Response::view('install/index', [
            'title' => 'نصب Study Nest', 'page_js' => [], 'state' => $state, 'report' => is_array($report) ? $report : null,
            'env' => Installer::environment(), 'form' => ['DB_HOST' => (string)($cfg['DB_HOST'] ?? 'sql213.infinityfree.com'), 'DB_PORT' => (string)($cfg['DB_PORT'] ?? 3306), 'DB_NAME' => (string)($cfg['DB_NAME'] ?? ''), 'DB_USER' => (string)($cfg['DB_USER'] ?? ''), 'DB_PREFIX' => (string)($cfg['DB_PREFIX'] ?? 'sn_')],
            'config_file' => Config::databaseFile(Config::root()), 'writable' => self::writableTargets(), 'locked' => $state['installed'],
        ], 'layouts/bare');
    }

    /** @return array<string, mixed> */
    private static function state(): array
    {
        $configured = Config::get('db.DB_NAME', '') !== '';
        $installed = false; $tables = []; $marker = null;
        if ($configured) {
            try {
                Database::connect(Config::get('db', []));
                $installed = Installer::isInstalled();
                $tables = Installer::tableStatus();
                $marker = Database::val("SELECT value FROM {t:system_markers} WHERE name = 'installed_at'");
            } catch (\Throwable $e) { $tables = ['error' => $e->getMessage()]; }
        }
        return ['configured' => $configured, 'installed' => $installed, 'tables' => $tables, 'marker' => $marker];
    }

    /** @return array<int, string> */
    private static function writableTargets(): array
    {
        $root = Config::root();
        $targets = ['config' => $root . '/config', 'uploads' => $root . '/uploads', 'storage' => $root . '/storage', 'storage/logs' => $root . '/storage/logs'];
        $out = [];
        foreach ($targets as $k => $dir) {
            if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
            $out[$k] = (is_dir($dir) && is_writable($dir)) ? 'قابل نوشتن' : 'قابل نوشتن نیست';
        }
        $docRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($docRoot !== '') {
            $outside = rtrim(dirname($docRoot), '/\\') . '/sn-config';
            $out['sn-config (خارج از htdocs)'] = (is_dir($outside) && is_writable($outside)) ? 'قابل نوشتن' : 'وجود ندارد / قابل نوشتن نیست (اختیاری)';
        }
        return $out;
    }

    public function run(Request $r): Response
    {
        $state = self::state();
        $key = (string)($r->post['install_key'] ?? '');
        $needKey = $state['installed'];
        $admin = Auth::user();
        $isAdmin = $admin !== null && (string)$admin->role === 'admin';
        if ($needKey && !$isAdmin && !self::keyMatches($key)) {
            Session::flash('error', 'نصب قبلاً انجام شده؛ برای اجرای مجدد (بدون حذف داده) با حساب مدیر وارد شو یا کلید TEST_KEY را وارد کن.');
            return Response::redirect(url('/install'));
        }
        $v = new Validator($r->post, ['DB_HOST' => 'required|max:120', 'DB_NAME' => 'required|max:80', 'DB_USER' => 'required|max:80', 'DB_PORT' => 'int|min:1|max:65535', 'DB_PREFIX' => 'regex:/^[a-z0-9_]{0,10}$/'], ['DB_HOST' => 'میزبان', 'DB_NAME' => 'نام پایگاه داده', 'DB_USER' => 'نام کاربری', 'DB_PORT' => 'پورت', 'DB_PREFIX' => 'پیشوند جداول']);
        if ($v->fails()) {
            Session::flash('error', implode(' ', $v->errors()));
            return Response::redirect(url('/install'));
        }
        $cfg = ['DB_HOST' => $r->string('DB_HOST'), 'DB_PORT' => $r->int('DB_PORT', 3306), 'DB_NAME' => $r->string('DB_NAME'), 'DB_USER' => $r->string('DB_USER'), 'DB_PASS' => (string)($r->post['DB_PASS'] ?? ''), 'DB_PREFIX' => $r->string('DB_PREFIX') !== '' ? $r->string('DB_PREFIX') : 'sn_', 'TEST_KEY' => (string)($r->post['TEST_KEY'] ?? Config::get('db.TEST_KEY', '')), 'DEBUG' => false];
        // اگر رمز خالی فرستاده شد و قبلاً تنظیم شده، همان رمز قبلی
        if ($cfg['DB_PASS'] === '' && Config::get('db.DB_NAME', '') === $cfg['DB_NAME']) { $cfg['DB_PASS'] = (string)Config::get('db.DB_PASS', ''); }
        try {
            Database::connect($cfg);
        } catch (\Throwable $e) {
            Session::flash('error', 'اتصال به پایگاه داده برقرار نشد: ' . self::safeError($e));
            return Response::redirect(url('/install'));
        }
        $report = ['config' => Installer::writeDatabaseConfig($cfg), 'schema' => Installer::ensureSchema(), 'migrated' => Installer::migrateV1()];
        if (!is_dir(Config::root() . '/uploads')) { @mkdir(Config::root() . '/uploads', 0775, true); }
        if (!is_dir(Config::root() . '/storage/logs')) { @mkdir(Config::root() . '/storage/logs', 0775, true); }
        // نشان نصب
        try {
            Database::run('DELETE FROM {t:system_markers} WHERE name = ?', ['installed_at']);
            Database::insert('system_markers', ['name' => 'installed_at', 'value' => Database::now(), 'updated_at' => Database::now()]);
            $adminName = Validator::normalizeUsername($r->string('admin_username'));
            if ($adminName !== '') { Database::update('users', ['role' => 'admin'], 'username = ?', [$adminName]); }
        } catch (\Throwable $e) { $report['errors'][] = $e->getMessage(); }
        Session::set('install_report', $report);
        Session::flash('success', 'نصب/به‌روزرسانی انجام شد. هیچ داده‌ای حذف نشد.');
        return Response::redirect(url('/install'));
    }

    private static function keyMatches(string $key): bool
    {
        $want = (string)(getenv('SN_INSTALL_KEY') ?: Config::get('db.TEST_KEY', ''));
        return $want !== '' && $key !== '' && hash_equals($want, $key);
    }

    private static function safeError(\Throwable $e): string
    {
        $m = $e->getMessage();
        return mb_substr(preg_replace('/password=[^;\s]*/i', 'password=***', $m) ?? $m, 0, 200);
    }
}
