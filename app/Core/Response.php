<?php
declare(strict_types=1);
namespace App\Core;

/**
 * DarsBox — پاسخ HTTP (بدون ارسال مستقیم هدر در کنترلرها → قابل تست)
 * هدرهای امنیتی همیشه در send() اضافه می‌شوند (روی LiteSpeed/InfinityFree نمی‌توان از Header در .htaccess استفاده کرد).
 */
final class Response
{
    public int $status;
    /** @var array<string, string> */
    public array $headers;
    public string $body;

    /** @param array<string, string> $headers */
    public function __construct(string $body = '', int $status = 200, array $headers = [])
    {
        $this->body = $body;
        $this->status = $status;
        $this->headers = $headers;
    }

    public static function html(string $body, int $status = 200): self { return new self($body, $status, ['Content-Type' => 'text/html; charset=utf-8']); }

    /** @param mixed $data */
    public static function json($data, int $status = 200): self
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return new self($json === false ? '{"ok":false,"error":"json"}' : $json, $status, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function redirect(string $to, int $status = 302): self
    {
        return new self('', $status, ['Location' => $to]);
    }

    /** رندر قالب (با چیدمان پیش‌فرض). در درخواست «بخشی» (ناوبری بدون رفرش) فقط محتوای صفحه به‌صورت JSON برمی‌گردد. */
    public static function view(string $template, array $data = [], ?string $layout = 'layouts/app', int $status = 200): self
    {
        if ($layout !== null && $layout !== '' && View::partialRequested()) { return self::json(View::partialPayload($template, $data, $layout), $status); }
        return self::html(View::render($template, $data, $layout), $status);
    }

    public function with(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function withCookie(string $name, string $value, int $expires = 0, string $path = '/'): self
    {
        $secure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        $this->headers['Set-Cookie'] = sprintf('%s=%s; Path=%s; Expires=%d; HttpOnly; SameSite=Lax%s', $name, $value, $path, $expires, $secure ? '; Secure' : '');
        return $this;
    }

    public function send(): void
    {
        if (Config::get('app.preview')) {
            // فقط پیش‌نمایش محلی (tools/preview/bootstrap.php آن را روشن می‌کند): هدرها را به‌صورت بلوک متنی برمی‌گردانیم
            echo "\n--SN-HEADERS--\n" . json_encode(['status' => $this->status, 'headers' => $this->headers + self::securityHeaders()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n--SN-BODY--\n";
            echo $this->body;
            return;
        }
        if (!headers_sent()) {
            http_response_code($this->status);
            $this->headers += self::securityHeaders();
            // سیاست کش: صفحه‌های HTML فقط در حافظهٔ خصوصی مرورگر (و هرگز در کش اشتراکی)؛ JSON/API هیچ‌وقت کش نشود
            if (!isset($this->headers['Cache-Control'])) { $this->headers['Cache-Control'] = self::cachePolicy((string)($this->headers['Content-Type'] ?? '')); }
            foreach ($this->headers as $k => $v) {
                if (strtolower((string)$k) === 'location') { $v = (string)$v; }
                header($k . ': ' . $v, true);
            }
        }
        echo $this->body;
    }

    /** سیاست کش بر اساس نوع محتوا: HTML → فقط کش خصوصی مرورگر؛ JSON (API) → هرگز */
    public static function cachePolicy(string $contentType): string
    {
        return strpos($contentType, 'application/json') !== false ? 'no-store' : 'private, max-age=0, must-revalidate';
    }

    /** هدرهای نهایی یک پاسخ (امنیتی + کش) — برای تست‌ها */
    /** @return array<string, string> */
    public function finalHeaders(): array
    {
        $h = $this->headers + self::securityHeaders();
        if (!isset($h['Cache-Control'])) { $h['Cache-Control'] = self::cachePolicy((string)($h['Content-Type'] ?? '')); }
        return $h;
    }

    /** @return array<string, string> */
    public static function securityHeaders(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-XSS-Protection' => '0',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; worker-src 'self'; manifest-src 'self'",
        ];
    }
}
