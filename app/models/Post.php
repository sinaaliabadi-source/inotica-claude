<?php
/**
 * Post — تازه‌ها/اخبار (پرامپت #۱۲). body با Html::clean پاک شده است.
 */
final class Post extends Model
{
    protected static string $table = 'posts';

    public const STATUS_LABELS = ['published' => 'منتشرشده', 'draft' => 'پیش‌نویس'];

    /** لیست منتشرشده با صفحه‌بندی (مرتب بر اساس published_at نزولی) */
    public static function publishedPaginated(int $page = 1, int $perPage = 9): array
    {
        $total   = (int) Database::column("SELECT COUNT(*) FROM posts WHERE type = 'news' AND status = 'published'");
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = max(1, min($pages, $page));
        $offset  = ($page - 1) * $perPage;

        $items = Database::fetchAll(
            "SELECT * FROM posts WHERE type = 'news' AND status = 'published'
             ORDER BY COALESCE(published_at, created_at) DESC, id DESC
             LIMIT $perPage OFFSET $offset",
            []
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::fetch("SELECT * FROM posts WHERE type = 'news' AND slug = ? AND status = 'published' LIMIT 1", [$slug]);
    }

    /** آخرین مطالب منتشرشده (فوتر/هدر) */
    public static function latest(int $n = 3): array
    {
        $n = max(1, min(10, $n));
        return Database::fetchAll(
            "SELECT title, slug, published_at, created_at FROM posts WHERE type = 'news' AND status = 'published'
             ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT $n"
        );
    }

    /* ---------------- ادمین ---------------- */

    public static function adminListing(): array
    {
        return Database::fetchAll("SELECT * FROM posts WHERE type = 'news' ORDER BY id DESC LIMIT 300");
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM posts WHERE id = ? LIMIT 1', [$id]);
    }

    public static function slugExists(string $slug, int $exceptId = 0): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM posts WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    public static function insertPost(array $d): int
    {
        return Database::insert(
            'INSERT INTO posts (title, slug, excerpt, body, cover_image, status, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$d['title'], $d['slug'], $d['excerpt'], $d['body'], $d['cover_image'], $d['status'], $d['published_at']]
        );
    }

    public static function updatePost(int $id, array $d): void
    {
        Database::run(
            'UPDATE posts SET title=?, slug=?, excerpt=?, body=?, cover_image=?, status=?, published_at=? WHERE id=?',
            [$d['title'], $d['slug'], $d['excerpt'], $d['body'], $d['cover_image'], $d['status'], $d['published_at'], $id]
        );
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }
}
