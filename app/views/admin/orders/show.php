<?php /** جزئیات سفارش + تغییر وضعیت + پرداخت‌ها */ ?>
<a href="<?= e(url('/admin/orders')) ?>" class="back-link">← بازگشت به سفارش‌ها</a>

<div class="admin-cols">
    <div class="card">
        <h3>سفارش <?= e($order['order_code']) ?></h3>
        <table class="kv-table">
            <tr><th>خریدار</th><td><?= e($order['buyer_name']) ?></td></tr>
            <tr><th>موبایل</th><td><?= e(fa_digits($order['buyer_mobile'])) ?></td></tr>
            <tr><th>ایمیل</th><td><?= e($order['buyer_email'] ?: '—') ?></td></tr>
            <tr><th>مبلغ کل</th><td><?= e(toman($order['total_amount'])) ?></td></tr>
            <tr><th>تاریخ</th><td><?= jdate('Y/m/d H:i', $order['created_at']) ?></td></tr>
        </table>

        <form method="post" action="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" class="status-form">
            <?= csrf_field() ?>
            <select name="status">
                <?php foreach (Order::STATUS_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= $order['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm">تغییر وضعیت</button>
        </form>
    </div>

    <div class="card">
        <h3>اقلام</h3>
        <?php if (!empty($items)): ?>
            <table class="admin-table">
                <thead><tr><th>محصول</th><th>بسته</th><th>لایسنس</th><th>قیمت</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr><td><?= e($it['product_title']) ?></td><td><?= e($it['package_type']) ?></td>
                        <td><?= e($it['license_code'] ?: '—') ?></td><td><?= e(toman($it['unit_price'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?><p class="muted">قلمی ثبت نشده.</p><?php endif; ?>
    </div>
</div>

<div class="card">
    <h3>پرداخت‌ها</h3>
    <?php if (!empty($payments)): ?>
        <table class="admin-table">
            <thead><tr><th>مبلغ</th><th>Authority</th><th>Ref ID</th><th>وضعیت</th><th>Sandbox</th><th>تاریخ</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $pay): ?>
                <tr>
                    <td><?= e(toman($pay['amount'])) ?></td>
                    <td class="ltr"><?= e($pay['authority'] ?: '—') ?></td>
                    <td class="ltr"><?= e($pay['ref_id'] ?: '—') ?></td>
                    <td><span class="pill"><?= e(Payment::statusLabel($pay['status'])) ?></span></td>
                    <td><?= $pay['is_sandbox'] ? 'بله' : 'خیر' ?></td>
                    <td><?= jdate('Y/m/d H:i', $pay['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">پرداختی ثبت نشده.</p><?php endif; ?>
</div>
