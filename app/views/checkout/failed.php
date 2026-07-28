<?php /** پرداخت ناموفق */ ?>
<?php include __DIR__ . '/../partials/flash.php'; ?>
<div class="container section">
    <div class="card success-panel">
        <div class="fail-mark">✕</div>
        <h1>پرداخت انجام نشد</h1>
        <p class="muted">
            <?php if ($code !== ''): ?>سفارش <strong><?= e($code) ?></strong> پرداخت نشد یا لغو شد.<?php else: ?>پرداخت لغو شد یا ناموفق بود.<?php endif; ?>
            مبلغی از حساب شما کسر نشده است. می‌توانید دوباره تلاش کنید.
        </p>
        <div class="success-actions">
            <a href="<?= e(url('/products')) ?>" class="btn btn-primary">بازگشت به محصولات</a>
            <a href="<?= e(url('/order/track')) ?>" class="btn btn-ghost">پیگیری سفارش</a>
        </div>
    </div>
</div>
