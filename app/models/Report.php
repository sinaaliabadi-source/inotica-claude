<?php
/**
 * Report — گزارش محتوا (شوکیس/کامنت) با صف مدیریت در پنل ادمین.
 */
final class Report extends Model
{
    protected static string $table = 'reports';

    public const REASONS = [
        'spam'         => 'اسپم یا تبلیغ',
        'inappropriate'=> 'محتوای نامناسب',
        'copyright'    => 'نقض کپی‌رایت',
        'misleading'   => 'گمراه‌کننده یا جعلی',
        'other'        => 'موارد دیگر',
    ];

    public const STATUS_LABELS = [
        'open'      => 'باز',
        'resolved'  => 'رسیدگی‌شده',
        'dismissed' => 'رد شده',
    ];

    public static function reasonLabel(string $r): string
    {
        return self::REASONS[$r] ?? $r;
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    /** آیا این کاربر قبلاً همین هدف را گزارش کرده (صف باز)؟ — ضد اسپم */
    public static function alreadyReported(?int $reporterId, string $targetType, int $targetId): bool
    {
        if ($reporterId === null) {
            return false;
        }
        return (int) Database::column(
            "SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ? AND status = 'open'",
            [$reporterId, $targetType, $targetId]
        ) > 0;
    }

    public static function add(?int $reporterId, string $targetType, int $targetId, string $reason, ?string $note): void
    {
        Database::run(
            'INSERT INTO reports (reporter_id, target_type, target_id, reason, note) VALUES (?, ?, ?, ?, ?)',
            [$reporterId, $targetType, $targetId, $reason, $note]
        );
    }

    public static function openCount(): int
    {
        return (int) Database::column("SELECT COUNT(*) FROM reports WHERE status = 'open'");
    }

    /** فهرست گزارش‌ها همراه خلاصهٔ هدف و نام گزارش‌دهنده (برای پنل ادمین) */
    public static function listing(string $status = 'open'): array
    {
        return Database::fetchAll(
            "SELECT r.*, u.name AS reporter_name, u.username AS reporter_username
             FROM reports r
             LEFT JOIN users u ON u.id = r.reporter_id
             WHERE r.status = ?
             ORDER BY r.id DESC LIMIT 200",
            [$status]
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM reports WHERE id = ? LIMIT 1', [$id]);
    }

    public static function setStatus(int $id, string $status, int $adminId): void
    {
        $status = in_array($status, ['open', 'resolved', 'dismissed'], true) ? $status : 'open';
        Database::run(
            'UPDATE reports SET status = ?, resolved_at = CURRENT_TIMESTAMP, resolved_by = ? WHERE id = ?',
            [$status, $adminId, $id]
        );
    }
}
