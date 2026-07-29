<?php
/**
 * ShowcaseController (admin) — تأیید/رد شوکیس‌های ثبت‌شده توسط کاربران.
 */
final class AdminShowcaseController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', '')];
        $this->admin('showcases/index', [
            'title'        => 'مدیریت شوکیس‌ها',
            'admin_active' => 'showcases',
            'showcases'    => Showcase::adminListing($f),
            'filters'      => $f,
        ]);
    }

    /** تأیید شوکیس در انتظار: pending → published */
    public function approve(array $params): void
    {
        $this->requirePost();
        Showcase::approve((int) ($params['id'] ?? 0));
        flash('admin_ok', 'شوکیس تأیید و منتشر شد.');
        redirect($this->backTo());
    }

    /** رد شوکیس در انتظار: pending → rejected */
    public function reject(array $params): void
    {
        $this->requirePost();
        Showcase::reject((int) ($params['id'] ?? 0));
        flash('admin_ok', 'شوکیس رد شد.');
        redirect($this->backTo());
    }

    private function backTo(): string
    {
        $back = (string) post('back', '');
        return $back !== '' && str_starts_with($back, '/admin/showcases') ? $back : '/admin/showcases';
    }
}
