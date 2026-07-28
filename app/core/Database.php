<?php
/**
 * Database — اتصال PDO به‌صورت singleton
 * فقط Prepared Statement؛ خطاها به‌صورت Exception.
 */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct() {}

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $db = config('db', []);

        // درایور پیش‌فرض MySQL؛ گزینهٔ sqlite فقط برای تست/توسعهٔ لوکال.
        if (($db['driver'] ?? 'mysql') === 'sqlite') {
            $dsn  = 'sqlite:' . ($db['path'] ?? ':memory:');
            $user = null;
            $pass = null;
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'] ?? 'localhost',
                (int) ($db['port'] ?? 3306),
                $db['name'] ?? '',
                $db['charset'] ?? 'utf8mb4'
            );
            $user = $db['user'] ?? '';
            $pass = $db['pass'] ?? '';
        }

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // Prepared واقعی
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        } catch (PDOException $e) {
            // هرگز جزئیات اتصال را به کاربر نشان نده
            error_log('[DB] connection failed: ' . $e->getMessage());
            http_response_code(500);
            if (config('app_debug')) {
                exit('DB error: ' . e($e->getMessage()));
            }
            exit('خطای اتصال به پایگاه‌داده.');
        }

        return self::$pdo;
    }

    /* اجرای کوئری با پارامترهای نام‌دار/ترتیبی و بازگرداندن Statement */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function column(string $sql, array $params = [])
    {
        $val = self::run($sql, $params)->fetchColumn();
        return $val === false ? null : $val;
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    public static function beginTransaction(): void { self::pdo()->beginTransaction(); }
    public static function commit(): void { self::pdo()->commit(); }
    public static function rollBack(): void { if (self::pdo()->inTransaction()) self::pdo()->rollBack(); }
}
