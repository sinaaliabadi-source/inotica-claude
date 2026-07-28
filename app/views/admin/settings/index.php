<?php
/** تنظیمات سایت */
$groupLabels = [
    'general' => 'عمومی', 'texts' => 'متن‌ها', 'orders' => 'سفارش‌ها',
    'payment' => 'درگاه پرداخت (زرین‌پال)', 'notify' => 'اعلان‌ها',
];
$keyLabels = [
    'site_title' => 'عنوان سایت', 'site_tagline' => 'شعار سایت',
    'contact_phone' => 'شماره تماس', 'contact_email' => 'ایمیل تماس',
    'consult_note' => 'متن پیام مشاوره', 'support_sla_hours' => 'زمان پاسخ‌گویی (ساعت)',
    'default_max_downloads' => 'سقف پیش‌فرض دانلود',
    'zarinpal_merchant_id' => 'کد مرچنت زرین‌پال', 'zarinpal_sandbox' => 'حالت sandbox (۱=بله، ۰=خیر)',
    'zarinpal_simulate' => 'حالت شبیه‌سازی بدون درگاه (۱=بله برای دمو/تست، ۰=خیر)',
    'zarinpal_callback_url' => 'آدرس بازگشت (callback)',
    'sms_provider' => 'سرویس پیامک', 'mail_provider' => 'سرویس ایمیل',
];
?>
<form method="post" action="<?= e(url('/admin/settings')) ?>" class="settings-form">
    <?= csrf_field() ?>
    <?php foreach ($groups as $group => $rows): ?>
        <div class="card">
            <h3><?= e($groupLabels[$group] ?? $group) ?></h3>
            <?php foreach ($rows as $row):
                $k = $row['key_name'];
                $isSecret = !empty($row['is_secret']);
            ?>
                <label class="field">
                    <span class="field-label"><?= e($keyLabels[$k] ?? $k) ?><?php if ($isSecret): ?> <span class="muted">(حساس)</span><?php endif; ?></span>
                    <?php if ($k === 'consult_note'): ?>
                        <textarea name="s[<?= e($k) ?>]" rows="2"><?= e($row['value']) ?></textarea>
                    <?php else: ?>
                        <input type="<?= $isSecret ? 'password' : 'text' ?>" name="s[<?= e($k) ?>]" value="<?= e($row['value']) ?>"<?= $isSecret ? ' autocomplete="off"' : '' ?>>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-lg">ذخیرهٔ تنظیمات</button>
</form>
