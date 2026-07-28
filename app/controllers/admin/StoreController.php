<?php
/**
 * StoreController (admin) — مدیریت آیتم‌های فروشگاه اکانت + موجودی کدهای تحویل (پرامپت #۷).
 * فقط ادمین آیتم می‌سازد و موجودی/قیمت را مدیریت می‌کند.
 */
final class AdminStoreController extends AdminBaseController
{
    public function index(): void
    {
        $this->admin('store/index', [
            'title'        => 'فروشگاه اکانت',
            'admin_active' => 'store',
            'items'        => StoreItem::adminListing(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(array $params): void
    {
        $item = StoreItem::findById((int) ($params['id'] ?? 0));
        if (!$item) {
            abort(404);
        }
        $this->form($item);
    }

    private function form(?array $item): void
    {
        $this->admin('store/form', [
            'title'        => $item ? 'ویرایش آیتم فروشگاه' : 'آیتم جدید فروشگاه',
            'admin_active' => 'store',
            'item'         => $item,
            'codes'        => $item ? StoreItem::codes((int) $item['id']) : [],
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $d = $this->collect(0);
        $id = StoreItem::insertItem($d);
        flash('admin_ok', 'آیتم فروشگاه ساخته شد. اکنون کدهای تحویل را اضافه کنید.');
        redirect('/admin/store/' . $id . '/edit');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!StoreItem::findById($id)) {
            abort(404);
        }
        StoreItem::updateItem($id, $this->collect($id));
        flash('admin_ok', 'آیتم فروشگاه به‌روزرسانی شد.');
        redirect('/admin/store/' . $id . '/edit');
    }

    /** افزودن کدهای تحویل (هر خط یک اکانت/کد) */
    public function addCodes(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!StoreItem::findById($id)) {
            abort(404);
        }
        $payloads = array_filter(array_map('trim', explode("\n", (string) post('codes', ''))));
        $n = StoreItem::addCodes($id, $payloads);
        flash('admin_ok', $n > 0 ? ($n . ' کد تحویل افزوده شد.') : 'کدی افزوده نشد.');
        redirect('/admin/store/' . $id . '/edit');
    }

    private function collect(int $id): array
    {
        $title = trim((string) post('title', ''));
        if (mb_strlen($title) < 2) {
            flash('admin_err', 'عنوان آیتم لازم است.');
            redirect($id ? '/admin/store/' . $id . '/edit' : '/admin/store/create');
        }

        $slug = trim((string) post('slug', ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if ($slug === '') {
            $slug = 'item';
        }
        while (StoreItem::slugExists($slug, $id)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }

        $status = in_array(post('status'), ['active', 'hidden'], true) ? (string) post('status') : 'active';
        $int = fn($k) => max(0, (int) digits_only((string) post($k, '0')));

        return [
            'title'          => $title,
            'slug'           => $slug,
            'provider'       => trim((string) post('provider', '')) ?: null,
            'description'    => trim((string) post('description', '')) ?: null,
            'original_price' => $int('original_price'),
            'seller_price'   => $int('seller_price'),
            'status'         => $status,
        ];
    }
}
