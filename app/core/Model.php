<?php
/**
 * Model — پایهٔ مدل‌ها روی Database (فقط Prepared Statement).
 * مدل‌های مشخص در فازهای بعد جدول ($table) را تعیین می‌کنند.
 */
abstract class Model
{
    protected static string $table = '';

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM ' . static::$table . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public static function all(string $orderBy = 'id DESC'): array
    {
        // orderBy از ورودی کاربر نمی‌آید؛ فقط ثابت‌های داخلی — امن.
        return Database::fetchAll('SELECT * FROM ' . static::$table . ' ORDER BY ' . $orderBy);
    }

    public static function count(string $where = '1', array $params = []): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM ' . static::$table . ' WHERE ' . $where, $params);
    }

    public static function deleteById(int $id): void
    {
        Database::run('DELETE FROM ' . static::$table . ' WHERE id = ?', [$id]);
    }
}
