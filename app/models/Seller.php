<?php
/**
 * Seller — پروفایل و آمار فروشنده
 */
final class Seller extends Model
{
    protected static string $table = 'sellers';

    public static function findActiveBySlug(string $slug): ?array
    {
        return Database::fetch(
            "SELECT s.*, u.name AS user_name
             FROM sellers s
             JOIN users u ON u.id = s.user_id
             WHERE s.slug = ? AND s.status = 'active'
             LIMIT 1",
            [$slug]
        );
    }

    /** تعداد محصولات منتشرشدهٔ فروشنده */
    public static function productCount(int $sellerId): int
    {
        return (int) Database::column(
            "SELECT COUNT(*) FROM products WHERE seller_id = ? AND status = 'published'",
            [$sellerId]
        );
    }

    public const STATUS_LABELS = [
        'pending'   => 'در انتظار',
        'active'    => 'فعال',
        'suspended' => 'معلق',
    ];

    public static function adminListing(): array
    {
        return Database::fetchAll(
            "SELECT s.*, u.email AS user_email,
                    (SELECT COUNT(*) FROM products p WHERE p.seller_id = s.id) AS product_count
             FROM sellers s JOIN users u ON u.id = s.user_id
             ORDER BY s.id DESC LIMIT 300"
        );
    }

    /** شناسهٔ کاربر صاحب این فروشنده (برای اعلان‌ها) */
    public static function userIdFor(int $sellerId): ?int
    {
        $uid = Database::column('SELECT user_id FROM sellers WHERE id = ?', [$sellerId]);
        return $uid !== null ? (int) $uid : null;
    }

    public static function slugExists(string $slug, int $exceptId = 0): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM sellers WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    /** ساخت فروشنده به‌همراه کاربر نقش seller */
    public static function createWithUser(array $d): int
    {
        Database::beginTransaction();
        try {
            $userId = Database::insert(
                'INSERT INTO users (role, name, email, mobile, password_hash, status)
                 VALUES ("seller", ?, ?, ?, ?, "active")',
                [$d['display_name'], $d['email'] ?: null, $d['mobile'] ?: null, $d['password_hash'] ?: null]
            );
            User::ensureSlug($userId, (string) $d['display_name']);
            $sid = Database::insert(
                'INSERT INTO sellers (user_id, display_name, slug, bio, member_since_year, avg_response_hours,
                                      sales_count, rating, resolve_rate, badges, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId, $d['display_name'], $d['slug'], $d['bio'], $d['member_since_year'], $d['avg_response_hours'],
                    $d['sales_count'], $d['rating'], $d['resolve_rate'], $d['badges'], $d['status'],
                ]
            );
            Database::commit();
            return $sid;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function updateSeller(int $id, array $d): void
    {
        Database::run(
            'UPDATE sellers SET display_name=?, slug=?, bio=?, member_since_year=?, avg_response_hours=?,
                    sales_count=?, rating=?, resolve_rate=?, badges=?, status=? WHERE id=?',
            [
                $d['display_name'], $d['slug'], $d['bio'], $d['member_since_year'], $d['avg_response_hours'],
                $d['sales_count'], $d['rating'], $d['resolve_rate'], $d['badges'], $d['status'], $id,
            ]
        );
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    /** ویرایش نمایهٔ فروشنده توسط خود او: نام نمایشی، معرفی، آواتار (#۲) + اطلاعات بانکی (#۶) */
    public static function updateProfileFields(int $id, array $d): void
    {
        Database::run(
            'UPDATE sellers SET display_name = ?, bio = ?, avatar = ?,
                    bank_account = ?, iban = ?, card_number = ? WHERE id = ?',
            [
                $d['display_name'], $d['bio'], $d['avatar'],
                $d['bank_account'] ?? null, $d['iban'] ?? null, $d['card_number'] ?? null,
                $id,
            ]
        );
    }

    /** نظرات تأییدشدهٔ خریداران روی محصولات این فروشنده */
    public static function approvedReviews(int $sellerId, int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        return Database::fetchAll(
            "SELECT r.reviewer_name, r.reviewer_role, r.rating, r.text, r.created_at
             FROM reviews r
             JOIN products p ON p.id = r.product_id
             WHERE p.seller_id = ? AND r.status = 'approved'
             ORDER BY r.created_at DESC
             LIMIT $limit",
            [$sellerId]
        );
    }
}
