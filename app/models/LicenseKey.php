<?php
/**
 * LicenseKey — کلید لایسنس یکتا و توکن دانلود امن per قلم سفارش.
 */
final class LicenseKey extends Model
{
    protected static string $table = 'license_keys';

    /** تولید کلید و توکن دانلود برای یک قلم سفارش */
    public static function generate(array $d): array
    {
        $key   = self::uniqueKey();
        $token = self::uniqueToken();
        $max   = (int) ($d['max_downloads'] ?? config('download_default_max', 5));

        $id = Database::insert(
            'INSERT INTO license_keys (order_id, order_item_id, product_id, license_id, key_code, download_token, max_downloads, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, "active")',
            [$d['order_id'], $d['order_item_id'], $d['product_id'] ?? null, $d['license_id'] ?? null, $key, $token, $max]
        );
        return ['id' => $id, 'key_code' => $key, 'download_token' => $token];
    }

    /** کلیدهای یک سفارش به‌همراه عنوان محصول */
    public static function forOrder(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT lk.*, oi.product_title, oi.package_type
             FROM license_keys lk JOIN order_items oi ON oi.id = lk.order_item_id
             WHERE lk.order_id = ? ORDER BY lk.id',
            [$orderId]
        );
    }

    /** همهٔ کلیدها/دانلودهای یک کاربر (از راه سفارش‌های متصل به حسابش) */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT lk.*, oi.product_title, oi.package_type, o.order_code
             FROM license_keys lk
             JOIN orders o       ON o.id = lk.order_id
             JOIN order_items oi ON oi.id = lk.order_item_id
             WHERE o.user_id = ?
             ORDER BY lk.id DESC',
            [$userId]
        );
    }

    public static function countForUser(int $userId): int
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM license_keys lk JOIN orders o ON o.id = lk.order_id WHERE o.user_id = ?',
            [$userId]
        );
    }

    public static function existsForOrder(int $orderId): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM license_keys WHERE order_id = ?', [$orderId]) > 0;
    }

    /** یافتن با توکن دانلود + وضعیت سفارش (برای چک مالکیت/پرداخت) */
    public static function findByToken(string $token): ?array
    {
        return Database::fetch(
            'SELECT lk.*, o.status AS order_status, o.order_code
             FROM license_keys lk JOIN orders o ON o.id = lk.order_id
             WHERE lk.download_token = ? LIMIT 1',
            [$token]
        );
    }

    public static function registerDownload(int $id): void
    {
        Database::run(
            'UPDATE license_keys SET download_count = download_count + 1, last_download_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$id]
        );
    }

    private static function uniqueKey(): string
    {
        do {
            $raw = strtoupper(bin2hex(random_bytes(6)));           // 12 hex
            $key = 'INO-' . substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 4);
        } while ((int) Database::column('SELECT COUNT(*) FROM license_keys WHERE key_code = ?', [$key]) > 0);
        return $key;
    }

    private static function uniqueToken(): string
    {
        do {
            $token = random_token(24);
        } while ((int) Database::column('SELECT COUNT(*) FROM license_keys WHERE download_token = ?', [$token]) > 0);
        return $token;
    }
}
