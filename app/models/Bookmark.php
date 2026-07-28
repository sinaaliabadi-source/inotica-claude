<?php
/**
 * Bookmark — بوکمارک polymorphic (target_type + target_id).
 */
final class Bookmark extends Model
{
    protected static string $table = 'bookmarks';

    public static function has(int $userId, string $targetType, int $targetId): bool
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM bookmarks WHERE user_id = ? AND target_type = ? AND target_id = ?',
            [$userId, $targetType, $targetId]
        ) > 0;
    }

    /** تغییر وضعیت بوکمارک؛ برمی‌گرداند active بودن نهایی */
    public static function toggle(int $userId, string $targetType, int $targetId): bool
    {
        if (self::has($userId, $targetType, $targetId)) {
            Database::run(
                'DELETE FROM bookmarks WHERE user_id = ? AND target_type = ? AND target_id = ?',
                [$userId, $targetType, $targetId]
            );
            self::adjust($targetType, $targetId, -1);
            return false;
        }
        Database::run(
            'INSERT IGNORE INTO bookmarks (user_id, target_type, target_id) VALUES (?, ?, ?)',
            [$userId, $targetType, $targetId]
        );
        self::adjust($targetType, $targetId, 1);
        return true;
    }

    /** شوکیس‌های بوکمارک‌شدهٔ کاربر */
    public static function showcasesFor(int $userId): array
    {
        return Database::fetchAll(
            "SELECT p.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM bookmarks b
             JOIN posts p ON p.id = b.target_id
             JOIN users u ON u.id = p.user_id
             WHERE b.user_id = ? AND b.target_type = 'post'
               AND p.type = 'showcase' AND p.status = 'published' AND p.deleted_at IS NULL
             ORDER BY b.id DESC",
            [$userId]
        );
    }

    private static function adjust(string $targetType, int $targetId, int $by): void
    {
        if ($targetType === Showcase::TARGET) {
            Database::run(
                'UPDATE posts SET bookmarks_count = GREATEST(0, CAST(bookmarks_count AS SIGNED) + ?) WHERE id = ?',
                [$by, $targetId]
            );
        }
    }
}
