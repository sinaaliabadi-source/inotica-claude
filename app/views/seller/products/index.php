<?php /** محصولات فروشنده — فهرست با فیلتر وضعیت */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/seller/products')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Product::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm">فیلتر</button>
    </form>
    <a href="<?= e(url('/seller/products/create')) ?>" class="btn btn-primary btn-sm">محصول جدید</a>
</div>

<div class="card">
    <?php if (!empty($products)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>دسته</th><th>قیمت فایل</th><th>فروش</th><th>وضعیت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <?php
                    $cls = match ($p['status']) {
                        'published' => 'pill pill-ok',
                        'pending'   => 'pill pill-warn',
                        'rejected'  => 'pill pill-danger',
                        default     => 'pill',
                    };
                ?>
                <tr>
                    <td><?= e($p['title']) ?></td>
                    <td><?= e($p['category_title']) ?></td>
                    <td><?= toman($p['price_file']) ?></td>
                    <td><?= fa_digits($p['sales_count']) ?></td>
                    <td><span class="<?= e($cls) ?>"><?= e(Product::statusLabel($p['status'])) ?></span></td>
                    <td class="row-actions"><a href="<?= e(url('/seller/products/' . $p['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">ویرایش</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز محصولی نساخته‌اید. <a href="<?= e(url('/seller/products/create')) ?>">ساخت اولین محصول</a></p>
    <?php endif; ?>
</div>
