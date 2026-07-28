<?php /** مدیریت محصولات — فهرست */ ?>
<div class="admin-toolbar">
    <a href="<?= e(url('/admin/products/create')) ?>" class="btn btn-primary">＋ محصول جدید</a>
    <form method="get" action="<?= e(url('/admin/products')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Product::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="جست‌وجوی عنوان">
        <button class="btn btn-ghost btn-sm">فیلتر</button>
    </form>
</div>

<div class="card">
    <?php if (!empty($products)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>دسته</th><th>فروشنده</th><th>قیمت فایل</th><th>ارزیابی</th><th>وضعیت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= e($p['title']) ?></td>
                    <td><?= e($p['category_title']) ?></td>
                    <td><?= e($p['seller_name']) ?></td>
                    <td><?= e(toman_short($p['price_file'])) ?></td>
                    <td><span class="pill"><?= e(Product::evalLabel($p['eval_level'])) ?></span></td>
                    <td><span class="pill pill--<?= e($p['status']) ?>"><?= e(Product::statusLabel($p['status'])) ?></span></td>
                    <td class="row-actions">
                        <a href="<?= e(url('/admin/products/' . $p['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">ویرایش</a>
                        <?php if ($p['status'] !== 'published'): ?>
                            <form method="post" action="<?= e(url('/admin/products/' . $p['id'] . '/publish')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-success btn-sm">انتشار</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?= e(url('/admin/products/' . $p['id'] . '/unpublish')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm">لغو انتشار</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('/admin/products/' . $p['id'] . '/delete')) ?>" onsubmit="return confirm('حذف این محصول؟')">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger btn-sm">حذف</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز محصولی ثبت نشده است. با «محصول جدید» اولین محصول را بسازید.</p>
    <?php endif; ?>
</div>
