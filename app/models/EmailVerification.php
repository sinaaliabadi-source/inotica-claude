<?php
/**
 * EmailVerification — توکن تأیید ایمیل با انقضا.
 * توکن خام فقط در ایمیل می‌رود؛ در دیتابیس فقط sha256 آن ذخیره می‌شود.
 */
final class EmailVerification extends Model
{
    protected static string $table = 'email_verifications';

    private const TTL_HOURS = 48;

    /** ساخت توکن جدید و بازگرداندن توکن خام (برای لینک ایمیل) */
    public static function issue(int $userId): string
    {
        // باطل‌کردن توکن‌های استفاده‌نشدهٔ قبلی
        Database::run('DELETE FROM email_verifications WHERE user_id = ? AND used_at IS NULL', [$userId]);

        $raw  = random_token(24);
        $hash = hash('sha256', $raw);
        $exp  = gmdate('Y-m-d H:i:s', time() + self::TTL_HOURS * 3600);

        Database::run(
            'INSERT INTO email_verifications (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$userId, $hash, $exp]
        );
        return $raw;
    }

    /**
     * مصرف توکن. در صورت موفقیت user_id را برمی‌گرداند و کاربر را تأییدشده می‌کند.
     */
    public static function consume(string $rawToken): ?int
    {
        $hash = hash('sha256', trim($rawToken));
        $row  = Database::fetch(
            'SELECT * FROM email_verifications WHERE token_hash = ? LIMIT 1',
            [$hash]
        );
        if (!$row || $row['used_at'] !== null) {
            return null;
        }
        // انقضا با زمان UTC مقایسه می‌شود
        if (strtotime((string) $row['expires_at'] . ' UTC') < time()) {
            return null;
        }
        Database::run('UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE id = ?', [(int) $row['id']]);
        User::markVerified((int) $row['user_id']);
        return (int) $row['user_id'];
    }
}
