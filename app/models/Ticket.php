<?php
/**
 * Ticket — تیکت پشتیبانی / پرسش از فروشنده
 */
final class Ticket extends Model
{
    protected static string $table = 'tickets';

    public const STATUS_LABELS = [
        'open'     => 'باز',
        'answered' => 'پاسخ داده‌شده',
        'closed'   => 'بسته',
    ];

    public static function listing(array $f = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[] = 't.status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT t.*, p.title AS product_title
             FROM tickets t LEFT JOIN products p ON p.id = t.product_id
             WHERE $whereSql ORDER BY t.id DESC LIMIT 300",
            $params
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch(
            "SELECT t.*, p.title AS product_title FROM tickets t
             LEFT JOIN products p ON p.id = t.product_id WHERE t.id = ? LIMIT 1",
            [$id]
        );
    }

    public static function messages(int $ticketId): array
    {
        return Database::fetchAll('SELECT * FROM ticket_messages WHERE ticket_id = ? ORDER BY id ASC', [$ticketId]);
    }

    public static function reply(int $ticketId, int $adminId, string $body): void
    {
        Database::beginTransaction();
        try {
            Database::run(
                'INSERT INTO ticket_messages (ticket_id, sender_type, sender_id, body) VALUES (?, "admin", ?, ?)',
                [$ticketId, $adminId, $body]
            );
            Database::run('UPDATE tickets SET status = "answered" WHERE id = ?', [$ticketId]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        Database::run('UPDATE tickets SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function statusLabel(string $s): string { return self::STATUS_LABELS[$s] ?? $s; }

    /** ایجاد تیکت «پرسش از فروشنده» به‌همراه اولین پیام؛ کد تیکت را برمی‌گرداند */
    public static function createProductQuestion(array $d): string
    {
        $code = 'TK-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        Database::beginTransaction();
        try {
            $id = Database::insert(
                'INSERT INTO tickets (ticket_code, product_id, seller_id, subject, name, mobile, email, type, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "product_question", ?)',
                [
                    $code,
                    $d['product_id'] ?? null,
                    $d['seller_id']  ?? null,
                    $d['subject'],
                    $d['name']   ?? null,
                    $d['mobile'] ?? null,
                    $d['email']  ?? null,
                    ip_bin(),
                ]
            );
            Database::run(
                'INSERT INTO ticket_messages (ticket_id, sender_type, body) VALUES (?, "user", ?)',
                [$id, $d['body']]
            );
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
        return $code;
    }
}
