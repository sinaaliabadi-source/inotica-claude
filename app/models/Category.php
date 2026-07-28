<?php
/**
 * Category — دسته‌بندی محصولات
 */
final class Category extends Model
{
    protected static string $table = 'categories';

    public static function allSorted(): array
    {
        return Database::fetchAll('SELECT * FROM categories ORDER BY sort_order ASC, id ASC');
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE slug = ? LIMIT 1', [$slug]);
    }
}
