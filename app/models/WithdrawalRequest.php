<?php
/**
 * WithdrawalRequest — درخواست برداشت فروشنده (پرامپت #۶).
 * چرخهٔ وضعیت: requested → approved → paid ، یا requested/approved → rejected.
 * تغییر بالانس فقط از طریق WalletService انجام می‌شود (نه این مدل).
 */
final class WithdrawalRequest extends Model
{
    protected static string $table = 'withdrawal_requests';

    public const STATUS_LABELS = [
        'requested' => 'در انتظار بررسی',
        'approved'  => 'تأییدشده (آماده پرداخت)',
        'paid'      => 'پرداخت‌شده',
        'rejected'  => 'ردشده',
    ];

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO withdrawal_requests (seller_id, amount, status, card_number, iban, account_number)
             VALUES (?, ?, "requested", ?, ?, ?)',
            [$d['seller_id'], $d['amount'], $d['card_number'] ?? null, $d['iban'] ?? null, $d['account_number'] ?? null]
        );
    }

    /* ---------------- فروشنده ---------------- */

    public static function forSeller(int $sellerId): array
    {
        return Database::fetchAll(
            'SELECT * FROM withdrawal_requests WHERE seller_id = ? ORDER BY id DESC LIMIT 200',
            [$sellerId]
        );
    }

    /* ---------------- ادمین ---------------- */

    public static function listing(string $status = ''): array
    {
        $where  = ['1=1'];
        $params = [];
        if ($status !== '' && isset(self::STATUS_LABELS[$status])) {
            $where[]  = 'wr.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT wr.*, s.display_name AS seller_name
             FROM withdrawal_requests wr
             JOIN sellers s ON s.id = wr.seller_id
             WHERE $whereSql ORDER BY wr.id DESC LIMIT 300",
            $params
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM withdrawal_requests WHERE id = ? LIMIT 1', [$id]);
    }

    /* گذارهای وضعیت — همه شرطی و اتمیک؛ true اگر واقعاً تغییر کرد (برای idempotency) */

    public static function approve(int $id): bool
    {
        return Database::run(
            "UPDATE withdrawal_requests SET status = 'approved' WHERE id = ? AND status = 'requested'",
            [$id]
        )->rowCount() > 0;
    }

    public static function markPaid(int $id, string $note = ''): bool
    {
        return Database::run(
            "UPDATE withdrawal_requests SET status = 'paid', paid_at = CURRENT_TIMESTAMP, admin_note = ?
             WHERE id = ? AND status = 'approved'",
            [$note !== '' ? $note : null, $id]
        )->rowCount() > 0;
    }

    /** رد فقط از حالت requested/approved ممکن است (نه paid/rejected) — بازگشت مبلغ در کنترلر */
    public static function reject(int $id, string $note = ''): bool
    {
        return Database::run(
            "UPDATE withdrawal_requests SET status = 'rejected', admin_note = ?
             WHERE id = ? AND status IN ('requested','approved')",
            [$note !== '' ? $note : null, $id]
        )->rowCount() > 0;
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }
}
