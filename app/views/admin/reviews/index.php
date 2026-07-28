<?php /** مدیریت نظرات — تأیید/رد */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/reviews')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Review::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<div class="card">
    <?php if (!empty($reviews)): ?>
        <table class="admin-table">
            <thead><tr><th>محصول</th><th>نویسنده</th><th>امتیاز</th><th>متن</th><th>وضعیت</th><th>اقدام</th></tr></thead>
            <tbody>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><?= e($r['product_title']) ?></td>
                    <td><?= e($r['reviewer_name']) ?><?php if ($r['is_verified_purchase']): ?> <span class="pill pill--published">خرید تأییدشده</span><?php endif; ?></td>
                    <td>★ <?= fa_digits($r['rating']) ?></td>
                    <td class="cell-wrap"><?= e(mb_substr($r['text'] ?? '', 0, 160)) ?></td>
                    <td><span class="pill"><?= e(Review::statusLabel($r['status'])) ?></span></td>
                    <td class="row-actions">
                        <form method="post" action="<?= e(url('/admin/reviews/' . $r['id'] . '/update')) ?>">
                            <?= csrf_field() ?>
                            <button name="status" value="approved" class="btn btn-success btn-sm">تأیید</button>
                            <button name="status" value="rejected" class="btn btn-danger btn-sm">رد</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">نظری ثبت نشده است.</p><?php endif; ?>
</div>
