<?php
/**
 * LeadController (admin) — مدیریت لیدها (مشاوره + فروشنده‌شو) با وضعیت پیگیری.
 */
final class AdminLeadController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['type' => (string) get('type', ''), 'status' => (string) get('status', '')];
        $this->admin('leads/index', [
            'title'        => 'مدیریت لیدها',
            'admin_active' => 'leads',
            'leads'        => Lead::listing($f),
            'filters'      => $f,
        ]);
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        $note = trim((string) post('admin_note', ''));
        Lead::setStatus($id, (string) post('status', ''), $note);
        flash('admin_ok', 'لید به‌روزرسانی شد.');
        redirect('/admin/leads');
    }
}
