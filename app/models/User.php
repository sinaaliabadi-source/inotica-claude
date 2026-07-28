<?php
/**
 * User — مدل کاربران (ادمین/فروشنده/خریدار)
 */
final class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [trim(mb_strtolower($email))]);
    }
}
