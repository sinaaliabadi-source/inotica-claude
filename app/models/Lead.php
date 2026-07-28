<?php
/**
 * Lead — فرم مشاورهٔ رایگان + درخواست فروشنده‌شو
 */
final class Lead extends Model
{
    protected static string $table = 'leads';

    public const STATUS_LABELS = [
        'new'         => 'جدید',
        'contacted'   => 'تماس گرفته‌شد',
        'in_progress' => 'در حال پیگیری',
        'done'        => 'انجام‌شده',
        'rejected'    => 'ردشده',
    ];
    public const TYPE_LABELS = [
        'consult' => 'مشاوره',
        'seller'  => 'فروشنده‌شو',
    ];

    public static function listing(array $f = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['type']) && isset(self::TYPE_LABELS[$f['type']])) {
            $where[] = 'type = ?';
            $params[] = $f['type'];
        }
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[] = 'status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll("SELECT * FROM leads WHERE $whereSql ORDER BY id DESC LIMIT 300", $params);
    }

    public static function setStatus(int $id, string $status, ?string $note = null): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        if ($note !== null) {
            Database::run('UPDATE leads SET status = ?, admin_note = ? WHERE id = ?', [$status, $note, $id]);
        } else {
            Database::run('UPDATE leads SET status = ? WHERE id = ?', [$status, $id]);
        }
    }

    public static function statusLabel(string $s): string { return self::STATUS_LABELS[$s] ?? $s; }
    public static function typeLabel(string $s): string { return self::TYPE_LABELS[$s] ?? $s; }
    public static function countNew(): int
    {
        return (int) Database::column("SELECT COUNT(*) FROM leads WHERE status = 'new'");
    }

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO leads (type, name, mobile, email, biz_type, category, demo_link, description, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $d['type'],
                $d['name'],
                $d['mobile'],
                $d['email']       ?? null,
                $d['biz_type']    ?? null,
                $d['category']    ?? null,
                $d['demo_link']   ?? null,
                $d['description'] ?? null,
                ip_bin(),
            ]
        );
    }
}
