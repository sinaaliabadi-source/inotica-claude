<?php /** مدیریت صفحات — فهرست */ ?>
<div class="admin-toolbar">
    <a href="<?= e(url('/admin/pages/create')) ?>" class="btn btn-primary btn-sm">صفحهٔ جدید</a>
</div>
<div class="card">
    <?php if (!empty($pages)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>اسلاگ</th><th>وضعیت</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($pages as $p): ?>
                <tr>
                    <td><?= e($p['title']) ?></td>
                    <td dir="ltr" style="text-align:right"><?= e($p['slug']) ?></td>
                    <td><span class="pill<?= $p['status'] === 'published' ? ' pill-ok' : '' ?>"><?= e(Page::statusLabel($p['status'])) ?></span></td>
                    <td class="row-actions">
                        <?php if ($p['status'] === 'published'): ?>
                            <a href="<?= e(url('/page/' . $p['slug'])) ?>" target="_blank" class="btn btn-ghost btn-sm">نمایش</a>
                        <?php endif; ?>
                        <a href="<?= e(url('/admin/pages/' . $p['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">ویرایش</a>
                        <form method="post" action="<?= e(url('/admin/pages/' . $p['id'] . '/delete')) ?>" class="inline-form"
                              onsubmit="return confirm('این صفحه حذف شود؟');">
                            <?= csrf_field() ?><button class="btn btn-ghost btn-sm">حذف</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز صفحه‌ای ساخته نشده است.</p>
    <?php endif; ?>
</div>
