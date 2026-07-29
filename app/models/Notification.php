<?php
/**
 * Notification — اعلان رویدادهای مربوط به خود کاربر (مثل تأیید/رد چیزی که ثبت کرده).
 */
final class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function create(int $userId, string $message, ?string $link = null): void
    {
        Database::run(
            'INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)',
            [$userId, $message, $link]
        );
    }

    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100',
            [$userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId]
        );
    }

    public static function markAllRead(int $userId): void
    {
        Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }
}
