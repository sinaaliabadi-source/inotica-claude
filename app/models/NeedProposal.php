<?php
/**
 * NeedProposal — پیشنهاد سازنده برای یک نیاز
 */
final class NeedProposal extends Model
{
    protected static string $table = 'need_proposals';

    public const STATUS_LABELS = [
        'pending'  => 'در انتظار',
        'accepted' => 'پذیرفته‌شده',
        'rejected' => 'ردشده',
    ];

    public static function forNeed(int $needId): array
    {
        return Database::fetchAll('SELECT * FROM need_proposals WHERE need_id = ? ORDER BY id DESC', [$needId]);
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        Database::run('UPDATE need_proposals SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO need_proposals (need_id, seller_id, builder_name, builder_mobile, price, duration, message)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $d['need_id'],
                $d['seller_id'] ?? null,
                $d['builder_name'],
                $d['builder_mobile'] ?? null,
                $d['price'] ?? null,
                $d['duration'] ?? null,
                $d['message'] ?? null,
            ]
        );
    }
}
