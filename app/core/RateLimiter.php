<?php
/**
 * RateLimiter — محدودیت نرخ سادهٔ فرم‌های عمومی (بر پایهٔ جدول rate_limits)
 * پنجرهٔ زمانی + سقف تعداد، به‌ازای کلید (action + IP).
 */
final class RateLimiter
{
    /** true اگر مجاز است؛ false اگر از سقف عبور کرده */
    public static function attempt(string $action, ?string $ip = null): bool
    {
        $ip     = $ip ?? client_ip();
        $key    = $action . ':' . $ip;
        $window = (int) config('rate_limit.window_seconds', 600);
        $max    = (int) config('rate_limit.max_hits', 8);

        $nowUtc = gmdate('Y-m-d H:i:s');
        $row = Database::fetch(
            'SELECT id, hits, window_start FROM rate_limits WHERE rl_key = ? LIMIT 1',
            [$key]
        );

        if (!$row) {
            Database::run('INSERT INTO rate_limits (rl_key, hits, window_start) VALUES (?, 1, ?)', [$key, $nowUtc]);
            return true;
        }

        // سن پنجره در PHP و با زمان UTC (مستقل از تنظیمات زمانی دیتابیس)
        $age = time() - strtotime((string) $row['window_start'] . ' UTC');
        if ($age > $window) {
            Database::run('UPDATE rate_limits SET hits = 1, window_start = ? WHERE id = ?', [$nowUtc, $row['id']]);
            return true;
        }

        if ((int) $row['hits'] >= $max) {
            return false;
        }

        Database::run('UPDATE rate_limits SET hits = hits + 1 WHERE id = ?', [$row['id']]);
        return true;
    }
}
