<?php
/**
 * StoreOrder — خرید فروشنده از فروشگاه اکانت (پرامپت #۷).
 * اطلاعات تحویل (delivered_payload) فقط برای خریدارِ همان آیتم قابل مشاهده است.
 */
final class StoreOrder extends Model
{
    protected static string $table = 'store_orders';

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO store_orders (seller_id, store_item_id, store_item_code_id, price_paid, status, delivered_payload)
             VALUES (?, ?, ?, ?, "completed", ?)',
            [$d['seller_id'], $d['store_item_id'], $d['store_item_code_id'] ?? null, $d['price_paid'], $d['delivered_payload'] ?? null]
        );
    }

    public static function setCode(int $orderId, int $codeId): void
    {
        Database::run('UPDATE store_orders SET store_item_code_id = ? WHERE id = ?', [$codeId, $orderId]);
    }

    /** خریدهای یک فروشنده به‌همراه عنوان آیتم */
    public static function forSeller(int $sellerId): array
    {
        return Database::fetchAll(
            "SELECT so.*, si.title, si.provider
             FROM store_orders so JOIN store_items si ON si.id = so.store_item_id
             WHERE so.seller_id = ? ORDER BY so.id DESC LIMIT 300",
            [$sellerId]
        );
    }

    public static function countForSeller(int $sellerId): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM store_orders WHERE seller_id = ?', [$sellerId]);
    }
}
