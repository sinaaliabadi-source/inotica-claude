<?php /** مدیریت فروشنده‌ها — فهرست */ ?>
<div class="admin-toolbar">
    <a href="<?= e(url('/admin/sellers/create')) ?>" class="btn btn-primary">＋ فروشندهٔ جدید</a>
</div>
<div class="card">
    <?php if (!empty($sellers)): ?>
        <table class="admin-table">
            <thead><tr><th>نام</th><th>ایمیل</th><th>محصولات</th><th>فروش</th><th>امتیاز</th><th>وضعیت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($sellers as $s): ?>
                <tr>
                    <td><?= e($s['display_name']) ?></td>
                    <td><?= e($s['user_email']) ?></td>
                    <td><?= fa_digits($s['product_count']) ?></td>
                    <td><?= fa_digits($s['sales_count']) ?></td>
                    <td>★ <?= fa_digits(number_format((float) $s['rating'], 1)) ?></td>
                    <td><span class="pill"><?= e(Seller::statusLabel($s['status'])) ?></span></td>
                    <td class="row-actions"><a href="<?= e(url('/admin/sellers/' . $s['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">ویرایش</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">فروشنده‌ای ثبت نشده است.</p><?php endif; ?>
</div>
