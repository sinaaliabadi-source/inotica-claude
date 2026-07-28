<?php
/**
 * StoreItem — آیتم فروشگاه اکانت هوش مصنوعی (فقط ادمین می‌سازد). موجودی = کدهای available.
 */
final class StoreItem extends Model
{
    protected static string $table = 'store_items';

    public const STATUS_LABELS = ['active' => 'فعال', 'hidden' => 'مخفی'];

    /* ---------------- کاتالوگ فروشنده ---------------- */

    /** آیتم‌های فعال با موجودی و درصد تخفیف */
    public static function catalog(): array
    {
        return Database::fetchAll(
            "SELECT si.*,
                    (SELECT COUNT(*) FROM store_item_codes c WHERE c.store_item_id = si.id AND c.status = 'available') AS stock
             FROM store_items si
             WHERE si.status = 'active'
             ORDER BY si.id DESC"
        );
    }

    public static function findActiveBySlug(string $slug): ?array
    {
        return Database::fetch(
            "SELECT si.*,
                    (SELECT COUNT(*) FROM store_item_codes c WHERE c.store_item_id = si.id AND c.status = 'available') AS stock
             FROM store_items si WHERE si.slug = ? AND si.status = 'active' LIMIT 1",
            [$slug]
        );
    }

    /* ---------------- ادمین ---------------- */

    public static function adminListing(): array
    {
        return Database::fetchAll(
            "SELECT si.*,
                    (SELECT COUNT(*) FROM store_item_codes c WHERE c.store_item_id = si.id AND c.status = 'available') AS stock,
                    (SELECT COUNT(*) FROM store_item_codes c WHERE c.store_item_id = si.id) AS total_codes
             FROM store_items si ORDER BY si.id DESC LIMIT 300"
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM store_items WHERE id = ? LIMIT 1', [$id]);
    }

    public static function slugExists(string $slug, int $exceptId = 0): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM store_items WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    public static function insertItem(array $d): int
    {
        return Database::insert(
            'INSERT INTO store_items (title, slug, provider, description, original_price, seller_price, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$d['title'], $d['slug'], $d['provider'], $d['description'], $d['original_price'], $d['seller_price'], $d['status']]
        );
    }

    public static function updateItem(int $id, array $d): void
    {
        Database::run(
            'UPDATE store_items SET title=?, slug=?, provider=?, description=?, original_price=?, seller_price=?, status=? WHERE id=?',
            [$d['title'], $d['slug'], $d['provider'], $d['description'], $d['original_price'], $d['seller_price'], $d['status'], $id]
        );
    }

    /* ---------------- موجودی / کدهای تحویل ---------------- */

    public static function availableCount(int $itemId): int
    {
        return (int) Database::column(
            "SELECT COUNT(*) FROM store_item_codes WHERE store_item_id = ? AND status = 'available'",
            [$itemId]
        );
    }

    public static function codes(int $itemId): array
    {
        return Database::fetchAll('SELECT * FROM store_item_codes WHERE store_item_id = ? ORDER BY id DESC LIMIT 500', [$itemId]);
    }

    /** افزودن چند کد تحویل (هر خط یک payload) — تعداد افزوده‌شده را برمی‌گرداند */
    public static function addCodes(int $itemId, array $payloads): int
    {
        $n = 0;
        foreach ($payloads as $p) {
            $p = trim((string) $p);
            if ($p === '') {
                continue;
            }
            Database::run('INSERT INTO store_item_codes (store_item_id, payload, status) VALUES (?, ?, "available")', [$itemId, $p]);
            $n++;
        }
        return $n;
    }

    /** یک کد available (برای خرید) — باید داخل تراکنش و پیش از claim استفاده شود */
    public static function firstAvailableCode(int $itemId): ?array
    {
        return Database::fetch(
            "SELECT * FROM store_item_codes WHERE store_item_id = ? AND status = 'available' ORDER BY id LIMIT 1",
            [$itemId]
        );
    }

    /** ادعای اتمیک یک کد: فقط اگر هنوز available باشد → sold. true اگر موفق شد (ضد فروش همزمان) */
    public static function claimCode(int $codeId, int $storeOrderId): bool
    {
        return Database::run(
            "UPDATE store_item_codes SET status = 'sold', store_order_id = ? WHERE id = ? AND status = 'available'",
            [$storeOrderId, $codeId]
        )->rowCount() > 0;
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    /** درصد تخفیف نسبت به قیمت مرجع */
    public static function discountPercent(array $item): int
    {
        $orig = (int) $item['original_price'];
        $sell = (int) $item['seller_price'];
        if ($orig <= 0 || $sell >= $orig) {
            return 0;
        }
        return (int) round(($orig - $sell) / $orig * 100);
    }
}
