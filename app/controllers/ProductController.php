<?php
/**
 * ProductController — لیست/فیلتر محصولات، صفحهٔ محصول، پرسش از فروشنده.
 */
final class ProductController extends Controller
{
    /** لیست محصولات با فیلتر امن روی GET */
    public function index(): void
    {
        $eval    = (array) get('eval', []);
        $license = (array) get('license', []);
        $hosting = (array) get('hosting', []);

        $filters = [
            'category'   => trim((string) get('cat', '')),
            'q'          => trim((string) get('q', '')),
            'max_price'  => get('max_price', ''),
            'eval'       => array_map('strval', $eval),
            'license'    => array_map('strval', $license),
            'hosting'    => array_map('strval', $hosting),
            'no_install' => (bool) get('no_install', false),
            'min_rating' => get('min_rating', ''),
            'sort'       => (string) get('sort', 'popular'),
            'page'       => (int) get('page', 1),
        ];

        $result = Product::filter($filters);

        $this->view('products/list', [
            'title'      => 'محصولات — اینوتیکا',
            'nav_active' => 'products',
            'categories' => Category::allSorted(),
            'licenses'   => License::allSorted(),
            'filters'    => $filters,
            'result'     => $result,
        ]);
    }

    /** صفحهٔ محصول */
    public function show(array $params): void
    {
        $slug    = (string) ($params['slug'] ?? '');
        $product = Product::findPublishedBySlug($slug);
        if (!$product) {
            abort(404);
        }

        $pid       = (int) $product['id'];
        $images    = ProductImage::forProduct($pid);
        $licenses  = License::forProduct($pid);
        $evalRep   = EvaluationReport::forProduct($pid);
        $reviews   = Review::approvedForProduct($pid);
        $features  = $this->jsonList($product['features'] ?? null);
        $techReq   = $this->jsonList($product['tech_requirements'] ?? null);

        $this->view('products/show', [
            'title'      => e($product['title']) . ' — اینوتیکا',
            'nav_active' => 'products',
            'p'          => $product,
            'images'     => $images,
            'licenses'   => $licenses,
            'eval'       => $evalRep,
            'reviews'    => $reviews,
            'features'   => $features,
            'techReq'    => $techReq,
            'packages'   => $this->packages($product),
        ]);
    }

    /** ثبت «پرسش از فروشنده» به‌صورت تیکت */
    public function askSeller(array $params): void
    {
        $this->requirePost();
        $slug    = (string) ($params['slug'] ?? '');
        $product = Product::findPublishedBySlug($slug);
        if (!$product) {
            abort(404);
        }

        if (!RateLimiter::attempt('ask_seller')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/product/' . rawurlencode($slug) . '#ask');
        }

        $name   = trim((string) post('name', ''));
        $mobile = trim((string) post('mobile', ''));
        $body   = trim((string) post('body', ''));

        if (!valid_name($name) || !valid_mobile($mobile) || mb_strlen($body) < 5) {
            flash('error', 'نام، موبایل و متن سؤال (حداقل ۵ نویسه) را کامل وارد کنید.');
            redirect('/product/' . rawurlencode($slug) . '#ask');
        }

        Ticket::createProductQuestion([
            'product_id' => (int) $product['id'],
            'seller_id'  => (int) $product['seller_id'],
            'subject'    => 'پرسش دربارهٔ ' . $product['title'],
            'name'       => $name,
            'mobile'     => $mobile,
            'body'       => $body,
        ]);

        flash('ask_ok', '1');
        redirect('/product/' . rawurlencode($slug) . '#ask');
    }

    /** سه بستهٔ خرید بر اساس قیمت‌های سه‌سطحی محصول */
    private function packages(array $p): array
    {
        $out = [[
            'key' => 'file', 'label' => 'فقط فایل', 'price' => (int) $p['price_file'],
            'desc' => 'دانلود بستهٔ نصبی و مستندات راه‌اندازی', 'prefix' => '',
        ]];
        if (!empty($p['price_install'])) {
            $out[] = [
                'key' => 'install', 'label' => 'فایل + نصب', 'price' => (int) $p['price_install'],
                'desc' => 'نصب و راه‌اندازی روی سرور شما توسط تیم فنی', 'prefix' => '',
            ];
        }
        if (!empty($p['price_custom'])) {
            $out[] = [
                'key' => 'custom', 'label' => 'فایل + نصب + شخصی‌سازی', 'price' => (int) $p['price_custom'],
                'desc' => 'شخصی‌سازی امکانات طبق نیاز کسب‌وکار شما', 'prefix' => 'از ',
            ];
        }
        return $out;
    }

    private function jsonList($val): array
    {
        if (is_array($val)) {
            return $val;
        }
        if (is_string($val) && $val !== '') {
            $d = json_decode($val, true);
            return is_array($d) ? $d : [];
        }
        return [];
    }
}
