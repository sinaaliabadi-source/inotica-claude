<?php
/**
 * User — مدل کاربران (ادمین/فروشنده/خریدار)
 */
final class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [trim(mb_strtolower($email))]);
    }

    /** کاربر فعال با اسلاگ عمومی (برای صفحهٔ /@slug) */
    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch("SELECT * FROM users WHERE slug = ? AND status = 'active' LIMIT 1", [$slug]);
    }

    public static function slugExists(string $slug): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM users WHERE slug = ?', [$slug]) > 0;
    }

    /** اگر کاربر هنوز اسلاگ عمومی ندارد، یکی می‌سازد و ذخیره می‌کند؛ اسلاگ نهایی را برمی‌گرداند */
    public static function ensureSlug(int $id, string $name): string
    {
        $current = Database::column('SELECT slug FROM users WHERE id = ?', [$id]);
        if (!empty($current)) {
            return (string) $current;
        }

        $base = slugify($name) ?: ('user-' . $id);
        $slug = $base;
        $i = 1;
        while (self::slugExists($slug)) {
            $slug = $base . '-' . (++$i);
        }

        Database::run('UPDATE users SET slug = ? WHERE id = ?', [$slug, $id]);
        return $slug;
    }
}
