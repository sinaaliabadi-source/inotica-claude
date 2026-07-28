<?php
/**
 * Order — سفارش‌ها (نمای ادمین + پایهٔ چرخهٔ فروش فاز ۴)
 */
final class Order extends Model
{
    protected static string $table = 'orders';

    public const STATUS_LABELS = [
        'pending'   => 'در انتظار پرداخت',
        'paid'      => 'پرداخت‌شده',
        'delivered' => 'تحویل‌شده',
        'canceled'  => 'لغوشده',
        'refunded'  => 'بازگشت‌وجه',
    ];

    /**
     * ثبت سفارش تک‌محصولی + قلم آن در یک تراکنش.
     * @return array{id:int,item_id:int,code:string}
     */
    public static function createSingle(array $o, array $item): array
    {
        $code = self::uniqueCode();
        Database::beginTransaction();
        try {
            $orderId = Database::insert(
                'INSERT INTO orders (order_code, buyer_name, buyer_mobile, buyer_email, status, total_amount, ip_address)
                 VALUES (?, ?, ?, ?, "pending", ?, ?)',
                [$code, $o['buyer_name'], $o['buyer_mobile'], $o['buyer_email'], $item['unit_price'], ip_bin()]
            );
            $itemId = Database::insert(
                'INSERT INTO order_items (order_id, product_id, seller_id, license_id, product_title, license_code, package_type, unit_price, quantity)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [
                    $orderId, $item['product_id'], $item['seller_id'], $item['license_id'],
                    $item['product_title'], $item['license_code'], $item['package_type'], $item['unit_price'],
                ]
            );
            Database::commit();
            return ['id' => $orderId, 'item_id' => $itemId, 'code' => $code];
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    private static function uniqueCode(): string
    {
        do {
            $code = 'INO-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        } while ((int) Database::column('SELECT COUNT(*) FROM orders WHERE order_code = ?', [$code]) > 0);
        return $code;
    }

    public static function findByCode(string $code): ?array
    {
        return Database::fetch('SELECT * FROM orders WHERE order_code = ? LIMIT 1', [$code]);
    }

    public static function findByCodeAndMobile(string $code, string $mobile): ?array
    {
        return Database::fetch(
            'SELECT * FROM orders WHERE order_code = ? AND buyer_mobile = ? LIMIT 1',
            [$code, $mobile]
        );
    }

    public static function markPaid(int $id): void
    {
        Database::run('UPDATE orders SET status = "paid" WHERE id = ? AND status = "pending"', [$id]);
    }

    /** لیست با فیلتر وضعیت و جست‌وجوی کد/موبایل */
    public static function listing(array $f = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[] = 'status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['q'])) {
            $where[] = '(order_code LIKE ? OR buyer_mobile LIKE ? OR buyer_name LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $f['q']) . '%';
            array_push($params, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT * FROM orders WHERE $whereSql ORDER BY id DESC LIMIT 200",
            $params
        );
    }

    public static function items(int $orderId): array
    {
        return Database::fetchAll('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
    }

    /* ---------------- پنل خریدار: فقط سفارش‌های متصل به حساب کاربر ---------------- */

    /** سفارش‌های یک کاربر؛ $limit=0 یعنی بدون محدودیت */
    public static function forUser(int $userId, int $limit = 0): array
    {
        $sql = 'SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;   // $limit داخلی و عددی — امن
        }
        return Database::fetchAll($sql, [$userId]);
    }

    /** یک سفارش فقط اگر متعلق به همین کاربر باشد (وگرنه null) */
    public static function findForUser(int $id, int $userId): ?array
    {
        return Database::fetch('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1', [$id, $userId]);
    }

    public static function countForUser(int $userId): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId]);
    }

    /* ---------------- پنل فروشنده: سفارش‌هایی که قلمی از این فروشنده دارند ---------------- */

    /** سفارش‌هایی که شامل حداقل یک قلم از این فروشنده‌اند */
    public static function forSeller(int $sellerId, int $limit = 0): array
    {
        $sql = 'SELECT DISTINCT o.* FROM orders o
                JOIN order_items oi ON oi.order_id = o.id
                WHERE oi.seller_id = ?
                ORDER BY o.id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return Database::fetchAll($sql, [$sellerId]);
    }

    /** یک سفارش فقط اگر قلمی از این فروشنده داشته باشد (وگرنه null) */
    public static function findForSeller(int $id, int $sellerId): ?array
    {
        return Database::fetch(
            'SELECT o.* FROM orders o
             WHERE o.id = ? AND EXISTS (
                SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.seller_id = ?
             ) LIMIT 1',
            [$id, $sellerId]
        );
    }

    /** فقط اقلام متعلق به این فروشنده در یک سفارش */
    public static function itemsForSeller(int $orderId, int $sellerId): array
    {
        return Database::fetchAll(
            'SELECT * FROM order_items WHERE order_id = ? AND seller_id = ? ORDER BY id',
            [$orderId, $sellerId]
        );
    }

    public static function countForSeller(int $sellerId): int
    {
        return (int) Database::column(
            'SELECT COUNT(DISTINCT o.id) FROM orders o
             JOIN order_items oi ON oi.order_id = o.id WHERE oi.seller_id = ?',
            [$sellerId]
        );
    }

    /** مجموع فروشِ محقق‌شدهٔ فروشنده (سفارش‌های paid/delivered) — بر مبنای قیمت فروش، قبل از کسر کمیسیون */
    public static function salesTotalForSeller(int $sellerId): int
    {
        return (int) Database::column(
            "SELECT COALESCE(SUM(oi.unit_price * oi.quantity), 0)
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE oi.seller_id = ? AND o.status IN ('paid','delivered')",
            [$sellerId]
        );
    }

    public static function updateStatus(int $id, string $status): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        Database::run('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    public static function countByStatus(string $status): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM orders WHERE status = ?', [$status]);
    }
}
