<?php
/**
 * NewsController — نمایش عمومی «تازه‌ها» (پرامپت #۱۲).
 */
final class NewsController extends Controller
{
    public function index(): void
    {
        $data = Post::publishedPaginated(max(1, (int) get('page', 1)));
        $this->view('news/index', [
            'title'      => 'تازه‌ها — اینوتیکا',
            'nav_active' => 'news',
            'posts'      => $data['items'],
            'pages'      => $data['pages'],
            'page'       => $data['page'],
        ]);
    }

    public function show(array $params): void
    {
        $post = Post::findPublishedBySlug((string) ($params['slug'] ?? ''));
        if (!$post) {
            abort(404);
        }
        $this->view('news/show', [
            'title'           => $post['title'],
            'nav_active'      => 'news',
            'metaDescription' => $post['excerpt'] ?? '',
            'post'            => $post,
        ]);
    }
}
