<?php
/**
 * Payment — تراکنش‌های پرداخت (نمای ادمین + فاز ۴)
 */
final class Payment extends Model
{
    protected static string $table = 'payments';

    public const STATUS_LABELS = [
        'pending'  => 'در انتظار',
        'paid'     => 'موفق',
        'failed'   => 'ناموفق',
        'canceled' => 'لغوشده',
    ];

    public static function forOrder(int $orderId): array
    {
        return Database::fetchAll('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC', [$orderId]);
    }

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO payments (order_id, gateway, amount, authority, status, is_sandbox)
             VALUES (?, "zarinpal", ?, ?, "pending", ?)',
            [$d['order_id'], $d['amount'], $d['authority'], $d['is_sandbox'] ? 1 : 0]
        );
    }

    /** یافتن پرداخت بر اساس authority به‌همراه اطلاعات سفارش */
    public static function findByAuthority(string $authority): ?array
    {
        return Database::fetch(
            'SELECT p.*, o.order_code, o.status AS order_status, o.id AS order_id
             FROM payments p JOIN orders o ON o.id = p.order_id
             WHERE p.authority = ? LIMIT 1',
            [$authority]
        );
    }

    public static function markPaid(int $id, string $refId, ?string $raw = null): void
    {
        Database::run(
            'UPDATE payments SET status = "paid", ref_id = ?, raw_response = ?, paid_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$refId, $raw, $id]
        );
    }

    public static function markFailed(int $id, string $status = 'failed', ?string $raw = null): void
    {
        $status = in_array($status, ['failed', 'canceled'], true) ? $status : 'failed';
        Database::run('UPDATE payments SET status = ?, raw_response = ? WHERE id = ?', [$status, $raw, $id]);
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }
}
