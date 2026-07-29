<?php
/**
 * Showcase — ثبت «شوکیس» توسط کاربران؛ بلافاصله پس از ثبت منتشر می‌شود (بدون تأیید ادمین).
 */
final class Showcase extends Model
{
    protected static string $table = 'showcases';

    /** شوکیس‌های یک کاربر */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll('SELECT * FROM showcases WHERE user_id = ? ORDER BY id DESC', [$userId]);
    }

    public static function findByIdForUser(int $id, int $userId): ?array
    {
        return Database::fetch('SELECT * FROM showcases WHERE id = ? AND user_id = ? LIMIT 1', [$id, $userId]);
    }

    /** ثبت شوکیس جدید؛ بلافاصله منتشر می‌شود */
    public static function createForUser(array $d): int
    {
        return Database::insert(
            'INSERT INTO showcases (user_id, title, slug, tagline, description, demo_url, screenshot)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $d['user_id'],
                $d['title'],
                self::uniqueSlug((string) $d['title']),
                $d['tagline'] ?? null,
                $d['description'] ?? null,
                $d['demo_url'] ?? null,
                $d['screenshot'] ?? null,
            ]
        );
    }

    /** ویرایش شوکیس توسط مالک آن */
    public static function updateForUser(int $id, int $userId, array $d): void
    {
        Database::run(
            'UPDATE showcases SET title = ?, tagline = ?, description = ?, demo_url = ?, screenshot = ?
             WHERE id = ? AND user_id = ?',
            [$d['title'], $d['tagline'] ?? null, $d['description'] ?? null, $d['demo_url'] ?? null, $d['screenshot'] ?? null, $id, $userId]
        );
    }

    public static function adminListing(): array
    {
        return Database::fetchAll(
            'SELECT s.*, u.name AS user_name, u.mobile AS user_mobile
             FROM showcases s JOIN users u ON u.id = s.user_id
             ORDER BY s.id DESC LIMIT 300'
        );
    }

    /** فهرست عمومی شوکیس‌ها برای صفحهٔ کامیونیتی */
    public static function communityListing(): array
    {
        return Database::fetchAll(
            'SELECT s.*, u.name AS user_name, u.slug AS user_slug
             FROM showcases s JOIN users u ON u.id = s.user_id
             ORDER BY s.id DESC LIMIT 100'
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM showcases WHERE slug = ? LIMIT 1', [$slug]);
    }

    /** اسلاگ یکتا (حروف فارسی حفظ می‌شود) */
    public static function uniqueSlug(string $title): string
    {
        $base = slugify($title);
        if ($base === '') {
            $base = 'showcase';
        }
        $slug = $base;
        $i = 1;
        while (self::findBySlug($slug) !== null) {
            $slug = $base . '-' . (++$i);
        }
        return $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    }
}
