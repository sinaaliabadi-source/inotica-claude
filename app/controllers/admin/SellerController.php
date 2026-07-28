<?php
/**
 * SellerController (admin) — مدیریت فروشنده‌ها.
 */
final class AdminSellerController extends AdminBaseController
{
    public function index(): void
    {
        $this->admin('sellers/index', [
            'title'        => 'مدیریت فروشنده‌ها',
            'admin_active' => 'sellers',
            'sellers'      => Seller::adminListing(),
        ]);
    }

    public function create(): void { $this->form(null); }

    public function edit(array $params): void
    {
        $seller = Seller::find((int) ($params['id'] ?? 0));
        if (!$seller) {
            abort(404);
        }
        $this->form($seller);
    }

    private function form(?array $seller): void
    {
        $this->admin('sellers/form', [
            'title'        => $seller ? 'ویرایش فروشنده' : 'فروشندهٔ جدید',
            'admin_active' => 'sellers',
            'seller'       => $seller,
            'badges'       => $seller ? (json_decode((string) $seller['badges'], true) ?: []) : [],
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $d = $this->collect(0);
        $pass = (string) post('password', '');
        $d['password_hash'] = $pass !== '' ? password_hash($pass, PASSWORD_DEFAULT) : null;
        $d['email'] = trim((string) post('email', ''));
        $d['mobile'] = trim((string) post('mobile', ''));
        Seller::createWithUser($d);
        flash('admin_ok', 'فروشنده ساخته شد.');
        redirect('/admin/sellers');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Seller::find($id)) {
            abort(404);
        }
        Seller::updateSeller($id, $this->collect($id));
        flash('admin_ok', 'فروشنده به‌روزرسانی شد.');
        redirect('/admin/sellers/' . $id . '/edit');
    }

    private function collect(int $id): array
    {
        $name = trim((string) post('display_name', ''));
        if (mb_strlen($name) < 2) {
            flash('admin_err', 'نام فروشنده لازم است.');
            redirect($id ? '/admin/sellers/' . $id . '/edit' : '/admin/sellers/create');
        }
        $slug = slugify((string) (post('slug', '') ?: $name)) ?: 'seller';
        while (Seller::slugExists($slug, $id)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }
        $badges = array_values(array_filter(array_map('trim', explode("\n", (string) post('badges', '')))));
        $status = in_array(post('status'), array_keys(Seller::STATUS_LABELS), true) ? post('status') : 'pending';

        return [
            'display_name'      => $name,
            'slug'              => $slug,
            'bio'               => trim((string) post('bio', '')) ?: null,
            'member_since_year' => ($y = (int) post('member_since_year', 0)) > 0 ? $y : null,
            'avg_response_hours'=> ($h = (int) post('avg_response_hours', 0)) > 0 ? $h : null,
            'sales_count'       => max(0, (int) post('sales_count', 0)),
            'rating'            => min(5, max(0, (float) post('rating', 0))),
            'resolve_rate'      => min(100, max(0, (int) post('resolve_rate', 0))),
            'badges'            => $badges ? json_encode($badges, JSON_UNESCAPED_UNICODE) : null,
            'status'            => $status,
        ];
    }
}
