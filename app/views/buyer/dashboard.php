<?php /** داشبورد خریدار — خلاصهٔ سفارش‌ها، دانلودها و نیازها */ ?>
<div class="stat-grid">
    <div class="card stat-card">
        <div class="stat-num"><?= fa_digits($ordersCount) ?></div>
        <div class="stat-label">سفارش‌های من</div>
        <a href="<?= e(url('/buyer/orders')) ?>" class="stat-link">مشاهده</a>
    </div>
    <div class="card stat-card">
        <div class="stat-num"><?= fa_digits($downloadsCount) ?></div>
        <div class="stat-label">لایسنس/دانلود</div>
        <a href="<?= e(url('/buyer/downloads')) ?>" class="stat-link">مشاهده</a>
    </div>
    <div class="card stat-card">
        <div class="stat-num"><?= fa_digits($needsCount) ?></div>
        <div class="stat-label">نیازهای ثبت‌شده</div>
        <a href="<?= e(url('/buyer/needs')) ?>" class="stat-link">مشاهده</a>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>آخرین سفارش‌ها</h2>
        <a href="<?= e(url('/buyer/needs/create')) ?>" class="btn btn-primary btn-sm">ثبت نیاز جدید</a>
    </div>
    <?php if (!empty($recentOrders)): ?>
        <table class="admin-table">
            <thead><tr><th>کد سفارش</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentOrders as $o): ?>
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
        <p class="muted">هنوز سفارشی ثبت نکرده‌اید. <a href="<?= e(url('/products')) ?>">مشاهدهٔ محصولات</a></p>
    <?php endif; ?>
</div>
