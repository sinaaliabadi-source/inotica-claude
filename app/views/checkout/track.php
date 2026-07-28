<?php /** پیگیری سفارش با کد + موبایل */ ?>
<?php include __DIR__ . '/../partials/flash.php'; ?>
<div class="container section">
    <div class="checkout-inner">
        <div class="card">
            <h1 class="checkout-title">پیگیری سفارش</h1>
            <p class="muted">کد سفارش و شمارهٔ موبایلی که هنگام خرید وارد کردید را بنویسید.</p>
            <form method="post" action="<?= e(url('/order/track')) ?>" class="track-form">
                <?= csrf_field() ?>
                <div class="grid-2">
                    <label class="field"><span class="field-label">کد سفارش</span>
                        <input type="text" name="order_code" value="<?= e($inCode ?? '') ?>" placeholder="INO-XXXXXXXX" required></label>
                    <label class="field"><span class="field-label">موبایل</span>
                        <input type="tel" name="mobile" inputmode="numeric" value="<?= e($inMobile ?? '') ?>" placeholder="09xxxxxxxxx" required></label>
                </div>
                <button type="submit" class="btn btn-primary">پیگیری</button>
            </form>
        </div>

        <?php if (!empty($searched)): ?>
            <?php if ($order): ?>
                <div class="card">
                    <div class="card-head">
                        <h3>سفارش <?= e($order['order_code']) ?></h3>
                        <span class="pill pill--<?= e($order['status']) ?>"><?= e(Order::statusLabel($order['status'])) ?></span>
                    </div>
                    <table class="kv-table">
                        <tr><th>خریدار</th><td><?= e($order['buyer_name']) ?></td></tr>
                        <tr><th>مبلغ</th><td><?= e(toman($order['total_amount'])) ?></td></tr>
                        <tr><th>تاریخ</th><td><?= jdate('Y/m/d H:i', $order['created_at']) ?></td></tr>
                    </table>

                    <?php if ($order['status'] === 'paid' && !empty($keys)): ?>
                        <h4>کلیدها و دانلود</h4>
                        <?php foreach ($keys as $k): ?>
                            <div class="license-card">
                                <div class="license-head"><strong><?= e($k['product_title']) ?></strong></div>
                                <div class="license-key"><span class="license-key-label">کلید</span><code class="ltr"><?= e($k['key_code']) ?></code></div>
                                <a href="<?= e(url('/download/' . rawurlencode($k['download_token']))) ?>" class="btn btn-primary btn-block">دانلود فایل</a>
                                <p class="license-note">دانلود‌شده: <?= fa_digits($k['download_count']) ?> از <?= fa_digits($k['max_downloads']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php elseif ($order['status'] !== 'paid'): ?>
                        <p class="muted">این سفارش هنوز پرداخت نشده است.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="card empty-state"><p>سفارشی با این کد و موبایل پیدا نشد.</p></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
