<?php
/**
 * Tool — ابزارهای وایب‌کدینگ (Claude, Cursor, ...) و رابطه‌های many-to-many.
 */
final class Tool extends Model
{
    protected static string $table = 'tools';

    /** همهٔ ابزارها به ترتیب نمایش */
    public static function allSorted(): array
    {
        return Database::fetchAll('SELECT * FROM tools ORDER BY sort_order ASC, name ASC');
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM tools WHERE slug = ? LIMIT 1', [$slug]);
    }

    /** ابزارهای یک شوکیس (post) */
    public static function forPost(int $postId): array
    {
        return Database::fetchAll(
            'SELECT t.* FROM tools t
             JOIN post_tools pt ON pt.tool_id = t.id
             WHERE pt.post_id = ? ORDER BY t.sort_order ASC',
            [$postId]
        );
    }

    /** ابزارهای یک کاربر */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT t.* FROM tools t
             JOIN user_tools ut ON ut.tool_id = t.id
             WHERE ut.user_id = ? ORDER BY t.sort_order ASC',
            [$userId]
        );
    }

    /** فقط idهای معتبر از فهرست ورودی (فیلتر امن) */
    public static function validIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll("SELECT id FROM tools WHERE id IN ($ph)", $ids);
        return array_map(static fn ($r) => (int) $r['id'], $rows);
    }

    /** جایگزینی ابزارهای یک شوکیس */
    public static function syncForPost(int $postId, array $toolIds): void
    {
        Database::run('DELETE FROM post_tools WHERE post_id = ?', [$postId]);
        foreach (self::validIds($toolIds) as $tid) {
            Database::run('INSERT INTO post_tools (post_id, tool_id) VALUES (?, ?)', [$postId, $tid]);
        }
    }

    /** جایگزینی ابزارهای یک کاربر */
    public static function syncForUser(int $userId, array $toolIds): void
    {
        Database::run('DELETE FROM user_tools WHERE user_id = ?', [$userId]);
        foreach (self::validIds($toolIds) as $tid) {
            Database::run('INSERT INTO user_tools (user_id, tool_id) VALUES (?, ?)', [$userId, $tid]);
        }
    }
}
