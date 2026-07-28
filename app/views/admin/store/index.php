<?php /** مدیریت فروشگاه اکانت — فهرست آیتم‌ها */ ?>
<div class="admin-toolbar">
    <a href="<?= e(url('/admin/store/create')) ?>" class="btn btn-primary btn-sm">آیتم جدید</a>
</div>

<div class="card">
    <?php if (!empty($items)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>ارائه‌دهنده</th><th>قیمت فروشنده</th><th>موجودی</th><th>وضعیت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['title']) ?></td>
                    <td><?= e($it['provider'] ?: '—') ?></td>
                    <td><?= toman($it['seller_price']) ?></td>
                    <td><?= fa_digits($it['stock']) ?> / <?= fa_digits($it['total_codes']) ?></td>
                    <td><span class="pill<?= $it['status'] === 'active' ? ' pill-ok' : '' ?>"><?= e(StoreItem::statusLabel($it['status'])) ?></span></td>
                    <td class="row-actions"><a href="<?= e(url('/admin/store/' . $it['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">مدیریت</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="muted">ستون موجودی: کدهای در دسترس / کل کدها.</p>
    <?php else: ?>
        <p class="muted">هنوز آیتمی در فروشگاه ثبت نشده است.</p>
    <?php endif; ?>
</div>
