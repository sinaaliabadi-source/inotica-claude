<?php /** جزئیات سفارش برای فروشنده — فقط اقلام متعلق به این فروشنده */ ?>
<p class="back-link"><a href="<?= e(url('/seller/orders')) ?>">→ بازگشت به سفارش‌ها</a></p>

<div class="card">
    <div class="card-head">
        <h2>سفارش <?= e($order['order_code']) ?></h2>
        <span class="pill"><?= e(Order::statusLabel($order['status'])) ?></span>
    </div>
    <dl class="detail-list">
        <div><dt>خریدار</dt><dd><?= e($order['buyer_name']) ?></dd></div>
        <div><dt>تاریخ ثبت</dt><dd><?= jdate('Y/m/d — H:i', $order['created_at']) ?></dd></div>
        <div><dt>مبلغ کل سفارش</dt><dd><?= toman($order['total_amount']) ?></dd></div>
    </dl>
</div>

<div class="card">
    <h2>اقلام شما در این سفارش</h2>
    <table class="admin-table">
        <thead><tr><th>محصول</th><th>نوع بسته</th><th>قیمت</th><th>تعداد</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['product_title']) ?></td>
                <td><?= e($it['package_type']) ?></td>
                <td><?= toman($it['unit_price']) ?></td>
                <td><?= fa_digits($it['quantity']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <dl class="detail-list" style="margin-top:14px">
        <div><dt>مبلغ کل اقلام شما</dt><dd><?= toman($sellerTotal) ?></dd></div>
        <div><dt>سهم پلتفرم (<?= fa_digits((string) $commissionPct) ?>٪)</dt><dd>− <?= toman($commission) ?></dd></div>
        <div><dt><strong>درآمد خالص شما</strong></dt><dd><strong><?= toman($sellerNet) ?></strong></dd></div>
    </dl>
    <p class="muted">درآمد خالص (<?= fa_digits((string) (100 - $commissionPct)) ?>٪) پس از تحویل سفارش به کیف‌پول شما اضافه می‌شود.</p>
</div>
