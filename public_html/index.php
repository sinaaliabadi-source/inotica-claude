<?php
/**
 * index.php — تنها نقطهٔ ورود اپلیکیشن (Front Controller)
 * همهٔ درخواست‌ها از طریق .htaccess به این فایل هدایت می‌شوند.
 */

declare(strict_types=1);

define('APP_START', microtime(true));
define('BASE_PATH', dirname(__DIR__));   // ریشهٔ پروژه (یک سطح بالای public)

/* ---- پیکربندی ---- */
$configFile = BASE_PATH . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('پیکربندی یافت نشد. فایل config/config.sample.php را به config.php کپی و مقداردهی کنید.');
}

/* ---- هستهٔ برنامه ---- */
require BASE_PATH . '/app/core/helpers.php';

/* گزارش خطا بر اساس محیط */
if (config('app_debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    $logDir = (string) config('storage_path', BASE_PATH . '/storage') . '/logs';
    if (is_dir($logDir) || @mkdir($logDir, 0775, true)) {
        ini_set('error_log', $logDir . '/php-error.log');
    }
}

/* هدرهای امنیتی */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-XSS-Protection: 0');
header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
// CSP: منابع فقط از خود سایت؛ فرم‌ها فقط به خود سایت (پرداخت با ریدایرکت انجام می‌شود).
// نکته: style/script inline موقتاً مجاز است؛ در بازنگری بعدی می‌توان به nonce مهاجرت کرد.
header(
    "Content-Security-Policy: default-src 'self'; "
    . "img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; "
    . "font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
);
// HSTS فقط روی HTTPS
if (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') === '443') {
    header('Strict-Transport-Security: max-age=15552000; includeSubDomains');
}

/* بارگذاری کلاس‌های هسته و لود خودکار مدل/کنترلر */
require BASE_PATH . '/app/core/Database.php';
require BASE_PATH . '/app/core/Csrf.php';
require BASE_PATH . '/app/core/Auth.php';
require BASE_PATH . '/app/core/RateLimiter.php';
require BASE_PATH . '/app/core/Router.php';
require BASE_PATH . '/app/core/Controller.php';
require BASE_PATH . '/app/core/Model.php';

spl_autoload_register(function (string $class): void {
    // کنترلرهای ادمین: کلاس «AdminXxxController» → app/controllers/admin/XxxController.php
    if (str_starts_with($class, 'Admin') && str_ends_with($class, 'Controller')) {
        $file = BASE_PATH . '/app/controllers/admin/' . substr($class, 5) . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
    foreach (['controllers', 'models', 'core'] as $dir) {
        $file = BASE_PATH . '/app/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

/* سشن امن */
Auth::startSession();

/* ---- ثبت مسیرها ---- */
$router = new Router();

// ---- عمومی (فاز ۲) ----
$router->get('/', [HomeController::class, 'index']);

// محصولات
$router->get('/products',            [ProductController::class, 'index']);
$router->get('/product/{slug}',      [ProductController::class, 'show']);
$router->post('/product/{slug}/ask', [ProductController::class, 'askSeller']);

// ---- ورود یکپارچه و ثبت‌نام (پرامپت #۱) ----
$router->get('/login',     [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->get('/logout',    [AuthController::class, 'logout']);
$router->get('/register',  [RegisterController::class, 'showRegister']);
$router->post('/register', [RegisterController::class, 'register']);

// ---- پنل خریدار (پرامپت‌های #۳ و #۱۰) ----
$router->get('/buyer/dashboard',    [BuyerDashboardController::class, 'index']);
$router->get('/buyer/orders',       [BuyerOrderController::class, 'index']);
$router->get('/buyer/orders/{id}',  [BuyerOrderController::class, 'show']);
$router->get('/buyer/downloads',    [BuyerOrderController::class, 'downloads']);
$router->get('/buyer/profile',      [BuyerProfileController::class, 'edit']);
$router->post('/buyer/profile',     [BuyerProfileController::class, 'update']);
$router->get('/buyer/needs',         [BuyerNeedController::class, 'index']);
$router->get('/buyer/needs/create',  [BuyerNeedController::class, 'create']);
$router->post('/buyer/needs/store',  [BuyerNeedController::class, 'store']);

// ---- پنل فروشنده (پرامپت #۲) ----
// نکته: باید پیش از مسیر عمومی /seller/{slug} ثبت شوند تا مسیرهای پنل اسلاگ تلقی نشوند.
$router->get('/seller/dashboard',            [SellerDashboardController::class, 'index']);
$router->get('/seller/products',             [SellerProductController::class, 'index']);
$router->get('/seller/products/create',      [SellerProductController::class, 'create']);
$router->post('/seller/products/store',      [SellerProductController::class, 'store']);
$router->get('/seller/products/{id}/edit',   [SellerProductController::class, 'edit']);
$router->post('/seller/products/{id}/update',[SellerProductController::class, 'update']);
$router->post('/seller/products/{id}/upload',[SellerProductController::class, 'upload']);
$router->get('/seller/orders',               [SellerOrderController::class, 'index']);
$router->get('/seller/orders/{id}',          [SellerOrderController::class, 'show']);
$router->get('/seller/wallet',               [SellerWalletController::class, 'index']);   // پرامپت #۵
// برداشت (پرامپت #۶)
$router->get('/seller/withdrawals',          [SellerWithdrawalController::class, 'index']);
$router->get('/seller/withdrawals/create',   [SellerWithdrawalController::class, 'create']);
$router->post('/seller/withdrawals/store',   [SellerWithdrawalController::class, 'store']);
// فروشگاه اکانت (پرامپت #۷) — مسیرهای ثابت پیش از /seller/store/{slug}
$router->get('/seller/store',                [SellerStoreController::class, 'index']);
$router->get('/seller/store/orders',         [SellerStoreController::class, 'orders']);
$router->post('/seller/store/{id}/buy',      [SellerStoreController::class, 'buy']);
$router->get('/seller/store/{slug}',         [SellerStoreController::class, 'show']);
$router->get('/seller/profile',              [SellerProfileController::class, 'edit']);
$router->post('/seller/profile',             [SellerProfileController::class, 'update']);

// فروشنده (پروفایل عمومی)
$router->get('/seller/{slug}',  [SellerController::class, 'profile']);
$router->get('/become-seller',  [SellerController::class, 'become']);
$router->post('/become-seller', [LeadController::class, 'becomeSeller']);

// سیستم‌یاب
$router->get('/sistemyab',                    [SistemyabController::class, 'board']);
$router->post('/sistemyab/need',              [SistemyabController::class, 'submitNeed']);
$router->post('/sistemyab/proposal/{slug}',   [SistemyabController::class, 'submitProposal']);

// مشاوره
$router->post('/consult', [LeadController::class, 'consult']);

// صفحات CMS (پرامپت #۴) و تازه‌ها (پرامپت #۱۲)
$router->get('/news',         [NewsController::class, 'index']);
$router->get('/news/{slug}',  [NewsController::class, 'show']);
$router->get('/page/{slug}',  [PageController::class, 'show']);

// ============================================================
//  کامیونیتی — فاز ۱ (پروفایل، شوکیس، تعاملات، فید، اعلان، مدراسیون)
// ============================================================

// سرو مدیای شوکیس (خارج از webroot، از storage)
$router->get('/media/showcases/{shard}/{file}', [MediaController::class, 'show']);

// فید و کشف
$router->get('/community',      [FeedController::class, 'index']);
$router->get('/bookmarks',      [FeedController::class, 'bookmarks']);
$router->get('/tools/{slug}',   [FeedController::class, 'tool']);

// اعلان‌ها
$router->get('/notifications',       [NotificationController::class, 'index']);
$router->post('/notifications/read', [NotificationController::class, 'readAll']);

// تأیید ایمیل
$router->get('/verify-email',           [EmailVerificationController::class, 'notice']);
$router->post('/verify-email/resend',   [EmailVerificationController::class, 'resend']);
$router->get('/verify-email/{token}',   [EmailVerificationController::class, 'verify']);

// پروفایل کامیونیتی — مسیرهای ثابت پیش از /@{username}
$router->get('/settings/profile',  [ProfileController::class, 'edit']);
$router->post('/settings/profile', [ProfileController::class, 'update']);
$router->post('/users/{id}/follow',[ProfileController::class, 'toggleFollow']);

// شوکیس — مسیرهای ثابت پیش از /s/{slug}
$router->get('/s/create',          [ShowcaseController::class, 'create']);
$router->post('/s/store',          [ShowcaseController::class, 'store']);
$router->get('/s/{slug}',          [ShowcaseController::class, 'show']);
$router->get('/s/{slug}/edit',     [ShowcaseController::class, 'edit']);
$router->post('/s/{slug}/update',  [ShowcaseController::class, 'update']);
$router->post('/s/{slug}/delete',  [ShowcaseController::class, 'destroy']);
$router->post('/s/{slug}/media/delete', [ShowcaseController::class, 'deleteMedia']);

// تعاملات
$router->post('/s/{slug}/upvote',   [InteractionController::class, 'upvote']);
$router->post('/s/{slug}/bookmark', [InteractionController::class, 'bookmark']);
$router->post('/s/{slug}/comment',  [InteractionController::class, 'comment']);
$router->post('/comment/{id}/delete',[InteractionController::class, 'deleteComment']);

// گزارش محتوا
$router->post('/report', [ReportController::class, 'submit']);

// پروفایل عمومی — آخرین چون الگوی /@ عام است
$router->get('/@{username}', [ProfileController::class, 'show']);

// چرخهٔ فروش (فاز ۴)
$router->get('/checkout',           [CheckoutController::class, 'start']);
$router->post('/checkout',          [CheckoutController::class, 'place']);
$router->get('/payment/callback',   [PaymentController::class, 'callback']);
$router->get('/checkout/success',   [PaymentController::class, 'success']);
$router->get('/checkout/failed',    [PaymentController::class, 'failed']);
$router->get('/download/{token}',   [DownloadController::class, 'file']);
$router->get('/order/track',        [OrderTrackController::class, 'form']);
$router->post('/order/track',       [OrderTrackController::class, 'track']);

// ---- ادمین — احراز هویت ----
$router->get('/admin/login',  [AdminAuthController::class, 'showLogin']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->post('/admin/logout',[AdminAuthController::class, 'logout']);
$router->get('/admin',        [AdminDashboardController::class, 'index']);

// ---- ادمین — مدیریت (فاز ۳) ----
// محصولات
$router->get('/admin/products',                [AdminProductController::class, 'index']);
$router->get('/admin/products/create',         [AdminProductController::class, 'create']);
$router->post('/admin/products/store',         [AdminProductController::class, 'store']);
$router->get('/admin/products/{id}/edit',      [AdminProductController::class, 'edit']);
$router->post('/admin/products/{id}/update',   [AdminProductController::class, 'update']);
$router->post('/admin/products/{id}/delete',   [AdminProductController::class, 'destroy']);
$router->post('/admin/products/{id}/publish',   [AdminProductController::class, 'publish']);
$router->post('/admin/products/{id}/unpublish', [AdminProductController::class, 'unpublish']);
$router->post('/admin/products/{id}/upload',   [AdminProductController::class, 'upload']);
$router->post('/admin/products/{id}/evaluation',[AdminProductController::class, 'saveEvaluation']);

// فروشنده‌ها
$router->get('/admin/sellers',              [AdminSellerController::class, 'index']);
$router->get('/admin/sellers/create',       [AdminSellerController::class, 'create']);
$router->post('/admin/sellers/store',       [AdminSellerController::class, 'store']);
$router->get('/admin/sellers/{id}/edit',    [AdminSellerController::class, 'edit']);
$router->post('/admin/sellers/{id}/update', [AdminSellerController::class, 'update']);

// سفارش‌ها
$router->get('/admin/orders',            [AdminOrderController::class, 'index']);
$router->get('/admin/orders/{id}',       [AdminOrderController::class, 'show']);
$router->post('/admin/orders/{id}/status',[AdminOrderController::class, 'updateStatus']);

// برداشت‌ها (پرامپت #۶)
$router->get('/admin/withdrawals',              [AdminWithdrawalController::class, 'index']);
$router->post('/admin/withdrawals/{id}/approve',[AdminWithdrawalController::class, 'approve']);
$router->post('/admin/withdrawals/{id}/paid',   [AdminWithdrawalController::class, 'paid']);
$router->post('/admin/withdrawals/{id}/reject', [AdminWithdrawalController::class, 'reject']);

// فروشگاه اکانت (پرامپت #۷)
$router->get('/admin/store',              [AdminStoreController::class, 'index']);
$router->get('/admin/store/create',       [AdminStoreController::class, 'create']);
$router->post('/admin/store/store',       [AdminStoreController::class, 'store']);
$router->get('/admin/store/{id}/edit',    [AdminStoreController::class, 'edit']);
$router->post('/admin/store/{id}/update', [AdminStoreController::class, 'update']);
$router->post('/admin/store/{id}/codes',  [AdminStoreController::class, 'addCodes']);

// سیستم‌یاب
$router->get('/admin/needs',                [AdminNeedController::class, 'index']);
$router->get('/admin/needs/{id}',           [AdminNeedController::class, 'show']);
$router->post('/admin/needs/{id}/status',   [AdminNeedController::class, 'updateStatus']);
$router->post('/admin/needs/{id}/proposal', [AdminNeedController::class, 'updateProposal']);
$router->post('/admin/needs/{id}/approve',  [AdminNeedController::class, 'approve']);   // پرامپت #۹
$router->post('/admin/needs/{id}/reject',   [AdminNeedController::class, 'reject']);    // پرامپت #۹

// لیدها
$router->get('/admin/leads',             [AdminLeadController::class, 'index']);
$router->post('/admin/leads/{id}/update',[AdminLeadController::class, 'update']);

// نظرات
$router->get('/admin/reviews',             [AdminReviewController::class, 'index']);
$router->post('/admin/reviews/{id}/update',[AdminReviewController::class, 'update']);

// تیکت‌ها
$router->get('/admin/tickets',            [AdminTicketController::class, 'index']);
$router->get('/admin/tickets/{id}',       [AdminTicketController::class, 'show']);
$router->post('/admin/tickets/{id}/reply',[AdminTicketController::class, 'reply']);
$router->post('/admin/tickets/{id}/close',[AdminTicketController::class, 'close']);

// صفحات CMS (پرامپت #۴)
$router->get('/admin/pages',              [AdminPageController::class, 'index']);
$router->get('/admin/pages/create',       [AdminPageController::class, 'create']);
$router->post('/admin/pages/store',       [AdminPageController::class, 'store']);
$router->get('/admin/pages/{id}/edit',    [AdminPageController::class, 'edit']);
$router->post('/admin/pages/{id}/update', [AdminPageController::class, 'update']);
$router->post('/admin/pages/{id}/delete', [AdminPageController::class, 'destroy']);

// تازه‌ها (پرامپت #۱۲)
$router->get('/admin/news',              [AdminNewsController::class, 'index']);
$router->get('/admin/news/create',       [AdminNewsController::class, 'create']);
$router->post('/admin/news/store',       [AdminNewsController::class, 'store']);
$router->get('/admin/news/{id}/edit',    [AdminNewsController::class, 'edit']);
$router->post('/admin/news/{id}/update', [AdminNewsController::class, 'update']);
$router->post('/admin/news/{id}/delete', [AdminNewsController::class, 'destroy']);

// گزارش‌های محتوای کامیونیتی (فاز ۱)
$router->get('/admin/reports',                [AdminReportController::class, 'index']);
$router->post('/admin/reports/{id}/resolve',  [AdminReportController::class, 'resolve']);
$router->post('/admin/reports/{id}/dismiss',  [AdminReportController::class, 'dismiss']);

// تنظیمات
$router->get('/admin/settings',  [AdminSettingsController::class, 'index']);
$router->post('/admin/settings', [AdminSettingsController::class, 'update']);

/*
 * مسیرهای فازهای بعد:
 *   $router->get('/download/{token}', [DownloadController::class, 'file']);   // فاز ۴
 */

/* ---- اجرا ---- */
try {
    $router->dispatch();
} catch (Throwable $e) {
    error_log('[APP] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (config('app_debug')) {
        http_response_code(500);
        echo '<pre style="direction:ltr">' . e($e) . '</pre>';
    } else {
        abort(500);
    }
}
