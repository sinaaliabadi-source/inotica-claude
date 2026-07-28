<?php
/**
 * Showcase — شوکیس‌های کامیونیتی. روی همان جدول posts با type='showcase'.
 * تعاملات (upvote/comment/bookmark) polymorphic با target_type='post' هستند.
 */
final class Showcase extends Model
{
    protected static string $table = 'posts';

    public const TYPE = 'showcase';
    public const TARGET = 'post';   // برای تعاملات polymorphic

    /* ---------------- خواندن ---------------- */

    /** شوکیس منتشرشدهٔ زنده بر اساس slug (به‌همراه اطلاعات نویسنده) */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::fetch(
            "SELECT p.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar, u.bio AS author_bio
             FROM posts p JOIN users u ON u.id = p.user_id
             WHERE p.type = 'showcase' AND p.slug = ? AND p.deleted_at IS NULL
             LIMIT 1",
            [$slug]
        );
    }

    /** شوکیس متعلق به یک کاربر (برای ویرایش) — شامل پیش‌نویس */
    public static function findOwned(int $id, int $userId): ?array
    {
        return Database::fetch(
            "SELECT * FROM posts WHERE id = ? AND user_id = ? AND type = 'showcase' AND deleted_at IS NULL LIMIT 1",
            [$id, $userId]
        );
    }

    /** شوکیس‌های یک کاربر برای گالری پروفایل (فقط منتشرشده مگر خود کاربر) */
    public static function byUser(int $userId, bool $includeDrafts = false): array
    {
        $sql = "SELECT * FROM posts WHERE type = 'showcase' AND user_id = ? AND deleted_at IS NULL";
        if (!$includeDrafts) {
            $sql .= " AND status = 'published'";
        }
        $sql .= ' ORDER BY COALESCE(published_at, created_at) DESC, id DESC';
        return Database::fetchAll($sql, [$userId]);
    }

    /* ---------------- فید و کشف ---------------- */

    /**
     * فید با تب‌ها: trending | latest | following.
     * الگوریتم trending: upvotes / POW(hours_since_post + 2, 1.8)
     * @param int[] $followingIds فقط برای تب following
     */
    public static function feed(string $tab, int $page = 1, int $perPage = 12, ?int $toolId = null, array $followingIds = []): array
    {
        $where  = ["p.type = 'showcase'", "p.status = 'published'", 'p.deleted_at IS NULL'];
        $params = [];

        if ($toolId !== null) {
            $where[] = 'EXISTS (SELECT 1 FROM post_tools pt WHERE pt.post_id = p.id AND pt.tool_id = ?)';
            $params[] = $toolId;
        }

        if ($tab === 'following') {
            if ($followingIds === []) {
                return ['items' => [], 'pages' => 1, 'page' => 1, 'total' => 0];
            }
            $ph = implode(',', array_fill(0, count($followingIds), '?'));
            $where[] = "p.user_id IN ($ph)";
            $params  = array_merge($params, $followingIds);
        }

        $whereSql = implode(' AND ', $where);

        $total  = (int) Database::column("SELECT COUNT(*) FROM posts p WHERE $whereSql", $params);
        $pages  = max(1, (int) ceil($total / $perPage));
        $page   = max(1, min($pages, $page));
        $offset = ($page - 1) * $perPage;

        // ترتیب امن (از ورودی کاربر مستقیم ساخته نمی‌شود)
        $order = match ($tab) {
            'trending' => 'p.upvotes_count / POW(TIMESTAMPDIFF(HOUR, COALESCE(p.published_at, p.created_at), UTC_TIMESTAMP()) + 2, 1.8) DESC, p.id DESC',
            default    => 'COALESCE(p.published_at, p.created_at) DESC, p.id DESC',
        };

        $items = Database::fetchAll(
            "SELECT p.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM posts p JOIN users u ON u.id = p.user_id
             WHERE $whereSql
             ORDER BY $order
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return ['items' => $items, 'pages' => $pages, 'page' => $page, 'total' => $total];
    }

    /* ---------------- نوشتن ---------------- */

    public static function slugExists(string $slug, int $exceptId = 0): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM posts WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    /** تولید slug یکتا از عنوان */
    public static function uniqueSlug(string $title, int $exceptId = 0): string
    {
        $base = slugify($title);
        if ($base === '') {
            $base = 'showcase-' . substr(bin2hex(random_bytes(3)), 0, 6);
        }
        $slug = $base;
        $i = 2;
        while (self::slugExists($slug, $exceptId)) {
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }

    public static function create(int $userId, array $d): int
    {
        // excerpt نیز پر می‌شود تا با ستون احتمالی NOT NULL جدول posts سازگار بماند
        $excerpt = $d['tagline'] !== null ? $d['tagline'] : mb_substr(strip_tags((string) $d['body']), 0, 160);
        return Database::insert(
            "INSERT INTO posts (type, user_id, title, slug, tagline, excerpt, body, cover_image, live_demo_url, tech_stack, status, published_at)
             VALUES ('showcase', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $userId, $d['title'], $d['slug'], $d['tagline'], $excerpt, $d['body'], $d['cover_image'],
                $d['live_demo_url'], $d['tech_stack'], $d['status'],
                $d['status'] === 'published' ? gmdate('Y-m-d H:i:s') : null,
            ]
        );
    }

    public static function update(int $id, array $d): void
    {
        // published_at فقط بار اول انتشار ست می‌شود
        Database::run(
            "UPDATE posts SET title = ?, slug = ?, tagline = ?, body = ?, cover_image = ?,
                    live_demo_url = ?, tech_stack = ?, status = ?,
                    published_at = CASE WHEN ? = 'published' AND published_at IS NULL THEN UTC_TIMESTAMP() ELSE published_at END
             WHERE id = ? AND type = 'showcase'",
            [
                $d['title'], $d['slug'], $d['tagline'], $d['body'], $d['cover_image'],
                $d['live_demo_url'], $d['tech_stack'], $d['status'], $d['status'], $id,
            ]
        );
    }

    public static function softDelete(int $id, int $userId): bool
    {
        $stmt = Database::run(
            "UPDATE posts SET deleted_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND type = 'showcase' AND deleted_at IS NULL",
            [$id, $userId]
        );
        return $stmt->rowCount() > 0;
    }

    /** حذف نرم توسط ادمین (بدون بررسی مالکیت) — برای مدراسیون گزارش‌ها */
    public static function adminDelete(int $id): void
    {
        $row = Database::fetch("SELECT user_id, status FROM posts WHERE id = ? AND type = 'showcase' AND deleted_at IS NULL LIMIT 1", [$id]);
        if (!$row) {
            return;
        }
        Database::run('UPDATE posts SET deleted_at = UTC_TIMESTAMP() WHERE id = ?', [$id]);
        if ($row['status'] === 'published') {
            User::incr((int) $row['user_id'], 'showcases_count', -1);
        }
    }

    public static function incrementViews(int $id): void
    {
        Database::run("UPDATE posts SET views_count = views_count + 1 WHERE id = ? AND type = 'showcase'", [$id]);
    }

    /** تعداد شوکیس‌های منتشرشدهٔ کاربر در ۲۴ ساعت اخیر (برای rate-limit روزانه) */
    public static function countByUserSince(int $userId, string $sinceUtc): int
    {
        return (int) Database::column(
            "SELECT COUNT(*) FROM posts WHERE type = 'showcase' AND user_id = ? AND created_at >= ?",
            [$userId, $sinceUtc]
        );
    }

    /* ---------------- مدیا (گالری) ---------------- */

    public static function media(int $postId): array
    {
        return Database::fetchAll('SELECT * FROM post_media WHERE post_id = ? ORDER BY sort_order ASC, id ASC', [$postId]);
    }

    public static function addMedia(int $postId, string $path, ?string $thumb, int $sort = 0): void
    {
        Database::run(
            'INSERT INTO post_media (post_id, path, thumb_path, sort_order) VALUES (?, ?, ?, ?)',
            [$postId, $path, $thumb, $sort]
        );
    }

    public static function mediaCount(int $postId): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM post_media WHERE post_id = ?', [$postId]);
    }

    public static function deleteMedia(int $mediaId, int $postId): ?array
    {
        $row = Database::fetch('SELECT * FROM post_media WHERE id = ? AND post_id = ? LIMIT 1', [$mediaId, $postId]);
        if ($row) {
            Database::run('DELETE FROM post_media WHERE id = ?', [$mediaId]);
        }
        return $row;
    }
}
