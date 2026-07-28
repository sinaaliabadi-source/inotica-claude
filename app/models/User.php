<?php
/**
 * User — مدل کاربران (ادمین/فروشنده/خریدار) + پروفایل کامیونیتی (فاز ۱).
 */
final class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [trim(mb_strtolower($email))]);
    }

    /* ---------------- پروفایل کامیونیتی ---------------- */

    public static function findByUsername(string $username): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    public static function usernameTaken(string $username, int $exceptId = 0): bool
    {
        return (int) Database::column(
            'SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?',
            [$username, $exceptId]
        ) > 0;
    }

    /** به‌روزرسانی فیلدهای پروفایل کامیونیتی */
    public static function updateProfile(int $id, array $d): void
    {
        Database::run(
            'UPDATE users SET username = ?, bio = ?, avatar = ?, website = ?,
                    twitter = ?, github = ?, discord = ?, specialties = ?
             WHERE id = ?',
            [
                $d['username'], $d['bio'], $d['avatar'], $d['website'],
                $d['twitter'], $d['github'], $d['discord'], $d['specialties'], $id,
            ]
        );
    }

    /** آیا ایمیل کاربر تأیید شده است؟ */
    public static function isVerified(int $id): bool
    {
        return Database::column('SELECT email_verified_at FROM users WHERE id = ? LIMIT 1', [$id]) !== null;
    }

    public static function markVerified(int $id): void
    {
        Database::run('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = ? AND email_verified_at IS NULL', [$id]);
    }

    /* ---------------- شمارنده‌ها ---------------- */

    public static function incr(int $id, string $column, int $by = 1): void
    {
        $allowed = ['showcases_count', 'followers_count', 'following_count', 'upvotes_received_count'];
        if (!in_array($column, $allowed, true)) {
            return;
        }
        // جلوگیری از منفی‌شدن
        Database::run(
            "UPDATE users SET `$column` = GREATEST(0, CAST(`$column` AS SIGNED) + ?) WHERE id = ?",
            [$by, $id]
        );
    }
}
