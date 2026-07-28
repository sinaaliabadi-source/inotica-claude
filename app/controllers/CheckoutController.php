<?php
/**
 * CheckoutController — ثبت سفارش بدون ثبت‌نام + شروع پرداخت زرین‌پال.
 */
final class CheckoutController extends Controller
{
    private const PACKAGES = ['file', 'install', 'custom'];

    /** فرم ثبت سفارش */
    public function start(): void
    {
        $slug    = trim((string) get('product', ''));
        $product = $slug !== '' ? Product::findPublishedBySlug($slug) : null;
        if (!$product) {
            abort(404);
        }

        $this->view('checkout/form', [
            'title'      => 'ثبت سفارش — ' . e($product['title']),
            'nav_active' => 'products',
            'p'          => $product,
            'packages'   => $this->packageList($product),
            'licenses'   => License::forProduct((int) $product['id']),
            'sel'        => [
                'package' => in_array(get('package'), self::PACKAGES, true) ? get('package') : 'file',
                'license' => (string) get('license', ''),
            ],
        ]);
    }

    /** ثبت سفارش و هدایت به درگاه */
    public function place(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('checkout')) {
            flash('error', 'تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/products');
        }

        $slug    = trim((string) post('product', ''));
        $product = $slug !== '' ? Product::findPublishedBySlug($slug) : null;
        if (!$product) {
            abort(404);
        }
        $backUrl = '/checkout?product=' . rawurlencode($slug);

        $name   = trim((string) post('buyer_name', ''));
        $mobile = trim((string) post('buyer_mobile', ''));
        $email  = trim((string) post('buyer_email', ''));

        if (!valid_name($name) || !valid_mobile($mobile) || !valid_email($email)) {
            flash('error', 'نام، موبایل معتبر (۰۹...) و ایمیل صحیح لازم است.');
            set_old(['buyer_name' => $name, 'buyer_mobile' => $mobile, 'buyer_email' => $email]);
            redirect($backUrl);
        }

        // قیمت را سمت سرور از خود محصول محاسبه می‌کنیم (به ورودی کاربر اعتماد نمی‌کنیم)
        $package = in_array(post('package'), self::PACKAGES, true) ? post('package') : 'file';
        $price   = $this->priceFor($product, $package);
        if ($price === null) {
            flash('error', 'این بستهٔ خرید برای محصول موجود نیست.');
            redirect($backUrl);
        }

        // لایسنس انتخابی باید از لایسنس‌های ارائه‌شدهٔ محصول باشد
        $licenseCode = (string) post('license', '');
        $licenseId   = null;
        foreach (License::forProduct((int) $product['id']) as $lic) {
            if ($lic['code'] === $licenseCode) {
                $licenseId = (int) $lic['id'];
                break;
            }
        }

        $order = Order::createSingle(
            ['buyer_name' => $name, 'buyer_mobile' => $mobile, 'buyer_email' => $email ?: null],
            [
                'product_id'    => (int) $product['id'],
                'seller_id'     => (int) $product['seller_id'],
                'license_id'    => $licenseId,
                'product_title' => $product['title'],
                'license_code'  => $licenseId ? $licenseCode : null,
                'package_type'  => $package,
                'unit_price'    => $price,
            ]
        );

        $callback = (string) (Setting::get('zarinpal_callback_url') ?: base_url('/payment/callback'));
        $res = Zarinpal::request(
            $price,
            'خرید «' . $product['title'] . '» از اینوتیکا',
            $callback,
            ['mobile' => $mobile, 'email' => $email]
        );

        if (!$res['ok']) {
            flash('error', $res['error'] ?? 'اتصال به درگاه پرداخت ناموفق بود.');
            redirect($backUrl);
        }

        Payment::create([
            'order_id'   => $order['id'],
            'amount'     => $price,
            'authority'  => $res['authority'],
            'is_sandbox' => $res['sandbox'],
        ]);

        redirect($res['start_url']);
    }

    private function packageList(array $p): array
    {
        $out = [['key' => 'file', 'label' => 'فقط فایل', 'price' => (int) $p['price_file'], 'prefix' => '']];
        if (!empty($p['price_install'])) {
            $out[] = ['key' => 'install', 'label' => 'فایل + نصب', 'price' => (int) $p['price_install'], 'prefix' => ''];
        }
        if (!empty($p['price_custom'])) {
            $out[] = ['key' => 'custom', 'label' => 'فایل + نصب + شخصی‌سازی', 'price' => (int) $p['price_custom'], 'prefix' => 'از '];
        }
        return $out;
    }

    private function priceFor(array $p, string $package): ?int
    {
        return match ($package) {
            'file'    => (int) $p['price_file'],
            'install' => !empty($p['price_install']) ? (int) $p['price_install'] : null,
            'custom'  => !empty($p['price_custom']) ? (int) $p['price_custom'] : null,
            default   => null,
        };
    }
}
