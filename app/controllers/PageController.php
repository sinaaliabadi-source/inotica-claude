<?php
/**
 * PageController — نمایش عمومی صفحات CMS (پرامپت #۴).
 * فقط صفحات published؛ draft یا ناموجود → 404.
 */
final class PageController extends Controller
{
    public function show(array $params): void
    {
        $page = Page::findPublishedBySlug((string) ($params['slug'] ?? ''));
        if (!$page) {
            abort(404);
        }
        $this->view('page/show', [
            'title'           => $page['title'],
            'nav_active'      => '',
            'metaDescription' => $page['meta_description'] ?? '',
            'page'            => $page,
        ]);
    }
}
