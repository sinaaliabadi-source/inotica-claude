<?php
/**
 * ProductController (admin) — CRUD محصول + آپلود فایل + گزارش ارزیابی + انتشار.
 */
final class AdminProductController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', ''), 'q' => trim((string) get('q', ''))];
        $this->admin('products/index', [
            'title'        => 'مدیریت محصولات',
            'admin_active' => 'products',
            'products'     => Product::adminListing($f),
            'filters'      => $f,
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(array $params): void
    {
        $product = Product::findByIdFull((int) ($params['id'] ?? 0));
        if (!$product) {
            abort(404);
        }
        $this->form($product);
    }

    private function form(?array $product): void
    {
        $this->admin('products/form', [
            'title'        => $product ? 'ویرایش محصول' : 'محصول جدید',
            'admin_active' => 'products',
            'product'      => $product,
            'categories'   => Category::allSorted(),
            'sellers'      => Seller::adminListing(),
            'licenses'     => License::allSorted(),
            'selLicenses'  => $product ? Product::licenseIds((int) $product['id']) : [],
            'evalReport'   => $product ? EvaluationReport::forProduct((int) $product['id']) : null,
            'files'        => $product ? ProductFile::forProduct((int) $product['id']) : [],
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $data = $this->collect(0);
        $id = Product::insertProduct($data['fields']);
        Product::syncLicenses($id, $data['licenses']);
        flash('admin_ok', 'محصول ساخته شد.');
        redirect('/admin/products/' . $id . '/edit');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Product::findByIdFull($id)) {
            abort(404);
        }
        $data = $this->collect($id);
        Product::updateProduct($id, $data['fields']);
        Product::syncLicenses($id, $data['licenses']);
        flash('admin_ok', 'محصول به‌روزرسانی شد.');
        redirect('/admin/products/' . $id . '/edit');
    }

    public function destroy(array $params): void
    {
        $this->requirePost();
        Product::deleteById((int) ($params['id'] ?? 0));
        flash('admin_ok', 'محصول حذف شد.');
        redirect('/admin/products');
    }

    /** انتشار سریع محصول (تأیید نهایی) — وضعیت را published و در صورت نبود، published_at را ست می‌کند */
    public function publish(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Product::findByIdFull($id)) {
            abort(404);
        }
        Product::setStatus($id, 'published');
        flash('admin_ok', 'محصول منتشر شد و در صفحهٔ محصولات نمایش داده می‌شود.');
        redirect('/admin/products');
    }

    /** لغو انتشار (بازگشت به پیش‌نویس) */
    public function unpublish(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Product::findByIdFull($id)) {
            abort(404);
        }
        Product::setStatus($id, 'draft');
        flash('admin_ok', 'انتشار محصول لغو شد.');
        redirect('/admin/products');
    }

    /** آپلود فایل محصول به storage */
    public function upload(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Product::findByIdFull($id)) {
            abort(404);
        }
        try {
            $meta = Uploader::saveProductFile('product_file');
            $fileId = ProductFile::create([
                'product_id'    => $id,
                'original_name' => $meta['original_name'],
                'stored_name'   => $meta['stored_name'],
                'storage_path'  => $meta['storage_path'],
                'ext'           => $meta['ext'],
                'mime'          => $meta['mime'],
                'size_bytes'    => $meta['size_bytes'],
                'checksum'      => $meta['checksum'],
            ]);
            ProductFile::deactivateOthers($id, $fileId);
            flash('admin_ok', 'فایل محصول آپلود شد.');
        } catch (\RuntimeException $e) {
            flash('admin_err', $e->getMessage());
        }
        redirect('/admin/products/' . $id . '/edit');
    }

    /** ثبت/به‌روزرسانی گزارش ارزیابی + سطح ارزیابی محصول */
    public function saveEvaluation(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Product::findByIdFull($id)) {
            abort(404);
        }
        $st = fn($k) => in_array(post($k), ['pending', 'passed', 'failed'], true) ? post($k) : 'pending';
        $level = in_array(post('overall_level'), ['unverified', 'tested', 'audited'], true) ? post('overall_level') : 'unverified';

        EvaluationReport::upsert($id, [
            'security_status' => $st('security_status'), 'security_note' => trim((string) post('security_note', '')),
            'install_status'  => $st('install_status'),  'install_note'  => trim((string) post('install_note', '')),
            'db_status'       => $st('db_status'),       'db_note'       => trim((string) post('db_note', '')),
            'docs_status'     => $st('docs_status'),     'docs_note'     => trim((string) post('docs_note', '')),
            'overall_level'   => $level,
        ], Auth::id());

        // همگام‌سازی سطح ارزیابی محصول
        Database::run('UPDATE products SET eval_level = ? WHERE id = ?', [$level, $id]);
        flash('admin_ok', 'گزارش ارزیابی ثبت شد.');
        redirect('/admin/products/' . $id . '/edit');
    }

    /** جمع‌آوری و اعتبارسنجی فیلدهای فرم محصول */
    private function collect(int $id): array
    {
        $title = trim((string) post('title', ''));
        if (mb_strlen($title) < 2) {
            flash('admin_err', 'عنوان محصول لازم است.');
            redirect($id ? '/admin/products/' . $id . '/edit' : '/admin/products/create');
        }

        $slug = trim((string) post('slug', ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if ($slug === '') {
            $slug = 'product';
        }
        while (Product::slugExists($slug, $id)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }

        $status = in_array(post('status'), array_keys(Product::STATUS_LABELS), true) ? post('status') : 'draft';
        $eval   = in_array(post('eval_level'), ['unverified', 'tested', 'audited'], true) ? post('eval_level') : 'unverified';
        $host   = in_array(post('hosting'), ['cloud', 'self_hosted'], true) ? post('hosting') : 'cloud';

        $intOrNull = fn($k) => ($v = (int) preg_replace('/\D+/', '', (string) post($k, ''))) > 0 ? $v : null;
        $features = array_values(array_filter(array_map('trim', explode("\n", (string) post('features', '')))));
        $techReq  = array_values(array_filter(array_map('trim', explode("\n", (string) post('tech_requirements', '')))));

        $publishedAt = ($status === 'published') ? date('Y-m-d H:i:s') : null;

        $fields = [
            'seller_id'         => (int) post('seller_id', 0),
            'category_id'       => (int) post('category_id', 0),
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
