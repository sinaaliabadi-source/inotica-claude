<?php
/**
 * Upvote — آپ‌ووت polymorphic (target_type + target_id). قصد رنکه، نه لایک.
 * شمارندهٔ posts.upvotes_count و users.upvotes_received_count نگه‌داری می‌شود.
 */
final class Upvote extends Model
{
    protected static string $table = 'upvotes';

    public static function has(int $userId, string $targetType, int $targetId): bool
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM upvotes WHERE user_id = ? AND target_type = ? AND target_id = ?',
            [$userId, $targetType, $targetId]
        ) > 0;
    }

    /**
     * تغییر وضعیت آپ‌ووت. برمی‌گرداند: ['active'=>bool, 'created'=>bool]
     * created=true یعنی آپ‌ووت جدید ثبت شد (برای ارسال اعلان).
     */
    public static function toggle(int $userId, string $targetType, int $targetId): array
    {
        if (self::has($userId, $targetType, $targetId)) {
            Database::run(
                'DELETE FROM upvotes WHERE user_id = ? AND target_type = ? AND target_id = ?',
                [$userId, $targetType, $targetId]
            );
            self::adjustCounters($targetType, $targetId, -1);
            return ['active' => false, 'created' => false];
        }

        Database::run(
            'INSERT IGNORE INTO upvotes (user_id, target_type, target_id) VALUES (?, ?, ?)',
            [$userId, $targetType, $targetId]
        );
        self::adjustCounters($targetType, $targetId, 1);
        return ['active' => true, 'created' => true];
    }

    /** آپ‌ووت‌شده‌های کاربر روی مجموعه‌ای از postها — برای علامت‌گذاری در فید */
    public static function userVotedPostIds(int $userId, array $postIds): array
    {
        $postIds = array_values(array_filter(array_map('intval', $postIds)));
        if ($postIds === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($postIds), '?'));
        $rows = Database::fetchAll(
            "SELECT target_id FROM upvotes WHERE user_id = ? AND target_type = 'post' AND target_id IN ($ph)",
            array_merge([$userId], $postIds)
        );
        return array_map(static fn ($r) => (int) $r['target_id'], $rows);
    }

    /** تعداد آپ‌ووت‌های ثبت‌شدهٔ کاربر از یک زمان (برای rate-limit ساعتی) */
    public static function countByUserSince(int $userId, string $sinceUtc): int
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM upvotes WHERE user_id = ? AND created_at >= ?',
            [$userId, $sinceUtc]
        );
    }

    /** به‌روزرسانی شمارندهٔ post و upvotes_received نویسنده */
    private static function adjustCounters(string $targetType, int $targetId, int $by): void
    {
        if ($targetType !== Showcase::TARGET) {
            return;
        }
        Database::run(
            'UPDATE posts SET upvotes_count = GREATEST(0, CAST(upvotes_count AS SIGNED) + ?) WHERE id = ?',
            [$by, $targetId]
        );
        $authorId = (int) Database::column('SELECT user_id FROM posts WHERE id = ? LIMIT 1', [$targetId]);
        if ($authorId > 0) {
            User::incr($authorId, 'upvotes_received_count', $by);
        }
    }
}
