<?php
/**
 * NeedController (admin) — مدیریت نیازهای سیستم‌یاب و پیشنهادها.
 */
final class AdminNeedController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', '')];
        $this->admin('needs/index', [
            'title'        => 'مدیریت سیستم‌یاب',
            'admin_active' => 'needs',
            'needs'        => Need::adminListing($f),
            'filters'      => $f,
        ]);
    }

    public function show(array $params): void
    {
        $need = Need::findById((int) ($params['id'] ?? 0));
        if (!$need) {
            abort(404);
        }
        $this->admin('needs/show', [
            'title'        => 'نیاز: ' . e($need['title']),
            'admin_active' => 'needs',
            'need'         => $need,
            'proposals'    => NeedProposal::forNeed((int) $need['id']),
        ]);
    }

    public function updateStatus(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        Need::setStatus($id, (string) post('status', ''));
        flash('admin_ok', 'وضعیت نیاز به‌روزرسانی شد.');
        redirect('/admin/needs/' . $id);
    }

    public function updateProposal(array $params): void
    {
        $this->requirePost();
        $needId = (int) ($params['id'] ?? 0);
        NeedProposal::setStatus((int) post('proposal_id', 0), (string) post('status', ''));
        flash('admin_ok', 'وضعیت پیشنهاد به‌روزرسانی شد.');
        redirect('/admin/needs/' . $needId);
    }

    /** تأیید نیاز در انتظار: pending → open (انتشار عمومی) — پرامپت #۹ */
    public function approve(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        Need::approve($id);
        flash('admin_ok', 'نیاز تأیید و در سیستم‌یاب منتشر شد.');
        redirect($this->backTo());
    }

    /** رد نیاز در انتظار: pending → rejected */
    public function reject(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        Need::reject($id);
        flash('admin_ok', 'نیاز رد شد.');
        redirect($this->backTo());
    }

    /** بازگشت به فهرست (با حفظ فیلتر) یا صفحهٔ نیاز */
    private function backTo(): string
    {
        $back = (string) post('back', '');
        return $back !== '' && str_starts_with($back, '/admin/needs') ? $back : '/admin/needs';
    }
}
