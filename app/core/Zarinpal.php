<?php
/**
 * Zarinpal — درگاه پرداخت (REST v4: request / redirect / verify)
 * کلید مرچنت و حالت‌ها از جدول settings خوانده می‌شوند.
 *
 * حالت‌ها:
 *   - production: api.zarinpal.com
 *   - sandbox:    sandbox.zarinpal.com   (setting: zarinpal_sandbox = 1)
 *   - simulate:   بدون تماس شبکه؛ برای دمو/تست آفلاین (setting: zarinpal_simulate = 1)
 *
 * مبالغ به تومان ارسال می‌شوند (currency = IRT).
 */
final class Zarinpal
{
    private static function sandbox(): bool { return (string) Setting::get('zarinpal_sandbox', '1') === '1'; }
    private static function simulate(): bool { return (string) Setting::get('zarinpal_simulate', '0') === '1'; }
    private static function merchant(): string { return trim((string) Setting::get('zarinpal_merchant_id', '')); }

    private static function base(): string
    {
        return self::sandbox() ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
    }

    /**
     * درخواست پرداخت. در صورت موفقیت authority و start_url را برمی‌گرداند.
     * @return array{ok:bool,authority?:string,start_url?:string,error?:string,sandbox:bool}
     */
    public static function request(int $amountToman, string $description, string $callbackUrl, array $meta = []): array
    {
        $sandbox = self::sandbox();

        // حالت شبیه‌سازی: authority ساختگی و بازگشت مستقیم به callback
        if (self::simulate()) {
            $authority = 'SIM' . strtoupper(bin2hex(random_bytes(16)));
            $start = $callbackUrl . (str_contains($callbackUrl, '?') ? '&' : '?')
                   . 'Authority=' . urlencode($authority) . '&Status=OK';
            return ['ok' => true, 'authority' => $authority, 'start_url' => $start, 'sandbox' => true];
        }

        $merchant = self::merchant();
        if ($merchant === '') {
            return ['ok' => false, 'error' => 'کد مرچنت زرین‌پال تنظیم نشده است.', 'sandbox' => $sandbox];
        }

        $payload = [
            'merchant_id'  => $merchant,
            'amount'       => $amountToman,
            'currency'     => 'IRT',
            'description'  => mb_substr($description, 0, 255),
            'callback_url' => $callbackUrl,
        ];
        if (!empty($meta['mobile']) || !empty($meta['email'])) {
            $payload['metadata'] = array_filter([
                'mobile' => $meta['mobile'] ?? null,
                'email'  => $meta['email'] ?? null,
            ]);
        }

        $res = self::post(self::base() . '/pg/v4/payment/request.json', $payload);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => $res['error'], 'sandbox' => $sandbox];
        }

        $authority = $res['data']['data']['authority'] ?? null;
        $code      = $res['data']['data']['code'] ?? ($res['data']['errors']['code'] ?? null);
        if ($authority && (int) $code === 100) {
            $start = self::base() . '/pg/StartPay/' . $authority;
            return ['ok' => true, 'authority' => $authority, 'start_url' => $start, 'sandbox' => $sandbox];
        }

        return ['ok' => false, 'error' => 'خطای درگاه (کد ' . (int) $code . ').', 'sandbox' => $sandbox];
    }

    /**
     * تأیید پرداخت پس از بازگشت از درگاه.
     * @return array{ok:bool,ref_id?:string,error?:string,raw:string}
     */
    public static function verify(int $amountToman, string $authority): array
    {
        // حالت شبیه‌سازی: authority با پیشوند SIM همیشه موفق
        if (self::simulate() || str_starts_with($authority, 'SIM')) {
            $ref = (string) random_int(100000000, 999999999);
            return ['ok' => true, 'ref_id' => $ref, 'raw' => json_encode(['simulated' => true, 'ref_id' => $ref])];
        }

        $payload = [
            'merchant_id' => self::merchant(),
            'amount'      => $amountToman,
            'authority'   => $authority,
        ];
        $res = self::post(self::base() . '/pg/v4/payment/verify.json', $payload);
        $raw = json_encode($res['data'] ?? ['error' => $res['error'] ?? 'unknown'], JSON_UNESCAPED_UNICODE);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => $res['error'], 'raw' => $raw];
        }
        $code  = (int) ($res['data']['data']['code'] ?? 0);
        $refId = $res['data']['data']['ref_id'] ?? null;
        // 100 = موفق، 101 = قبلاً تأیید شده
        if (($code === 100 || $code === 101) && $refId) {
            return ['ok' => true, 'ref_id' => (string) $refId, 'raw' => $raw];
        }
        return ['ok' => false, 'error' => 'تأیید پرداخت ناموفق (کد ' . $code . ').', 'raw' => $raw];
    }

    /** POST به‌صورت JSON با cURL؛ نتیجهٔ decodeشده را برمی‌گرداند */
    private static function post(string $url, array $payload): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'cURL در سرور فعال نیست.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'error' => 'خطای ارتباط با درگاه: ' . $err];
        }
        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            return ['ok' => false, 'error' => 'پاسخ نامعتبر درگاه (HTTP ' . (int) $http . ').'];
        }
        return ['ok' => true, 'data' => $data];
    }
}
