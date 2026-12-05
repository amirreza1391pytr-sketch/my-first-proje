<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Study Nest — اعتبارسنجی ورودی سمت سرور
 * قواعد: required | min:n | max:n | email | regex:/…/ | in:a,b,c | numeric | same:field | username | password | date | time | url
 */
final class Validator
{
    /** @var array<string, string> */
    public array $errors = [];
    /** @var array<string, mixed> */
    private array $data;
    /** @var array<string, string> */
    private array $labels;

    /** @param array<string, mixed> $data  @param array<string, string> $rules  @param array<string, string> $labels */
    public function __construct(array $data, array $rules, array $labels = [])
    {
        $this->data = $data;
        $this->labels = $labels;
        foreach ($rules as $field => $ruleStr) {
            $value = $data[$field] ?? null;
            $label = $labels[$field] ?? $field;
            $numericField = (bool)preg_match('/(^|\|)(int|numeric)(\||$)/', $ruleStr);   // min/max برای فیلد عددی: مقایسهٔ عددی
            foreach (explode('|', $ruleStr) as $rule) {
                if ($rule === '') { continue; }
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name !== 'required' && self::isEmpty($value)) { continue; }   // قواعد دیگر روی مقدار خالی اعمال نمی‌شوند (مگر required)
                $ok = true;
                switch ($name) {
                    case 'required': $ok = !self::isEmpty($value); break;
                    case 'min': $ok = (is_string($value) && !$numericField) ? mb_strlen($value) >= (int)$arg : (is_numeric($value) && (float)$value >= (float)$arg); break;
                    case 'max': $ok = (is_string($value) && !$numericField) ? mb_strlen($value) <= (int)$arg : (is_numeric($value) && (float)$value <= (float)$arg); break;
                    case 'email': $ok = is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false; break;
                    case 'url': $ok = is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false; break;
                    case 'numeric': $ok = is_numeric($value); break;
                    case 'int': $ok = is_numeric($value) && (string)(int)$value === (string)$value; break;
                    case 'in': $ok = is_scalar($value) && in_array((string)$value, explode(',', (string)$arg), true); break;
                    case 'same': $ok = (string)$value === (string)($data[(string)$arg] ?? null); break;
                    case 'regex': $ok = is_string($value) && preg_match((string)$arg, $value) === 1; break;
                    case 'date': $ok = is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && checkdate((int)substr($value, 5, 2), (int)substr($value, 8, 2), (int)substr($value, 0, 4)); break;
                    case 'time': $ok = is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1; break;
                    case 'username': $ok = is_string($value) && preg_match('/^[a-z0-9._-]{3,32}$/', self::normalizeUsername($value)) === 1; break;
                    case 'password': $ok = is_string($value) && mb_strlen($value) >= 8 && preg_match('/[A-Za-z\d]/u', $value) === 1; break;
                    case 'accepted': $ok = in_array($value, ['1', 1, 'on', 'true', true], true); break;
                    default: $ok = true;
                }
                if (!$ok) { $this->errors[$field] = self::message($name, $label, (string)$arg); break; }
            }
        }
    }

    public function fails(): bool { return $this->errors !== []; }
    public function passes(): bool { return $this->errors === []; }
    /** @return array<string, string> */
    public function errors(): array { return $this->errors; }

    private static function isEmpty($v): bool { return $v === null || $v === '' || (is_array($v) && $v === []); }

    private static function message(string $rule, string $label, string $arg): string
    {
        switch ($rule) {
            case 'required': return "«{$label}» الزامی است.";
            case 'min': return "«{$label}» باید حداقل {$arg} کاراکتر باشد.";
            case 'max': return "«{$label}» حداکثر {$arg} کاراکتر باشد.";
            case 'email': return "«{$label}» باید ایمیل معتبر باشد.";
            case 'url': return "«{$label}» باید نشانی معتبر باشد.";
            case 'numeric': return "«{$label}» باید عدد باشد.";
            case 'int': return "«{$label}» باید عدد صحیح باشد.";
            case 'in': return "«{$label}» باید یکی از موارد مجاز باشد.";
            case 'same': return "«{$label}» تأیید نشد.";
            case 'regex': return "«{$label}» معتبر نیست.";
            case 'date': return "«{$label}» باید تاریخ معتبر باشد.";
            case 'time': return "«{$label}» باید ساعت معتبر باشد.";
            case 'username': return "نام کاربری ۳ تا ۳۲ حرف انگلیسی کوچک، عدد، نقطه، خط تیره یا زیرخط باشد.";
            case 'password': return "رمز عبور باید حداقل ۸ کاراکتر و شامل حرف یا عدد باشد.";
            case 'accepted': return "«{$label}» باید تأیید شود.";
        }
        return "«{$label}» معتبر نیست.";
    }

    /** نرمال‌سازی نام کاربری: عربی→فارسی، حذف اعراب/نیم‌فاصله، حروف کوچک */
    public static function normalizeUsername(string $u): string
    {
        $u = trim($u);
        $u = str_replace(["\u{200C}", "\u{200D}", "\u{200E}", "\u{200F}"], '', $u);
        $u = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $u) ?? $u;
        $u = str_replace(['ي', 'ك', 'ك'], ['ی', 'ک', 'ک'], $u);
        $u = mb_strtolower($u);
        $u = preg_replace('/[^a-z0-9._-]/', '', $u) ?? '';
        return substr($u, 0, 32);
    }

    public static function randomToken(int $bytes = 16): string { return bin2hex(random_bytes($bytes)); }
}
