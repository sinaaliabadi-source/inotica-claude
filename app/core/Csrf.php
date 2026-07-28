<?php
/**
 * Csrf — توکن ضدجعل درخواست برای همهٔ فرم‌ها
 * توکن در سشن نگه‌داری و با hash_equals مقایسه می‌شود.
 */
final class Csrf
{
    private const KEY = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /** فیلد مخفی آمادهٔ درج در فرم */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function check(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION[self::KEY])
            && hash_equals($_SESSION[self::KEY], $token);
    }

    /** اعتبارسنجی درخواست POST؛ در صورت شکست 419 و توقف */
    public static function verify(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        $token = $_POST['_csrf'] ?? null;
        if (!self::check($token)) {
            http_response_code(419);
            exit('توکن امنیتی نامعتبر است. صفحه را تازه کنید و دوباره تلاش کنید.');
        }
    }
}

/* میان‌بر برای ویوها */
function csrf_field(): string { return Csrf::field(); }
function csrf_token(): string { return Csrf::token(); }
