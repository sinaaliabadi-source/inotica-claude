<?php
/**
 * NewsController (admin) — مدیریت «تازه‌ها» (پرامپت #۱۲). فقط ادمین. body با Html::clean پاک می‌شود.
 */
final class AdminNewsController extends AdminBaseController
{
    public function index(): void
    {
        $this->admin('news/index', [
            'title'        => 'مدیریت تازه‌ها',
            'admin_active' => 'news',
            'posts'        => Post::adminListing(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(array $params): void
    {
        $post = Post::findById((int) ($params['id'] ?? 0));
        if (!$post) {
            abort(404);
        }
        $this->form($post);
    }

    private function form(?array $post): void
    {
        $this->admin('news/form', [
            'title'        => $post ? 'ویرایش مطلب' : 'مطلب جدید',
            'admin_active' => 'news',
            'post'         => $post,
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $id = Post::insertPost($this->collect(null));
        flash('admin_ok', 'مطلب ساخته شد.');
        redirect('/admin/news/' . $id . '/edit');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        $existing = Post::findById($id);
        if (!$existing) {
            abort(404);
        }
        Post::updatePost($id, $this->collect($existing));
        flash('admin_ok', 'مطلب به‌روزرسانی شد.');
        redirect('/admin/news/' . $id . '/edit');
    }

    public function destroy(array $params): void
    {
        $this->requirePost();
        Post::deleteById((int) ($params['id'] ?? 0));
        flash('admin_ok', 'مطلب حذف شد.');
        redirect('/admin/news');
    }

    /** @param array|null $existing مطلب موجود هنگام ویرایش (برای حفظ published_at) */
    private function collect(?array $existing): array
    {
        $id = $existing ? (int) $existing['id'] : 0;

        $title = trim((string) post('title', ''));
        if (mb_strlen($title) < 2) {
            flash('admin_err', 'عنوان مطلب لازم است.');
            redirect($id ? '/admin/news/' . $id . '/edit' : '/admin/news/create');
        }

        $slug = trim((string) post('slug', ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if ($slug === '') {
            $slug = 'post';
        }
        while (Post::slugExists($slug, $id)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }

        $status = in_array(post('status'), ['published', 'draft'], true) ? (string) post('status') : 'draft';

        // published_at: هنگام اولین انتشار مقدار می‌گیرد و بعداً حفظ می‌شود
        $publishedAt = $existing['published_at'] ?? null;
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        // cover_image: فقط مسیر نسبی داخلی یا http/https
        $cover = trim((string) post('cover_image', ''));
        if ($cover !== '' && !(str_starts_with($cover, '/') && !str_starts_with($cover, '//'))) {
            $cover = safe_http_url($cover) ?? '';
        }

        return [
            'title'        => $title,
            'slug'         => $slug,
            'excerpt'      => mb_substr(trim((string) post('excerpt', '')), 0, 300) ?: null,
            'body'         => Html::clean((string) post('body', '')),
            'cover_image'  => $cover !== '' ? $cover : null,
            'status'       => $status,
            'published_at' => $publishedAt,
        ];
    }
}
