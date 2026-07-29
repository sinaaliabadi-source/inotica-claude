<?php
/**
 * Showcase — ثبت «شوکیس» توسط کاربران؛ انتشار فقط پس از تأیید ادمین.
 */
final class Showcase extends Model
{
    protected static string $table = 'showcases';

    public const STATUS_LABELS = [
        'pending'   => 'در انتظار تأیید',
        'published' => 'منتشرشده',
        'rejected'  => 'ردشده',
    ];

    /** شوکیس‌های یک کاربر */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll('SELECT * FROM showcases WHERE user_id = ? ORDER BY id DESC', [$userId]);
    }

    public static function findByIdForUser(int $id, int $userId): ?array
    {
        return Database::fetch('SELECT * FROM showcases WHERE id = ? AND user_id = ? LIMIT 1', [$id, $userId]);
    }

    /** ثبت شوکیس جدید؛ وضعیت اولیه همیشه pending (در انتظار تأیید ادمین) */
    public static function createForUser(array $d): int
    {
        return Database::insert(
            'INSERT INTO showcases (user_id, title, slug, tagline, description, demo_url, status)
             VALUES (?, ?, ?, ?, ?, ?, "pending")',
            [
                (int) $d['user_id'],
                $d['title'],
                self::uniqueSlug((string) $d['title']),
                $d['tagline'] ?? null,
                $d['description'] ?? null,
                $d['demo_url'] ?? null,
            ]
        );
    }

    /** ویرایش توسط کاربر فقط تا وقتی هنوز در انتظار تأیید است */
    public static function updatePending(int $id, int $userId, array $d): void
    {
        Database::run(
            'UPDATE showcases SET title = ?, tagline = ?, description = ?, demo_url = ?
             WHERE id = ? AND user_id = ? AND status = "pending"',
            [$d['title'], $d['tagline'] ?? null, $d['description'] ?? null, $d['demo_url'] ?? null, $id, $userId]
        );
    }

    public static function adminListing(array $f = []): array
    {
        $where  = ['1=1'];
        $params = [];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[]  = 's.status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT s.*, u.name AS user_name, u.mobile AS user_mobile
             FROM showcases s JOIN users u ON u.id = s.user_id
             WHERE $whereSql ORDER BY s.id DESC LIMIT 300",
            $params
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM showcases WHERE id = ? LIMIT 1', [$id]);
    }

    /** تأیید: pending → published */
    public static function approve(int $id): void
    {
        Database::run(
            "UPDATE showcases SET status = 'published', published_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'pending'",
            [$id]
        );
    }

    /** رد: pending → rejected */
    public static function reject(int $id): void
    {
        Database::run("UPDATE showcases SET status = 'rejected' WHERE id = ? AND status = 'pending'", [$id]);
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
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
