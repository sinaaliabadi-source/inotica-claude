<?php
/**
 * Review — نظرات (فقط تأییدشده در نمای عمومی)
 */
final class Review extends Model
{
    protected static string $table = 'reviews';

    public const STATUS_LABELS = [
        'pending'  => 'در انتظار',
        'approved' => 'تأییدشده',
        'rejected' => 'ردشده',
    ];

    public static function listing(array $f = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[] = 'r.status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT r.*, p.title AS product_title, p.slug AS product_slug
             FROM reviews r JOIN products p ON p.id = r.product_id
             WHERE $whereSql ORDER BY r.id DESC LIMIT 300",
            $params
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM reviews WHERE id = ? LIMIT 1', [$id]);
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        Database::run('UPDATE reviews SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function statusLabel(string $s): string { return self::STATUS_LABELS[$s] ?? $s; }
    public static function countPending(): int
    {
        return (int) Database::column("SELECT COUNT(*) FROM reviews WHERE status = 'pending'");
    }

    public static function approvedForProduct(int $productId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        return Database::fetchAll(
            "SELECT reviewer_name, reviewer_role, rating, text, is_verified_purchase, created_at
             FROM reviews
             WHERE product_id = ? AND status = 'approved'
             ORDER BY created_at DESC
             LIMIT $limit",
            [$productId]
        );
    }
}
