<?php
/**
 * Auth — احراز هویت و کنترل نقش
 * سشن امن (httponly, samesite=Lax, secure در HTTPS)، password_hash/verify،
 * بازتولید شناسهٔ سشن پس از لاگین.
 */
final class Auth
{
    /** راه‌اندازی سشن امن — یک‌بار در بوت‌استرپ صدا زده می‌شود */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = (bool) config('cookie_secure', true);
        session_name((string) config('session_name', 'inotica_sid'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** تلاش برای ورود؛ در صورت موفقیت آرایهٔ کاربر را برمی‌گرداند وگرنه null */
    public static function attempt(string $email, string $password, array $roles = ['admin']): ?array
    {
        $email = trim(mb_strtolower($email));
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $sql = "SELECT * FROM users
                WHERE email = ? AND status = 'active'
                  AND role IN ($placeholders)
                LIMIT 1";
        $params = array_merge([$email], $roles);
        $user = Database::fetch($sql, $params);

        if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        // به‌روزرسانی هش در صورت تغییر الگوریتم
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [
                password_hash($password, PASSWORD_DEFAULT), $user['id'],
            ]);
        }

        self::login($user);
        return $user;
    }

    public static function login(array $user): void
    {
        $slug = User::ensureSlug((int) $user['id'], (string) $user['name']);

        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'id'    => (int) $user['id'],
            'role'  => $user['role'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'slug'  => $slug,
        ];
        Database::run('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?', [$user['id']]);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['auth']['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION['auth'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['auth']['id']) ? (int) $_SESSION['auth']['id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['auth']['role'] ?? null;
    }

    public static function is(string $role): bool
    {
        return self::role() === $role;
    }

    /** فقط لاگین لازم است (هر نقشی)؛ در غیر این صورت به /login */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('/login');
        }
    }

    /** محافظ نقش ادمین؛ در غیر این صورت ریدایرکت به لاگین یا 403 */
    public static function requireAdmin(): void
    {
        if (!self::check()) {
            redirect('/login');
        }
        if (!self::is('admin')) {
            abort(403);
        }
    }

    /** محافظ نقش فروشنده */
    public static function requireSeller(): void
    {
        if (!self::check()) {
            redirect('/login');
        }
        if (!self::is('seller')) {
            abort(403);
        }
    }

    /** محافظ نقش خریدار */
    public static function requireBuyer(): void
    {
        if (!self::check()) {
            redirect('/login');
        }
        if (!self::is('buyer')) {
            abort(403);
        }
    }

    /** مسیر داشبورد پیش‌فرض هر نقش — برای ریدایرکت پس از ورود */
    public static function dashboardPath(?string $role = null): string
    {
        return match ($role ?? self::role()) {
            'admin'  => '/admin',
            'seller' => '/seller/dashboard',
            'buyer'  => '/buyer/dashboard',
            default  => '/',
        };
    }
}
