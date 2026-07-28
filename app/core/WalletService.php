<?php
/**
 * WalletService — تنها نقطهٔ مجاز تغییر بالانس کیف‌پول فروشنده (پرامپت #۵).
 * هر تغییر بالانس، یک تراکنش در wallet_transactions ثبت می‌کند و balance_after را نگه می‌دارد.
 * تغییر بالانس فقط باید از این‌جا انجام شود تا لجر و بالانس همیشه هماهنگ بمانند.
 *
 * قواعد امنیتی:
 *  - بالانس با UPDATE اتمیک تغییر می‌کند (نه read-then-write) تا مسابقهٔ همزمانی رخ ندهد.
 *  - برداشت/کسر با شرط `balance >= ?` انجام می‌شود؛ اگر کافی نبود استثنا می‌دهد.
 *  - creditOrderSales به‌صورت idempotent است: برای هر order_item فقط یک‌بار sale_credit ثبت می‌شود.
 */
final class WalletService
{
    /** واریز (افزایش بالانس) — id تراکنش را برمی‌گرداند */
    public static function credit(int $sellerId, int $amount, string $type, ?string $refType = null, ?int $refId = null, string $note = ''): int
    {
        return self::apply($sellerId, $amount, 'credit', $type, $refType, $refId, $note);
    }

    /** برداشت/کسر (کاهش بالانس) — اگر بالانس کافی نباشد RuntimeException */
    public static function debit(int $sellerId, int $amount, string $type, ?string $refType = null, ?int $refId = null, string $note = ''): int
    {
        return self::apply($sellerId, $amount, 'debit', $type, $refType, $refId, $note);
    }

    /**
     * واریز درآمد فروشِ یک سفارش paid/delivered به فروشنده‌های اقلام آن.
     * برای هر قلم: خالص = قیمت فروش − کمیسیون پلتفرم (پرامپت #۱۱). idempotent.
     * اگر خارج از تراکنش صدا زده شود، خودش تراکنش می‌سازد؛ اگر داخل تراکنش باشد از همان استفاده می‌کند.
     */
    public static function creditOrderSales(int $orderId): void
    {
        $own = !Database::pdo()->inTransaction();
        if ($own) {
            Database::beginTransaction();
        }
        try {
            foreach (Order::items($orderId) as $item) {
                $sellerId = (int) ($item['seller_id'] ?? 0);
                if ($sellerId <= 0) {
                    continue;   // قلم بدون فروشنده (مثلاً محصول حذف‌شده)
                }
                $itemId = (int) $item['id'];

                // idempotency: اگر برای این قلم قبلاً sale_credit ثبت شده، رد کن
                $already = Database::column(
                    "SELECT id FROM wallet_transactions
                     WHERE type = 'sale_credit' AND ref_type = 'order_item' AND ref_id = ? LIMIT 1",
                    [$itemId]
                );
                if ($already !== null) {
                    continue;
                }

                $gross = (int) $item['unit_price'] * (int) $item['quantity'];
                $net   = Commission::sellerNet($gross);   // ۹۰٪ (یا بر اساس تنظیم کمیسیون)
                if ($net <= 0) {
                    continue;
                }
                self::credit($sellerId, $net, 'sale_credit', 'order_item', $itemId,
                    'واریز فروش سفارش #' . $orderId);
            }
            if ($own) {
                Database::commit();
            }
        } catch (\Throwable $e) {
            if ($own) {
                Database::rollBack();
            }
            throw $e;
        }
    }

    /**
     * هستهٔ تغییر بالانس + ثبت لجر. باید داخل یک تراکنش اجرا شود (خودش شروع/پایان نمی‌کند).
     * @throws RuntimeException در برداشتِ بیش از بالانس
     */
    private static function apply(int $sellerId, int $amount, string $direction, string $type, ?string $refType, ?int $refId, string $note): int
    {
        $amount = abs($amount);
        if ($amount === 0) {
            throw new RuntimeException('مبلغ تراکنش باید بزرگ‌تر از صفر باشد.');
        }

        if ($direction === 'credit') {
            Database::run('UPDATE sellers SET balance = balance + ? WHERE id = ?', [$amount, $sellerId]);
        } else {
            // کسر اتمیک با شرط کفایت بالانس
            $stmt = Database::run('UPDATE sellers SET balance = balance - ? WHERE id = ? AND balance >= ?', [$amount, $sellerId, $amount]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('بالانس کیف‌پول کافی نیست.');
            }
        }

        $balanceAfter = (int) Database::column('SELECT balance FROM sellers WHERE id = ?', [$sellerId]);

        return Database::insert(
            'INSERT INTO wallet_transactions (seller_id, type, amount, direction, balance_after, ref_type, ref_id, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$sellerId, $type, $amount, $direction, $balanceAfter, $refType, $refId, $note !== '' ? $note : null]
        );
    }
}
