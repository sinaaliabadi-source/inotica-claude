<?php
/**
 * License — انواع لایسنس (شخصی/تجاری/آژانسی)
 */
final class License extends Model
{
    protected static string $table = 'licenses';

    public static function allSorted(): array
    {
        return Database::fetchAll('SELECT * FROM licenses ORDER BY sort_order ASC, id ASC');
    }

    public static function forProduct(int $productId): array
    {
        return Database::fetchAll(
            'SELECT l.*, pl.price_override
             FROM product_licenses pl
             JOIN licenses l ON l.id = pl.license_id
             WHERE pl.product_id = ?
             ORDER BY l.sort_order ASC',
            [$productId]
        );
    }
}
