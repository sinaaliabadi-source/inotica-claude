<?php
/**
 * Notification — اعلان‌های کامیونیتی (upvote/comment/reply/follow).
 */
final class Notification extends Model
{
    protected static string $table = 'notifications';

    public const TYPE_UPVOTE  = 'upvote';
    public const TYPE_COMMENT = 'comment';
    public const TYPE_REPLY   = 'reply';
    public const TYPE_FOLLOW  = 'follow';

    /**
     * ساخت اعلان. اگر گیرنده و عامل یکی باشند چیزی ثبت نمی‌شود (خوداعلانی بی‌معناست).
     */
    public static function push(int $userId, ?int $actorId, string $type, ?string $targetType = null, ?int $targetId = null, ?string $data = null): void
    {
        if ($actorId !== null && $actorId === $userId) {
            return;
        }
        Database::run(
            'INSERT INTO notifications (user_id, actor_id, type, target_type, target_id, data)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $actorId, $type, $targetType, $targetId, $data]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId]
        );
    }

    /** فهرست اعلان‌ها همراه نام عامل */
    public static function listFor(int $userId, int $limit = 40): array
    {
        $limit = max(1, min(100, $limit));
        return Database::fetchAll(
            "SELECT n.*, a.name AS actor_name, a.username AS actor_username, a.avatar AS actor_avatar
             FROM notifications n
             LEFT JOIN users a ON a.id = n.actor_id
             WHERE n.user_id = ?
             ORDER BY n.id DESC LIMIT $limit",
            [$userId]
        );
    }

    public static function markAllRead(int $userId): void
    {
        Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function typeText(string $type): string
    {
        return match ($type) {
            self::TYPE_UPVOTE  => 'شوکیس شما را آپ‌ووت کرد',
            self::TYPE_COMMENT => 'روی شوکیس شما کامنت گذاشت',
            self::TYPE_REPLY   => 'به کامنت شما پاسخ داد',
            self::TYPE_FOLLOW  => 'شما را دنبال کرد',
            default            => 'رویداد جدید',
        };
    }
}
