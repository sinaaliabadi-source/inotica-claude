<?php
/**
 * ProductFile — فایل قابل دانلود محصول (ذخیره خارج از webroot).
 */
final class ProductFile extends Model
{
    protected static string $table = 'product_files';

    public static function forProduct(int $productId): array
    {
        return Database::fetchAll(
            'SELECT * FROM product_files WHERE product_id = ? ORDER BY id DESC',
            [$productId]
        );
    }

    public static function activeForProduct(int $productId): ?array
    {
        return Database::fetch(
            'SELECT * FROM product_files WHERE product_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1',
            [$productId]
        );
    }

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO product_files (product_id, original_name, stored_name, storage_path, ext, mime, size_bytes, checksum, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [
                $d['product_id'], $d['original_name'], $d['stored_name'], $d['storage_path'],
                $d['ext'], $d['mime'] ?? null, $d['size_bytes'] ?? 0, $d['checksum'] ?? null,
            ]
        );
    }

    public static function deactivateOthers(int $productId, int $keepId): void
    {
        Database::run('UPDATE product_files SET is_active = 0 WHERE product_id = ? AND id <> ?', [$productId, $keepId]);
    }
}
