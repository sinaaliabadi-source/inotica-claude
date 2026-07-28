<?php /** مدیریت سفارش‌ها — فهرست */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/orders')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Order::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="کد سفارش / موبایل / نام">
        <button class="btn btn-ghost btn-sm">فیلتر</button>
    </form>
</div>
<div class="card">
    <?php if (!empty($orders)): ?>
        <table class="admin-table">
            <thead><tr><th>کد</th><th>خریدار</th><th>موبایل</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['order_code']) ?></td>
                    <td><?= e($o['buyer_name']) ?></td>
                    <td><?= e(fa_digits($o['buyer_mobile'])) ?></td>
                    <td><?= e(toman($o['total_amount'])) ?></td>
                    <td><span class="pill pill--<?= e($o['status']) ?>"><?= e(Order::statusLabel($o['status'])) ?></span></td>
                    <td><?= jdate('Y/m/d', $o['created_at']) ?></td>
                    <td class="row-actions"><a href="<?= e(url('/admin/orders/' . $o['id'])) ?>" class="btn btn-ghost btn-sm">جزئیات</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">سفارشی ثبت نشده است. (چرخهٔ فروش در فاز ۴ فعال می‌شود.)</p><?php endif; ?>
</div>
