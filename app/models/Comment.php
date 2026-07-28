<?php
/**
 * Comment — کامنت polymorphic با یک سطح ترد (parent_id).
 * body با e() در ویو چاپ می‌شود؛ اینجا خام نگه‌داری می‌شود.
 */
final class Comment extends Model
{
    protected static string $table = 'comments';

    /** درج کامنت؛ id جدید را برمی‌گرداند و شمارندهٔ post را افزایش می‌دهد */
    public static function add(int $userId, string $targetType, int $targetId, ?int $parentId, string $body): int
    {
        $id = Database::insert(
            'INSERT INTO comments (user_id, target_type, target_id, parent_id, body) VALUES (?, ?, ?, ?, ?)',
            [$userId, $targetType, $targetId, $parentId, $body]
        );
        if ($targetType === Showcase::TARGET) {
            Database::run('UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?', [$targetId]);
        }
        return $id;
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM comments WHERE id = ? AND deleted_at IS NULL LIMIT 1', [$id]);
    }

    /**
     * درخت کامنت‌های یک هدف با یک سطح ترد.
     * خروجی: آرایه‌ای از ریشه‌ها که هرکدام کلید 'replies' دارند.
     */
    public static function threadFor(string $targetType, int $targetId): array
    {
        $rows = Database::fetchAll(
            "SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.target_type = ? AND c.target_id = ? AND c.deleted_at IS NULL
             ORDER BY c.id ASC",
            [$targetType, $targetId]
        );

        $roots = [];
        $byId  = [];
        foreach ($rows as $r) {
            $r['replies'] = [];
            $byId[(int) $r['id']] = $r;
        }
        foreach ($byId as $id => $r) {
            $pid = $r['parent_id'] !== null ? (int) $r['parent_id'] : 0;
            if ($pid > 0 && isset($byId[$pid])) {
                $byId[$pid]['replies'][] = &$byId[$id];
            } else {
                $roots[] = &$byId[$id];
            }
        }
        // آزادسازی رفرنس‌ها
        unset($r);
        return $roots;
    }

    public static function countLiveFor(int $userId, string $sinceUtc): int
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM comments WHERE user_id = ? AND created_at >= ?',
            [$userId, $sinceUtc]
        );
    }

    /** حذف نرم توسط ادمین (بدون بررسی مالکیت) — برای مدراسیون */
    public static function adminDelete(int $id): void
    {
        $row = self::findById($id);
        if (!$row) {
            return;
        }
        Database::run('UPDATE comments SET deleted_at = UTC_TIMESTAMP() WHERE id = ?', [$id]);
        if ($row['target_type'] === Showcase::TARGET) {
            Database::run('UPDATE posts SET comments_count = GREATEST(0, comments_count - 1) WHERE id = ?', [(int) $row['target_id']]);
        }
    }

    /** حذف نرم توسط صاحب کامنت */
    public static function softDelete(int $id, int $userId): bool
    {
        $row = self::findById($id);
        if (!$row || (int) $row['user_id'] !== $userId) {
            return false;
        }
        Database::run('UPDATE comments SET deleted_at = UTC_TIMESTAMP() WHERE id = ?', [$id]);
        if ($row['target_type'] === Showcase::TARGET) {
            Database::run('UPDATE posts SET comments_count = GREATEST(0, comments_count - 1) WHERE id = ?', [(int) $row['target_id']]);
        }
        return true;
    }
}
