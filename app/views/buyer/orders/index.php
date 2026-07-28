<?php /** فهرست سفارش‌های خریدار */ ?>
<div class="card">
    <?php if (!empty($orders)): ?>
        <table class="admin-table">
            <thead><tr><th>کد سفارش</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['order_code']) ?></td>
                    <td><?= toman($o['total_amount']) ?></td>
                    <td><span class="pill"><?= e(Order::statusLabel($o['status'])) ?></span></td>
                    <td><?= jdate('Y/m/d', $o['created_at']) ?></td>
                    <td class="row-actions"><a href="<?= e(url('/buyer/orders/' . $o['id'])) ?>" class="btn btn-ghost btn-sm">جزئیات</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">سفارشی متصل به حساب شما وجود ندارد.</p>
    <?php endif; ?>
</div>
