<?php
/**
 * AdminReportController — صف گزارش‌های محتوای کامیونیتی (فاز ۱).
 * ادمین می‌تواند گزارش را رسیدگی/رد کند و در صورت لزوم محتوا را حذف نرم کند.
 */
final class AdminReportController extends AdminBaseController
{
    public function index(): void
    {
        $status = (string) get('status', 'open');
        if (!array_key_exists($status, Report::STATUS_LABELS)) {
            $status = 'open';
        }
        $reports = Report::listing($status);

        // غنی‌سازی هر گزارش با پیش‌نمایش هدف و لینک
        foreach ($reports as &$r) {
            [$r['preview'], $r['link']] = $this->targetPreview($r['target_type'], (int) $r['target_id']);
        }
        unset($r);

        $this->admin('reports/index', [
            'title'        => 'گزارش‌های محتوا',
            'admin_active' => 'reports',
            'reports'      => $reports,
            'status'   => $status,
            'openCount'=> Report::openCount(),
        ]);
    }

    /** رسیدگی: علامت resolved و در صورت درخواست، حذف نرم محتوا */
    public function resolve(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        $report = Report::findById($id);
        if (!$report) {
            abort(404);
        }

        if (post('remove') === '1') {
            if ($report['target_type'] === 'post') {
                Showcase::adminDelete((int) $report['target_id']);
            } elseif ($report['target_type'] === 'comment') {
                Comment::adminDelete((int) $report['target_id']);
            }
        }

        Report::setStatus($id, 'resolved', (int) Auth::id());
        flash('admin_ok', 'گزارش رسیدگی شد.');
        redirect('/admin/reports');
    }

    public function dismiss(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Report::findById($id)) {
            abort(404);
        }
        Report::setStatus($id, 'dismissed', (int) Auth::id());
        flash('admin_ok', 'گزارش رد شد.');
        redirect('/admin/reports');
    }

    /** برمی‌گرداند [متن پیش‌نمایش، لینک] برای هدف گزارش */
    private function targetPreview(string $type, int $id): array
    {
        if ($type === 'post') {
            $p = Database::fetch("SELECT slug, title, deleted_at FROM posts WHERE id = ? LIMIT 1", [$id]);
            if (!$p) {
                return ['«شوکیس حذف‌شده»', null];
            }
            $label = ($p['deleted_at'] ? '[حذف‌شده] ' : '') . (string) $p['title'];
            return [$label, url('/s/' . $p['slug'])];
        }
        if ($type === 'comment') {
            $c = Database::fetch('SELECT body, target_id, deleted_at FROM comments WHERE id = ? LIMIT 1', [$id]);
            if (!$c) {
                return ['«کامنت حذف‌شده»', null];
            }
            $snippet = mb_substr((string) $c['body'], 0, 120);
            $post = Database::fetch('SELECT slug FROM posts WHERE id = ? LIMIT 1', [(int) $c['target_id']]);
            $link = $post ? url('/s/' . $post['slug'] . '#comments') : null;
            return [($c['deleted_at'] ? '[حذف‌شده] ' : '') . $snippet, $link];
        }
        return ['—', null];
    }
}
