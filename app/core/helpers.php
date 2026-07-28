<?php
/**
 * توابع کمکی سراسری اینوتیکا
 * escape خروجی، تاریخ شمسی، فرمت قیمت تومان، ارقام فارسی، asset/url و ...
 * هیچ خروجی مستقیم از input؛ همه‌جا از e() استفاده کنید.
 */

/* ---------------------------------------------------------------
 * دسترسی به پیکربندی
 * ------------------------------------------------------------- */
function config(?string $key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $path = dirname(__DIR__, 2) . '/config/config.php';
        $cfg  = is_file($path) ? require $path : [];
    }
    if ($key === null) {
        return $cfg;
    }
    // پشتیبانی از نقطه: db.host
    $ref = $cfg;
    foreach (explode('.', $key) as $seg) {
        if (is_array($ref) && array_key_exists($seg, $ref)) {
            $ref = $ref[$seg];
        } else {
            return $default;
        }
    }
    return $ref;
}

/* ---------------------------------------------------------------
 * escape خروجی HTML  (تنها راه چاپ داده در ویوها)
 * ------------------------------------------------------------- */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* escape برای مقدار داخل attribute (همان e کافی است، برای خوانایی) */
function eattr($value): string
{
    return e($value);
}

/* ---------------------------------------------------------------
 * URL و asset
 * ------------------------------------------------------------- */
function base_url(string $path = ''): string
{
    $base = rtrim((string) config('base_url', ''), '/');
    if ($path === '') {
        return $base ?: '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function url(string $path = ''): string
{
    return base_url($path);
}

/* نسخه‌گذاری ساده برای cache-busting بر اساس زمان تغییر فایل */
function asset(string $path): string {
    $rel = '/assets/' . ltrim($path, '/');
    $abs = BASE_PATH . '/public_html' . $rel;
    $v   = is_file($abs) ? filemtime($abs) : null;
    return $v ? ($rel . '?v=' . $v) : $rel;
}

/* آدرس سرو مدیای کامیونیتی (ذخیره‌شده در storage، سرو از طریق MediaController) */
function media_url(?string $storagePath): string
{
    return $storagePath ? url('/media/' . ltrim($storagePath, '/')) : '';
}

/* ---------------------------------------------------------------
 * ارقام فارسی و فرمت قیمت (تومان)
 * ------------------------------------------------------------- */
function fa_digits($value): string
{
    $en = ['0','1','2','3','4','5','6','7','8','9'];
    $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    return str_replace($en, $fa, (string) $value);
}

/* گروه‌بندی سه‌رقمی + تبدیل به فارسی: 12000000 => «۱۲٬۰۰۰٬۰۰۰» */
function fa_number($value): string
{
    return fa_digits(number_format((float) $value, 0, '.', '٬'));
}

/* قیمت تومان کامل: 12000000 => «۱۲٬۰۰۰٬۰۰۰ تومان» */
function toman($value): string
{
    return fa_number($value) . ' تومان';
}

/* قیمت خلاصهٔ میلیونی مثل پروتوتایپ: 12000000 => «۱۲ میلیون تومان» */
function toman_short($value): string
{
    $m = round(((float) $value / 1000000) * 10) / 10;
    $s = (fmod($m, 1.0) === 0.0) ? (string) (int) $m : rtrim(rtrim(number_format($m, 1, '.', ''), '0'), '.');
    return fa_digits($s) . ' میلیون تومان';
}

/* ---------------------------------------------------------------
 * تاریخ شمسی (تبدیل میلادی به جلالی — بدون هیچ پکیج)
 * ------------------------------------------------------------- */
function gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $g_d_m = [0,31,59,90,120,151,181,212,243,273,304,334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
          + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

/**
 * فرمت تاریخ شمسی از یک رشتهٔ تاریخ/تایم‌استمپ.
 * $fmt: Y=سال، m=ماه دو رقمی، d=روز دو رقمی، H:i زمان، M=نام ماه فارسی.
 * خروجی با ارقام فارسی.
 */
function jdate(string $format = 'Y/m/d', $datetime = 'now'): string
{
    try {
        $ts = ($datetime instanceof DateTimeInterface)
            ? $datetime->getTimestamp()
            : (is_numeric($datetime) ? (int) $datetime : strtotime((string) $datetime));
        if ($ts === false) {
            $ts = time();
        }
    } catch (\Throwable $e) {
        $ts = time();
    }

    $gy = (int) date('Y', $ts);
    $gm = (int) date('n', $ts);
    $gd = (int) date('j', $ts);
    [$jy, $jm, $jd] = gregorian_to_jalali($gy, $gm, $gd);

    $months = [1=>'فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];

    $out = '';
    $len = strlen($format);
    for ($i = 0; $i < $len; $i++) {
        $c = $format[$i];
        switch ($c) {
            case 'Y': $out .= $jy; break;
            case 'm': $out .= str_pad((string) $jm, 2, '0', STR_PAD_LEFT); break;
            case 'n': $out .= $jm; break;
            case 'd': $out .= str_pad((string) $jd, 2, '0', STR_PAD_LEFT); break;
            case 'j': $out .= $jd; break;
            case 'M': $out .= $months[$jm]; break;
            case 'H': $out .= date('H', $ts); break;
            case 'i': $out .= date('i', $ts); break;
            case '\\': $i++; $out .= $format[$i] ?? ''; break;
            default:  $out .= $c;
        }
    }
    return fa_digits($out);
}

/* ---------------------------------------------------------------
 * ورودی امن و مقادیر فرم
 * ------------------------------------------------------------- */
function request(string $key, $default = null)
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function post(string $key, $default = null)
{
    return $_POST[$key] ?? $default;
}

function get(string $key, $default = null)
{
    return $_GET[$key] ?? $default;
}

/* بازگرداندن مقدار قبلی فرم پس از خطا (escape‌شده) */
function old(string $key, $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function set_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/* ---------------------------------------------------------------
 * پیام فلش
 * ------------------------------------------------------------- */
function flash(string $type, ?string $msg = null)
{
    if ($msg === null) {
        $m = $_SESSION['_flash'][$type] ?? null;
        unset($_SESSION['_flash'][$type]);
        return $m;
    }
    $_SESSION['_flash'][$type] = $msg;
    return null;
}

/* ---------------------------------------------------------------
 * ریدایرکت و خطا
 * ------------------------------------------------------------- */
function redirect(string $path): void
{
    $loc = preg_match('#^https?://#', $path) ? $path : base_url($path);
    header('Location: ' . $loc);
    exit;
}

function abort(int $code = 404, string $message = ''): void
{
    http_response_code($code);
    $view = dirname(__DIR__) . '/views/errors/' . $code . '.php';
    if (is_file($view)) {
        require $view;
    } else {
        echo e($message ?: ('خطای ' . $code));
    }
    exit;
}

/* ---------------------------------------------------------------
 * IP کاربر (برای rate-limit و لاگ) — بدون اعتماد به هدرهای جعلی
 * ------------------------------------------------------------- */
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* IP کاربر به‌صورت باینری بسته‌شده (سازگار VARBINARY(16) و BLOB) */
function ip_bin(): ?string
{
    $packed = @inet_pton(client_ip());
    return $packed === false ? null : $packed;
}

/* ---------------------------------------------------------------
 * تولید رشتهٔ تصادفی امن (توکن دانلود، کد سفارش و ...)
 * ------------------------------------------------------------- */
function random_token(int $bytes = 24): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

/* ---------------------------------------------------------------
 * اعتبارسنجی‌های پرکاربرد
 * ------------------------------------------------------------- */
function valid_mobile(string $v): bool
{
    return (bool) preg_match('/^09\d{9}$/', trim($v));
}

function valid_name(string $v): bool
{
    $len = mb_strlen(trim($v));
    return $len >= 2 && $len <= 100;
}

function valid_email(string $v): bool
{
    return $v === '' || (bool) filter_var($v, FILTER_VALIDATE_EMAIL);
}

/**
 * فقط URLهای http/https را می‌پذیرد؛ در غیر این صورت null.
 * جلوی طرح‌های خطرناک مثل javascript: و data: را در href می‌گیرد.
 */
function safe_http_url(string $v): ?string
{
    $v = trim($v);
    if ($v === '' || !filter_var($v, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string) parse_url($v, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $v : null;
}

/* ---------------------------------------------------------------
 * اعتبارسنجی و نرمال‌سازی اطلاعات بانکی (پرامپت #۶)
 * ------------------------------------------------------------- */
/* فقط ارقام را نگه می‌دارد (ارقام فارسی/عربی هم به لاتین تبدیل می‌شوند) */
function digits_only(string $v): string
{
    $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    $ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    $en = ['0','1','2','3','4','5','6','7','8','9'];
    $v = str_replace($fa, $en, $v);
    $v = str_replace($ar, $en, $v);
    return preg_replace('/\D+/', '', $v) ?? '';
}

/* شماره کارت: دقیقاً ۱۶ رقم (پس از حذف فاصله/خط تیره) */
function valid_card_number(string $v): bool
{
    return (bool) preg_match('/^\d{16}$/', digits_only($v));
}

/* شبا ایران: IR + ۲۴ رقم. ورودی با/بدون IR و فاصله پذیرفته می‌شود. */
function normalize_iban(string $v): string
{
    $v = strtoupper(trim($v));
    $v = preg_replace('/\s+/', '', $v) ?? '';
    // اگر با IR شروع نشده ولی ۲۴ رقم است، IR اضافه کن
    if (preg_match('/^\d{24}$/', digits_only($v)) && !str_starts_with($v, 'IR')) {
        return 'IR' . digits_only($v);
    }
    return $v;
}

function valid_iban_ir(string $v): bool
{
    return (bool) preg_match('/^IR\d{24}$/', normalize_iban($v));
}

/* اسلاگ ساده که حروف فارسی را حفظ می‌کند */
function slugify(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/\s+/u', '-', $text);
    $text = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $text);
    $text = preg_replace('/\-+/u', '-', $text);
    return trim($text, '-');
}
