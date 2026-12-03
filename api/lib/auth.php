<?php
if (!defined('SN_API')) { http_response_code(403); exit('Forbidden'); }
/**
 * Study Nest — احراز هویت
 *  • رمز عبور: password_hash()/password_verify() (bcrypt/argon2 بسته به سرور)
 *  • حساب‌های منتقل‌شده از حالت محلی: «sha256:<hex>» یا «fnv:<hex>» — پس از اولین ورود موفق به هش امن ارتقا می‌یابند
 *  • توکن ورود: ۳۲ بایت تصادفی؛ در دیتابیس فقط sha256 آن ذخیره می‌شود؛ در مرورگر داخل کوکی HttpOnly
 */

function sn_hash_password(string $pw): string { return password_hash($pw, PASSWORD_DEFAULT); }

function sn_needs_rehash(string $stored): bool
{
    if (strpos($stored, 'sha256:') === 0 || strpos($stored, 'fnv:') === 0) return true;
    return password_needs_rehash($stored, PASSWORD_DEFAULT);
}

/** معادلِ U.hash کلایند (FNV-1a روی واحد‌های UTF-16) — فقط برای راستی‌آزمایی حساب‌های محلی قدیمی */
function sn_fnv_js(string $s): string
{
    $b = mb_convert_encoding($s, 'UTF-16LE', 'UTF-8');
    $h = 2166136261;
    $n = strlen($b);
    for ($i = 0; $i + 1 < $n; $i += 2) {
        $h ^= (ord($b[$i]) | (ord($b[$i + 1]) << 8));
        $h = ($h * 16777619) & 0xFFFFFFFF;
    }
    return dechex($h);
}

function sn_verify_password(string $pw, string $stored): bool
{
    if (strpos($stored, 'sha256:') === 0) return hash_equals(substr($stored, 7), hash('sha256', 'studynest::' . $pw));
    if (strpos($stored, 'fnv:') === 0)    return hash_equals(strtolower(substr($stored, 4)), sn_fnv_js('studynest::' . $pw));
    if (strlen($pw) > 72) $pw = substr($pw, 0, 72);
    return password_verify($pw, $stored);
}

/** معادل U.normalize کلاینت (برای یکتایی نام کاربری فارسی/عربی) */
function sn_normalize_username(string $s): string
{
    $s = (string)$s;
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s;          // اعراب
    $s = str_replace(['ي', 'ى', 'ك', 'ة', 'ؤ', 'إ', 'أ', 'آ'], ['ی', 'ی', 'ک', 'ه', 'و', 'ا', 'ا', 'ا'], $s);
    $s = str_replace("\u{200C}", ' ', $s);                                           // نیم‌فاصله
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
    $s = preg_replace('/^\s+|\s+$/u', '', $s) ?? $s;
    $s = mb_strtolower($s, 'UTF-8');
    $s = preg_replace('/\s+/u', '', $s) ?? $s;
    return $s;
}

// ------------------------------------------------------------------ توکن
function sn_issue_token(PDO $db, string $userId, string $ua): string
{
    $raw = bin2hex(random_bytes(32));
    $days = max(1, (int)sn_config('TOKEN_DAYS', 30));
    sn_q($db, 'INSERT INTO ' . sn_tbl('auth_tokens') . ' (token_hash, user_id, user_agent, created_at, expires_at) VALUES (?,?,?,?,?)',
        [hash('sha256', $raw), $userId, mb_substr($ua, 0, 255), sn_utc(), gmdate('Y-m-d H:i:s', time() + $days * 86400)]);
    // تمیزکاری سبک: توکن‌های منقضی همین کاربر
    sn_q($db, 'DELETE FROM ' . sn_tbl('auth_tokens') . ' WHERE user_id = ? AND expires_at < ?', [$userId, sn_utc()]);
    return $raw;
}

function sn_user_by_token(PDO $db, $token): ?array
{
    if (!is_string($token) || $token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $row = sn_one($db, 'SELECT t.seq, t.expires_at, t.last_seen_at, u.* FROM ' . sn_tbl('auth_tokens') . ' t JOIN ' . sn_tbl('users') . ' u ON u.id = t.user_id WHERE t.token_hash = ?', [hash('sha256', $token)]);
    if (!$row) return null;
    if (sn_ts($row['expires_at']) < time()) { sn_q($db, 'DELETE FROM ' . sn_tbl('auth_tokens') . ' WHERE seq = ?', [$row['seq']]); return null; }
    // last_seen_at فقط هر ۶۰ ثانیه یک‌بار به‌روز می‌شود (poll هر ۸ ثانیه است؛ نوشتن روی هر درخواست سهمیهٔ کوئری هاست را می‌سوزاند)
    $seen = sn_ts($row['last_seen_at'] ?? null);
    if ($seen === null || time() - $seen >= 60) sn_q($db, 'UPDATE ' . sn_tbl('auth_tokens') . ' SET last_seen_at = ? WHERE seq = ?', [sn_utc(), $row['seq']]);
    unset($row['last_seen_at']);
    return $row;
}

function sn_delete_token(PDO $db, $token): void
{
    if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) sn_q($db, 'DELETE FROM ' . sn_tbl('auth_tokens') . ' WHERE token_hash = ?', [hash('sha256', $token)]);
}

// ------------------------------------------------------------------ شکل JSON کاربر (همان چیزی که Store انتظار دارد)
function sn_user_doc(array $u, bool $self = false): array
{
    $av = json_decode((string)($u['avatar_json'] ?? '{}'), true);
    $doc = [
        'id' => $u['id'], 'username' => $u['username'], 'name' => $u['name'],
        'grade' => $u['grade'], 'school' => $u['school'], 'city' => $u['city'],
        'avatar' => is_array($av) ? $av : new stdClass(),
        'clockStyle' => $u['clock_style'] === 'analog' ? 'analog' : 'digital',
        'dailyGoalMin' => (int)$u['daily_goal_min'],
        'createdAt' => sn_iso($u['created_at']),
        'lastLogin' => sn_iso($u['last_login'] ?? null),
        'sample' => false,
    ];
    if ($self) { $doc['email'] = (string)($u['email'] ?? ''); $doc['phone'] = (string)($u['phone'] ?? ''); $doc['lastDaySeen'] = $u['last_day_seen'] ?? null; }
    return $doc;
}

/** نقشهٔ id → سند کاربر برای چند کاربر */
function sn_users_map(PDO $db, array $ids, string $selfId = ''): array
{
    $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));
    $out = [];
    foreach (array_chunk($ids, 200) as $chunk) {
        $ph = implode(',', array_fill(0, count($chunk), '?'));
        foreach (sn_all($db, 'SELECT * FROM ' . sn_tbl('users') . ' WHERE id IN (' . $ph . ')', $chunk) as $u) $out[$u['id']] = sn_user_doc($u, $u['id'] === $selfId);
    }
    return $out;
}
