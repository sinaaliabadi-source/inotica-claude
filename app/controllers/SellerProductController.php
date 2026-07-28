<?php
/**
 * SellerProductController — مدیریت محصولات خود فروشنده (پرامپت #۲).
 * امنیت داده: هر محصول با p.seller_id = فروشندهٔ جاری محدود می‌شود؛ محصول دیگری → 404.
 * انتشار در اختیار ادمین است: فروشنده فقط می‌تواند «پیش‌نویس» یا «ارسال برای بررسی (pending)» بگذارد.
 */
final class SellerProductController extends SellerBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureActive();   // فروشندهٔ در انتظار تأیید نمی‌تواند محصول مدیریت کند
    }

    public function index(): void
    {
        $f = ['status' => (string) get('status', '')];
        $this->seller('products/index', [
            'title'         => 'محصولات من',
            'seller_active' => 'products',
            'products'      => Product::sellerListing($this->sellerId(), $f),
            'filters'       => $f,
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(array $params): void
    {
        $product = $this->ownedOr404((int) ($params['id'] ?? 0));
        $this->form($product);
    }

    private function form(?array $product): void
    {
        $this->seller('products/form', [
            'title'         => $product ? 'ویرایش محصول' : 'محصول جدید',
            'seller_active' => 'products',
            'product'       => $product,
            'categories'    => Category::allSorted(),
            'licenses'      => License::allSorted(),
            'selLicenses'   => $product ? Product::licenseIds((int) $product['id']) : [],
            'files'         => $product ? ProductFile::forProduct((int) $product['id']) : [],
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $data = $this->collect(null);
        $id = Product::insertProduct($data['fields']);
        Product::syncLicenses($id, $data['licenses']);
        flash('seller_ok', 'محصول ساخته شد. برای انتشار عمومی، آن را «ارسال برای بررسی» کنید تا ادمین تأیید کند.');
        redirect('/seller/products/' . $id . '/edit');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $product = $this->ownedOr404((int) ($params['id'] ?? 0));
        $data = $this->collect($product);
        Product::updateProduct((int) $product['id'], $data['fields']);
        Product::syncLicenses((int) $product['id'], $data['licenses']);
        flash('seller_ok', 'محصول به‌روزرسانی شد.');
        redirect('/seller/products/' . $product['id'] . '/edit');
    }

    /** آپلود فایل قابل دانلود محصول (به storage خارج از webroot) */
    public function upload(array $params): void
    {
        $this->requirePost();
        $product = $this->ownedOr404((int) ($params['id'] ?? 0));
        try {
            $meta = Uploader::saveProductFile('product_file');
            $fileId = ProductFile::create([
                'product_id'    => (int) $product['id'],
                'original_name' => $meta['original_name'],
                'stored_name'   => $meta['stored_name'],
                'storage_path'  => $meta['storage_path'],
                'ext'           => $meta['ext'],
                'mime'          => $meta['mime'],
                'size_bytes'    => $meta['size_bytes'],
                'checksum'      => $meta['checksum'],
            ]);
            ProductFile::deactivateOthers((int) $product['id'], $fileId);
            flash('seller_ok', 'فایل محصول آپلود شد.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/seller/products/' . $product['id'] . '/edit');
    }

    /** محصول متعلق به فروشندهٔ جاری یا 404 */
    private function ownedOr404(int $id): array
    {
        $product = Product::findByIdForSeller($id, $this->sellerId());
        if (!$product) {
            abort(404);
        }
        return $product;
    }

    /**
     * جمع‌آوری فیلدهای فرم محصول با محدودیت‌های نقش فروشنده.
     * @param array|null $existing  محصول موجود هنگام ویرایش (برای حفظ فیلدهای ادمینی)
     */
    private function collect(?array $existing): array
    {
        $id = $existing ? (int) $existing['id'] : 0;

        $title = trim((string) post('title', ''));
        if (mb_strlen($title) < 2) {
            flash('error', 'عنوان محصول لازم است.');
            redirect($id ? '/seller/products/' . $id . '/edit' : '/seller/products/create');
        }

        $categoryId = (int) post('category_id', 0);
        if ($categoryId <= 0) {
            flash('error', 'دستهٔ محصول را انتخاب کنید.');
            redirect($id ? '/seller/products/' . $id . '/edit' : '/seller/products/create');
        }

        $slug = trim((string) post('slug', ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if ($slug === '') {
            $slug = 'product';
        }
        while (Product::slugExists($slug, $id)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }

        // وضعیت انتشار: فروشنده فقط draft یا pending می‌گذارد.
        // اگر محصول قبلاً توسط ادمین published/rejected شده باشد، فروشنده آن را تغییر نمی‌دهد.
        $requested = in_array(post('status'), ['draft', 'pending'], true) ? (string) post('status') : 'draft';
        if ($existing && in_array($existing['status'], ['published', 'rejected'], true)) {
            $status      = $existing['status'];
            $publishedAt = $existing['published_at'];
        } else {
            $status      = $requested;
            $publishedAt = null;   // فروشنده نمی‌تواند منتشر کند؛ published_at را ادمین می‌گذارد
        }

        // سطح ارزیابی در اختیار ادمین است؛ فروشنده آن را تغییر نمی‌دهد.
        $eval = $existing ? (string) $existing['eval_level'] : 'unverified';
        $host = in_array(post('hosting'), ['cloud', 'self_hosted'], true) ? (string) post('hosting') : 'cloud';

        $intOrNull = fn($k) => ($v = (int) preg_replace('/\D+/', '', (string) post($k, ''))) > 0 ? $v : null;
        $features = array_values(array_filter(array_map('trim', explode("\n", (string) post('features', '')))));
        $techReq  = array_values(array_filter(array_map('trim', explode("\n", (string) post('tech_requirements', '')))));

        $fields = [
            'seller_id'         => $this->sellerId(),   // همیشه فروشندهٔ جاری — قابل جعل نیست
            'category_id'       => $categoryId,
            'title'             => $title,
            'slug'              => $slug,
            'tagline'           => trim((string) post('tagline', '')),
            'description'       => trim((string) post('description', '')),
            'price_file'        => max(0, (int) preg_replace('/\D+/', '', (string) post('price_file', '0'))),
            'price_install'     => $intOrNull('price_install'),
            'price_custom'      => $intOrNull('price_custom'),
            'eval_level'        => $eval,
            'hosting'           => $host,
            'install_required'  => post('install_required') ? 1 : 0,
            'demo_url'          => safe_http_url((string) post('demo_url', '')),
            'tech_stack'        => trim((string) post('tech_stack', '')) ?: null,
            'tech_db'           => trim((string) post('tech_db', '')) ?: null,
            'tech_server'       => trim((string) post('tech_server', '')) ?: null,
            'tech_requirements' => $techReq ? json_encode($techReq, JSON_UNESCAPED_UNICODE) : null,
            'features'          => $features ? json_encode($features, JSON_UNESCAPED_UNICODE) : null,
            'status'            => $status,
            'published_at'      => $publishedAt,
        ];

        $licenses = array_map('intval', (array) post('licenses', []));
        return ['fields' => $fields, 'licenses' => $licenses];
    }
}
