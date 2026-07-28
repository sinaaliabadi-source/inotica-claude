<?php
/**
 * Notify — stub ایمیل و پیامک (فعلاً log در فایل).
 * بعداً به وب‌سرویس ایرانی وصل می‌شود؛ امضای متدها ثابت می‌ماند.
 */
final class Notify
{
    public static function sms(string $mobile, string $message): void
    {
        self::log('sms', ['to' => $mobile, 'message' => $message]);
    }

    public static function email(string $email, string $subject, string $body): void
    {
        self::log('mail', ['to' => $email, 'subject' => $subject, 'body' => $body]);
    }

    /** اطلاع‌رسانی پرداخت موفق به خریدار */
    public static function orderPaid(array $order, array $keys): void
    {
        $codes = implode('، ', array_map(fn($k) => $k['key_code'], $keys));
        $msg = "اینوتیکا: پرداخت سفارش {$order['order_code']} با موفقیت انجام شد. کلید لایسنس: {$codes}";
        if (!empty($order['buyer_mobile'])) {
            self::sms($order['buyer_mobile'], $msg);
        }
        if (!empty($order['buyer_email'])) {
            self::email($order['buyer_email'], 'پرداخت سفارش ' . $order['order_code'], $msg);
        }
    }

    private static function log(string $channel, array $data): void
    {
        $dir = rtrim((string) config('storage_path', dirname(__DIR__, 2) . '/storage'), '/\\') . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = '[' . gmdate('Y-m-d H:i:s') . " UTC] " . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        @file_put_contents($dir . '/' . $channel . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
