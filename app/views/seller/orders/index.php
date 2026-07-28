<?php /** سفارش‌های شامل محصولات این فروشنده */ ?>
<div class="card">
    <?php if (!empty($orders)): ?>
        <table class="admin-table">
            <thead><tr><th>کد سفارش</th><th>خریدار</th><th>مبلغ کل سفارش</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['order_code']) ?></td>
                    <td><?= e($o['buyer_name']) ?></td>
                    <td><?= toman($o['total_amount']) ?></td>
                    <td><span class="pill"><?= e(Order::statusLabel($o['status'])) ?></span></td>
                    <td><?= jdate('Y/m/d', $o['created_at']) ?></td>
                    <td class="row-actions"><a href="<?= e(url('/seller/orders/' . $o['id'])) ?>" class="btn btn-ghost btn-sm">جزئیات</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز سفارشی برای محصولات شما ثبت نشده است.</p>
    <?php endif; ?>
</div>
