<?php
/**
 * WalletTransaction — لجر تراکنش‌های کیف‌پول فروشنده (فقط خواندن؛ نوشتن از WalletService).
 */
final class WalletTransaction extends Model
{
    protected static string $table = 'wallet_transactions';

    public const TYPE_LABELS = [
        'sale_credit'      => 'واریز فروش',
        'purchase_debit'   => 'خرید از فروشگاه',
        'withdrawal_debit' => 'برداشت',
        'adjustment'       => 'تعدیل',
    ];

    /** تراکنش‌های یک فروشنده با فیلتر اختیاری نوع */
    public static function forSeller(int $sellerId, string $type = ''): array
    {
        $where  = ['seller_id = ?'];
        $params = [$sellerId];
        if ($type !== '' && isset(self::TYPE_LABELS[$type])) {
            $where[]  = 'type = ?';
            $params[] = $type;
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT * FROM wallet_transactions WHERE $whereSql ORDER BY id DESC LIMIT 300",
            $params
        );
    }

    public static function typeLabel(string $t): string
    {
        return self::TYPE_LABELS[$t] ?? $t;
    }
}
