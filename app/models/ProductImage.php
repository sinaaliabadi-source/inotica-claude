<?php
/**
 * ProductImage — گالری محصول
 */
final class ProductImage extends Model
{
    protected static string $table = 'product_images';

    public static function forProduct(int $productId): array
    {
        return Database::fetchAll(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC',
            [$productId]
        );
    }
}
