<?php /** صفحهٔ پرداخت موفق + کلید لایسنس + لینک دانلود */ ?>
<div class="container section">
    <div class="card success-panel">
        <div class="success-check">✓</div>
        <h1>پرداخت با موفقیت انجام شد</h1>
        <p class="muted">سفارش <strong><?= e($order['order_code']) ?></strong> ثبت و تأیید شد.
            کلید لایسنس و لینک دانلود در ادامه آمده است. همین اطلاعات برای شما پیامک/ایمیل شد.</p>

        <?php foreach ($keys as $k): ?>
            <div class="license-card">
                <div class="license-head">
                    <strong><?= e($k['product_title']) ?></strong>
                    <span class="pill"><?= e($k['package_type']) ?></span>
                </div>
                <div class="license-key">
                    <span class="license-key-label">کلید لایسنس</span>
                    <code class="ltr"><?= e($k['key_code']) ?></code>
                </div>
                <a href="<?= e(url('/download/' . rawurlencode($k['download_token']))) ?>" class="btn btn-primary btn-block">دانلود فایل محصول</a>
                <p class="license-note">حداکثر <?= fa_digits($k['max_downloads']) ?> بار دانلود مجاز است.</p>
            </div>
        <?php endforeach; ?>

        <?php if (empty($keys)): ?>
            <p class="muted">در حال آماده‌سازی فایل شما هستیم. از طریق «پیگیری سفارش» می‌توانید لینک دانلود را دریافت کنید.</p>
        <?php endif; ?>

        <div class="success-actions">
            <a href="<?= e(url('/order/track')) ?>" class="btn btn-ghost">پیگیری سفارش</a>
            <a href="<?= e(url('/products')) ?>" class="btn btn-ghost">ادامهٔ خرید</a>
        </div>
    </div>
</div>
