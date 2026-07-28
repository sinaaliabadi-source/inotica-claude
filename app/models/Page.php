<?php
/**
 * Page — صفحات محتوایی CMS (پرامپت #۴). خروجی body قبلاً با Html::clean پاک شده است.
 */
final class Page extends Model
{
    protected static string $table = 'pages';

    public const STATUS_LABELS = ['published' => 'منتشرشده', 'draft' => 'پیش‌نویس'];

    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::fetch("SELECT * FROM pages WHERE slug = ? AND status = 'published' LIMIT 1", [$slug]);
    }

    /** صفحات منتشرشده برای نمایش خودکار در فوتر */
    public static function publishedForFooter(): array
    {
        return Database::fetchAll("SELECT title, slug FROM pages WHERE status = 'published' ORDER BY title LIMIT 12");
    }

    /* ---------------- ادمین ---------------- */

    public static function adminListing(): array
    {
        return Database::fetchAll('SELECT * FROM pages ORDER BY id DESC LIMIT 300');
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM pages WHERE id = ? LIMIT 1', [$id]);
    }

    public static function slugExists(string $slug, int $exceptId = 0): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM pages WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    public static function insertPage(array $d): int
    {
        return Database::insert(
            'INSERT INTO pages (title, slug, body, meta_description, status) VALUES (?, ?, ?, ?, ?)',
            [$d['title'], $d['slug'], $d['body'], $d['meta_description'], $d['status']]
        );
    }

    public static function updatePage(int $id, array $d): void
    {
        Database::run(
            'UPDATE pages SET title=?, slug=?, body=?, meta_description=?, status=? WHERE id=?',
            [$d['title'], $d['slug'], $d['body'], $d['meta_description'], $d['status'], $id]
        );
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }
}
