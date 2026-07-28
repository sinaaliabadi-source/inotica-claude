<?php
/**
 * پیکربندی نمونهٔ اینوتیکا
 * ------------------------------------------------------------------
 * این فایل را در سرور به نام config.php کپی کنید و مقادیر را پر کنید.
 * config.php هرگز داخل ZIP/مخزن قرار نمی‌گیرد.
 *
 * نکتهٔ استقرار cPanel:
 *   محتویات پوشهٔ public/ داخل public_html می‌رود و پوشه‌های app/, config/,
 *   storage/ یک سطح بالاتر از public_html قرار می‌گیرند. مسیرهای زیر را
 *   مطابق چیدمان واقعی سرور تنظیم کنید.
 */

return [

    // ---- محیط اجرا ----
    'app_env'   => 'production',      // production | local  (در production خطاها لاگ می‌شوند نه نمایش)
    'app_debug' => true,

    // ---- آدرس پایه (بدون اسلش انتهایی) ----
    // مثال: https://inotica.com   یا برای زیرپوشه: https://example.com/shop
    'base_url' => (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http')
              . '://' . ($_SERVER['HTTP_HOST'] ?? 'inotica.com'),

    // ---- دیتابیس (MySQL 5.7/8) ----
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'inoticac_main',
        'user'    => 'inoticac_sina',
        'pass'    => 'zSjUZxmLh728qfC2uju5',
        'charset' => 'utf8mb4',
    ],

    // ---- مسیرها ----
    // ریشهٔ فایل‌های محصولات و لاگ‌ها؛ باید خارج از webroot باشد.
    // مثال cPanel: /home/USERNAME/inotica_storage
    'storage_path' => dirname(__DIR__) . '/storage',

    // ---- امنیت / سشن ----
    'session_name' => 'inotica_sid',
    'app_key'      => 'VRvO2luI01RT6TMdu2gBcHOiJ3CynA4L',  // برای امضای توکن‌ها
    'cookie_secure'=> true,   // در HTTPS حتماً true (روی http لوکال موقتاً false)

    // ---- محدودیت نرخ فرم‌های عمومی ----
    'rate_limit' => [
        'window_seconds' => 600,   // پنجرهٔ ۱۰ دقیقه‌ای
        'max_hits'       => 8,     // حداکثر ۸ ارسال از هر IP در پنجره
    ],

    // ---- دانلود ----
    'download_default_max' => 5,   // سقف پیش‌فرض دفعات دانلود هر کلید

    // ---- آپلود فایل محصول (پنل ادمین) ----
    'upload' => [
        'max_bytes'   => 200 * 1024 * 1024,             // ۲۰۰ مگابایت
        'allowed_ext' => ['zip', 'rar', 'tar', 'gz', 'sql', 'pdf'],
    ],

    // ---- ایمیل خروجی ----
    // روی هاست cPanel تابع mail() معمولاً فعال است. from_email بهتر است روی همان
    // دامنه باشد تا به اسپم نرود (مثلاً no-reply@inotica.com). روی لوکال enabled=false.
    'mail' => [
        'enabled'    => true,
        'from_email' => 'no-reply@inotica.com',
        'from_name'  => 'اینوتیکا',
    ],

    // ---- کامیونیتی (فاز ۱) ----
    // محدودیت‌های آپلود مدیای شوکیس و سقف‌های ضداسپم. اندازه‌ها بر حسب بایت.
    'community' => [
        'cover_max_bytes'      => 2 * 1024 * 1024,   // کاور: ۲ مگابایت
        'screenshot_max_bytes' => 5 * 1024 * 1024,   // هر اسکرین‌شات: ۵ مگابایت
        'max_screenshots'      => 5,                 // حداکثر تعداد اسکرین‌شات هر شوکیس
        'daily_showcase_limit' => 3,                 // حداکثر ثبت شوکیس در روز
        'hourly_comment_limit' => 20,                // حداکثر کامنت در ساعت
        'hourly_upvote_limit'  => 60,                // حداکثر آپ‌ووت در ساعت
    ],
];
