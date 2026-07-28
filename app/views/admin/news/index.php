<?php /** مدیریت تازه‌ها — فهرست */ ?>
<div class="admin-toolbar">
    <a href="<?= e(url('/admin/news/create')) ?>" class="btn btn-primary btn-sm">مطلب جدید</a>
</div>
<div class="card">
    <?php if (!empty($posts)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>وضعیت</th><th>تاریخ انتشار</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <tr>
                    <td><?= e($p['title']) ?></td>
                    <td><span class="pill<?= $p['status'] === 'published' ? ' pill-ok' : '' ?>"><?= e(Post::statusLabel($p['status'])) ?></span></td>
                    <td><?= $p['published_at'] ? jdate('Y/m/d', $p['published_at']) : '—' ?></td>
                    <td class="row-actions">
                        <?php if ($p['status'] === 'published'): ?>
                            <a href="<?= e(url('/news/' . $p['slug'])) ?>" target="_blank" class="btn btn-ghost btn-sm">نمایش</a>
                        <?php endif; ?>
                        <a href="<?= e(url('/admin/news/' . $p['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">ویرایش</a>
                        <form method="post" action="<?= e(url('/admin/news/' . $p['id'] . '/delete')) ?>" class="inline-form"
                              onsubmit="return confirm('این مطلب حذف شود؟');">
                            <?= csrf_field() ?><button class="btn btn-ghost btn-sm">حذف</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز مطلبی ساخته نشده است.</p>
    <?php endif; ?>
</div>
