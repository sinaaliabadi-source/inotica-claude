<?php
/**
 * Follow — رابطهٔ فالو کاربر↔کاربر. شمارنده‌های users نیز نگه‌داری می‌شوند.
 */
final class Follow extends Model
{
    protected static string $table = 'follows';

    public static function isFollowing(int $followerId, int $followingId): bool
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = ?',
            [$followerId, $followingId]
        ) > 0;
    }

    /** فالو کردن؛ در صورت جدید بودن true و در غیر این صورت false برمی‌گرداند */
    public static function follow(int $followerId, int $followingId): bool
    {
        if ($followerId === $followingId || self::isFollowing($followerId, $followingId)) {
            return false;
        }
        Database::run(
            'INSERT IGNORE INTO follows (follower_id, following_id) VALUES (?, ?)',
            [$followerId, $followingId]
        );
        User::incr($followingId, 'followers_count', 1);
        User::incr($followerId, 'following_count', 1);
        return true;
    }

    public static function unfollow(int $followerId, int $followingId): void
    {
        if (!self::isFollowing($followerId, $followingId)) {
            return;
        }
        Database::run(
            'DELETE FROM follows WHERE follower_id = ? AND following_id = ?',
            [$followerId, $followingId]
        );
        User::incr($followingId, 'followers_count', -1);
        User::incr($followerId, 'following_count', -1);
    }

    /** idهای کاربرانی که followerId آن‌ها را فالو کرده — برای فید Following */
    public static function followingIds(int $followerId): array
    {
        $rows = Database::fetchAll('SELECT following_id FROM follows WHERE follower_id = ?', [$followerId]);
        return array_map(static fn ($r) => (int) $r['following_id'], $rows);
    }
}
