<?php
/**
 * Setting — دسترسی key/value به تنظیمات با کش درون‌درخواستی.
 */
final class Setting extends Model
{
    protected static string $table = 'settings';
    private static ?array $cache = null;

    private static function load(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::fetchAll('SELECT key_name, value FROM settings') as $r) {
                self::$cache[$r['key_name']] = $r['value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $all = self::load();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, $value): void
    {
        // upsert قابل‌حمل (بدون وابستگی به سینتکس خاص دیتابیس)
        $exists = Database::column('SELECT id FROM settings WHERE key_name = ? LIMIT 1', [$key]);
        if ($exists !== null) {
            Database::run('UPDATE settings SET value = ? WHERE key_name = ?', [(string) $value, $key]);
        } else {
            Database::run('INSERT INTO settings (key_name, value) VALUES (?, ?)', [$key, (string) $value]);
        }
        self::$cache = null;
    }

    /** همهٔ تنظیمات به‌تفکیک گروه (برای صفحهٔ تنظیمات ادمین) */
    public static function grouped(): array
    {
        $rows = Database::fetchAll('SELECT key_name, value, group_name, is_secret FROM settings ORDER BY group_name, id');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['group_name']][] = $r;
        }
        return $out;
    }
}
