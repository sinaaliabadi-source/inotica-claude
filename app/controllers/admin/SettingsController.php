<?php
/**
 * SettingsController (admin) — تنظیمات سایت (شماره تماس، متن‌ها، کلید زرین‌پال).
 */
final class AdminSettingsController extends AdminBaseController
{
    public function index(): void
    {
        $this->admin('settings/index', [
            'title'        => 'تنظیمات',
            'admin_active' => 'settings',
            'groups'       => Setting::grouped(),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        $values = (array) post('s', []);
        foreach ($values as $key => $val) {
            // فقط کلیدهای موجود در دیتابیس قابل به‌روزرسانی‌اند (whitelist)
            if (Setting::get((string) $key, null) !== null || in_array($key, self::knownKeys(), true)) {
                Setting::set((string) $key, is_scalar($val) ? (string) $val : '');
            }
        }
        flash('admin_ok', 'تنظیمات ذخیره شد.');
        redirect('/admin/settings');
    }

    private static function knownKeys(): array
    {
        return [
            'site_title', 'site_tagline', 'contact_phone', 'contact_email', 'consult_note',
            'support_sla_hours', 'default_max_downloads', 'zarinpal_merchant_id', 'zarinpal_sandbox',
            'zarinpal_callback_url', 'sms_provider', 'mail_provider',
        ];
    }
}
