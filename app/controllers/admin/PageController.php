<?php
/**
 * PageController (admin) — مدیریت صفحات CMS (پرامپت #۴). فقط ادمین. body با Html::clean پاک می‌شود.
 */
final class AdminPageController extends AdminBaseController
{
    public function index(): void
    {
        $this->admin('pages/index', [
            'title'        => 'مدیریت صفحات',
            'admin_active' => 'pages',
            'pages'        => Page::adminListing(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(array $params): void
    {
        $page = Page::findById((int) ($params['id'] ?? 0));
        if (!$page) {
            abort(404);
        }
        $this->form($page);
    }

    private function form(?array $page): void
    {
        $this->admin('pages/form', [
            'title'        => $page ? 'ویرایش صفحه' : 'صفحهٔ جدید',
            'admin_active' => 'pages',
            'page'         => $page,
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $id = Page::insertPage($this->collect(0));
        flash('admin_ok', 'صفحه ساخته شد.');
        redirect('/admin/pages/' . $id . '/edit');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Page::findById($id)) {
            abort(404);
        }
        Page::updatePage($id, $this->collect($id));
        flash('admin_ok', 'صفحه به‌روزرسانی شد.');
        redirect('/admin/pages/' . $id . '/edit');
    }

    public function destroy(array $params): void
    {
        $this->requirePost();
        Page::deleteById((int) ($params['id'] ?? 0));
        flash('admin_ok', 'صفحه حذف شد.');
        redirect('/admin/pages');
    }

    private function collect(int $id): array
    {
        $title = trim((string) post('title', ''));
        if (mb_strlen($title) < 2) {
            flash('admin_err', 'عنوان صفحه لازم است.');
            redirect($id ? '/admin/pages/' . $id . '/edit' : '/admin/pages/create');
        }

        $slug = trim((string) post('slug', ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if ($slug === '') {
            $slug = 'page';
        }
        while (Page::slugExists($slug, $id)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }

        $status = in_array(post('status'), ['published', 'draft'], true) ? (string) post('status') : 'draft';

        return [
            'title'            => $title,
            'slug'             => $slug,
            'body'             => Html::clean((string) post('body', '')),   // پاک‌سازی XSS
            'meta_description' => mb_substr(trim((string) post('meta_description', '')), 0, 255) ?: null,
            'status'           => $status,
        ];
    }
}
