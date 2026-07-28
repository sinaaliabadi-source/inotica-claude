<?php /** جزئیات سفارش خریدار + کلید لایسنس و لینک دانلود */ ?>
<p class="back-link"><a href="<?= e(url('/buyer/orders')) ?>">→ بازگشت به سفارش‌ها</a></p>

<div class="card">
    <div class="card-head">
        <h2>سفارش <?= e($order['order_code']) ?></h2>
        <span class="pill"><?= e(Order::statusLabel($order['status'])) ?></span>
    </div>
    <dl class="detail-list">
        <div><dt>مبلغ کل</dt><dd><?= toman($order['total_amount']) ?></dd></div>
        <div><dt>تاریخ ثبت</dt><dd><?= jdate('Y/m/d — H:i', $order['created_at']) ?></dd></div>
        <?php if (!empty($order['note'])): ?><div><dt>یادداشت</dt><dd><?= e($order['note']) ?></dd></div><?php endif; ?>
    </dl>
</div>

<div class="card">
    <h2>اقلام سفارش</h2>
    <table class="admin-table">
        <thead><tr><th>محصول</th><th>نوع بسته</th><th>قیمت</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['product_title']) ?></td>
                <td><?= e($it['package_type']) ?></td>
                <td><?= toman($it['unit_price']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h2>کلید لایسنس و دانلود</h2>
    <?php if (($order['status'] === 'paid' || $order['status'] === 'delivered') && !empty($keys)): ?>
        <table class="admin-table">
            <thead><tr><th>محصول</th><th>کلید لایسنس</th><th>دانلود</th></tr></thead>
            <tbody>
            <?php foreach ($keys as $k): ?>
                <tr>
                    <td><?= e($k['product_title']) ?></td>
                    <td><code class="key-code"><?= e($k['key_code']) ?></code></td>
                    <td>
                        <?php $remain = (int) $k['max_downloads'] - (int) $k['download_count']; ?>
                        <?php if ($k['status'] === 'active' && $remain > 0): ?>
                            <a href="<?= e(url('/download/' . $k['download_token'])) ?>" class="btn btn-primary btn-sm">دانلود فایل</a>
                            <span class="muted">(<?= fa_digits($remain) ?> بار باقی‌مانده)</span>
                        <?php else: ?>
                            <span class="muted">دانلود در دسترس نیست</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif ($order['status'] === 'pending'): ?>
        <p class="muted">این سفارش هنوز پرداخت نشده است؛ پس از پرداخت، کلید لایسنس و لینک دانلود این‌جا نمایش داده می‌شود.</p>
    <?php else: ?>
        <p class="muted">کلید یا فایلی برای این سفارش ثبت نشده است.</p>
    <?php endif; ?>
</div>
