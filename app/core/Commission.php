<?php
/**
 * Commission — محاسبهٔ متمرکز سهم پلتفرم و درآمد خالص فروشنده (پرامپت #۱۱).
 * درصد از تنظیمات (settings.platform_commission_percent) خوانده می‌شود، نه هاردکد.
 * سهم پلتفرم = مبلغ فروش × درصد ؛ درآمد خالص فروشنده = مبلغ فروش − سهم پلتفرم.
 * همین محاسبه در پرامپت #۵ برای واریز «۹۰٪ خالص» به بالانس فروشنده استفاده می‌شود.
 */
final class Commission
{
    /** درصد کمیسیون پلتفرم (۰ تا ۱۰۰)؛ پیش‌فرض ۱۰ اگر تنظیم نامعتبر بود */
    public static function percent(): float
    {
        $p = (float) Setting::get('platform_commission_percent', 10);
        return ($p >= 0 && $p <= 100) ? $p : 10.0;
    }

    /** سهم پلتفرم از یک مبلغ فروش (تومان، گرد به عدد صحیح) */
    public static function platformShare(int $amount): int
    {
        return (int) round(max(0, $amount) * self::percent() / 100);
    }

    /** درآمد خالص فروشنده = مبلغ فروش − سهم پلتفرم */
    public static function sellerNet(int $amount): int
    {
        return max(0, $amount) - self::platformShare($amount);
    }

    /** تفکیک یک مبلغ به سه بخش: gross, commission, net */
    public static function breakdown(int $amount): array
    {
        $commission = self::platformShare($amount);
        return [
            'gross'      => max(0, $amount),
            'commission' => $commission,
            'net'        => max(0, $amount) - $commission,
        ];
    }
}
