<?php
declare(strict_types=1);
namespace App\Core;

/**
 * DarsBox — درخواست HTTP (مسیر تمیز، ورودی، IP، …) + سازندهٔ جعلی برای تست
 */
final class Request
{
    public string $method;
    public string $path;
    public string $base;      // پوشهٔ نصب، مثل '' یا '/study'
    public array $query;
    public array $post;
    public array $files;
    public array $server;

    private function __construct(string $method, string $path, string $base, array $query, array $post, array $files, array $server)
    {
        $this->method = strtoupper($method);
        $this->path = $path;
        $this->base = $base;
        $this->query = $query;
        $this->post = $post;
        $this->files = $files;
        $this->server = $server;
    }

    public static function capture(): self
    {
        $s = $_SERVER;
        $uri = (string)($s['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        // اسکریپت در زیرپوشه نصب شده باشد: پایه را از SCRIPT_NAME می‌گیریم
        $script = (string)($s['SCRIPT_NAME'] ?? '/index.php');
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($base === '.' || $base === '/') { $base = ''; }
        $scriptName = basename($script);
        // وقتی rewrite کار نمی‌کند: /index.php/rooms/abc
        if (substr($path, -strlen($scriptName)) === $scriptName) { $path = substr($path, 0, -strlen($scriptName)); }
        if ($base !== '' && strpos($path, $base) === 0) { $path = substr($path, strlen($base)); }
        $path = '/' . trim($path, '/');
        if ($path !== '/') { $path = rtrim($path, '/'); }
        $post = $_POST;
        // بدنهٔ JSON (fetch از api.js) هم مثل فرم در دسترس است
        $ctype = strtolower((string)($s['CONTENT_TYPE'] ?? ''));
        if (strpos($ctype, 'application/json') !== false) {
            $raw = (string)file_get_contents('php://input');
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) { $post = array_merge($post, $decoded); }
            }
        }
        return new self((string)($s['REQUEST_METHOD'] ?? 'GET'), $path === '' ? '/' : $path, $base, $_GET, $post, $_FILES, $s);
    }

    /** مسیر کامل (با پوشهٔ نصب) برای لینک‌های داخلی */
    public function full_path(): string { return ($this->base === '' ? '' : $this->base) . $this->path; }

    /** درخواست جعلی برای تست */
    public static function fake(string $method, string $path, array $post = [], array $query = [], array $server = [], array $files = []): self
    {
        $server = array_merge(['REQUEST_METHOD' => strtoupper($method), 'REQUEST_URI' => $path, 'SCRIPT_NAME' => '/index.php', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost'], $server);
        if (strpos($path, '?') !== false) { [$path, $qs] = explode('?', $path, 2); parse_str($qs, $fromPath); $query = array_merge($fromPath, $query); }
        return new self($method, '/' . trim($path, '/'), '', $query, $post, $files, $server);
    }

    public function isPost(): bool { return $this->method === 'POST'; }

    public function input(string $key, $default = null)
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $v = $this->input($key);
        return is_scalar($v) ? trim((string)$v) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->input($key);
        return is_numeric($v) ? (int)$v : $default;
    }

    public function bool(string $key): bool
    {
        $v = $this->input($key);
        return $v === '1' || $v === 1 || $v === 'on' || $v === 'true';
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $v = $this->server[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    public function ip(): string
    {
        return substr((string)($this->server['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    /**
     * حالت «اپ» (WebView اندروید/ios): UA مرورگر جاسازی‌شده («; wv)») یا نشانهٔ سفارشی «DarsBoxApp» در UA،
     * یا کوکی darsbox_app (ساخته‌شده از پارامتر ?app=1 در index.php). فقط ظاهر را تغییر می‌دهد (بدون تغییر دسترسی).
     * از چیدمان‌ها با View::appMode() صدا زده می‌شود.
     */
    public function isApp(): bool
    {
        $ua = $this->userAgent();
        if (strpos($ua, '; wv)') !== false || stripos($ua, 'DarsBoxApp') !== false) { return true; }
        return preg_match('/(^|;\s*)darsbox_app=1(;|$)/', (string)($this->server['HTTP_COOKIE'] ?? '')) === 1;
    }

    public function userAgent(): string
    {
        return substr((string)($this->server['HTTP_USER_AGENT'] ?? ''), 0, 250);
    }

    public function isSecure(): bool
    {
        return strtolower((string)($this->server['HTTPS'] ?? '')) === 'on' || (int)($this->server['SERVER_PORT'] ?? 0) === 443;
    }

    public function host(): string
    {
        return (string)($this->server['HTTP_HOST'] ?? 'localhost');
    }

    /**
     * درخواست «بخشی» برای ناوبری بدون رفرش (nav.js هدر X-DarsBox-Partial: 1 می‌فرستد):
     * سرور فقط محتوای صفحه را به‌صورت JSON برمی‌گرداند (بدون چیدمان/سایدبار/نوار بالا).
     * میان‌افزارها (auth/admin/installed) دقیقاً مثل درخواست عادی اجرا می‌شوند.
     */
    public function wantsPartial(): bool
    {
        $v = strtolower($this->header('X-DarsBox-Partial'));
        return $v === '1' || $v === 'html' || $v === 'true';
    }

    /** مسیر کامل با رشتهٔ پرس‌وجو (برای کلید تاریخچه/ناوبری) */
    public function pathWithQuery(): string
    {
        $qs = http_build_query($this->query);
        return $this->full_path() . ($qs !== '' ? '?' . $qs : '');
    }

    /** درخواستِ AJAX/JSON (هدر X-Requested-With یا مسیر /api/ یا Accept: application/json) */
    public function wantsJson(): bool
    {
        if ($this->wantsPartial()) { return true; }
        if (strpos($this->path, '/api/') === 0) { return true; }
        if (strtolower($this->header('X-Requested-With')) === 'xmlhttprequest') { return true; }
        return strpos(strtolower($this->header('Accept')), 'application/json') !== false && strpos(strtolower($this->header('Accept')), 'text/html') === false;
    }
}
