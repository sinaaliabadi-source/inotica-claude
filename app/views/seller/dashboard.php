<?php /** داشبورد فروشنده — خلاصهٔ محصولات، فروش، کیف‌پول و آخرین سفارش‌ها */ ?>
<?php if ($pending): ?>
    <div class="card">
        <h2>حساب در انتظار تأیید</h2>
        <p class="muted">حساب فروشندگی شما هنوز فعال نشده است. پس از بررسی و تأیید ادمین، افزودن محصول، مشاهدهٔ سفارش‌ها و کیف‌پول برایتان فعال می‌شود.</p>
        <a href="<?= e(url('/seller/profile')) ?>" class="btn btn-ghost btn-sm">تکمیل نمایهٔ فروشنده</a>
    </div>
<?php else: ?>
    <div class="stat-grid">
        <div class="card stat-card">
            <div class="stat-num"><?= fa_digits($productsCount) ?></div>
            <div class="stat-label">محصولات</div>
            <a href="<?= e(url('/seller/products')) ?>" class="stat-link">مدیریت</a>
        </div>
        <div class="card stat-card">
            <div class="stat-num"><?= fa_digits($ordersCount) ?></div>
            <div class="stat-label">سفارش‌ها</div>
            <a href="<?= e(url('/seller/orders')) ?>" class="stat-link">مشاهده</a>
        </div>
        <div class="card stat-card">
            <div class="stat-num"><?= fa_number($salesTotal) ?></div>
            <div class="stat-label">فروش کل (تومان)</div>
        </div>
        <div class="card stat-card">
            <div class="stat-num"><?= fa_number($netIncome) ?></div>
            <div class="stat-label">درآمد خالص شما (تومان)</div>
            <span class="muted" style="font-size:.75rem">پس از کسر <?= fa_digits((string) $commissionPct) ?>٪ کمیسیون</span>
        </div>
        <div class="card stat-card">
            <div class="stat-num"><?= fa_number($commissionPaid) ?></div>
            <div class="stat-label">کمیسیون پلتفرم (تومان)</div>
        </div>
        <div class="card stat-card">
            <div class="stat-num"><?= fa_number($balance) ?></div>
            <div class="stat-label">کیف‌پول (تومان)</div>
            <span class="muted" style="font-size:.75rem">به‌زودی فعال می‌شود</span>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>آخرین سفارش‌ها</h2>
            <a href="<?= e(url('/seller/products/create')) ?>" class="btn btn-primary btn-sm">محصول جدید</a>
        </div>
        <?php if (!empty($recentOrders)): ?>
            <table class="admin-table">
                <thead><tr><th>کد سفارش</th><th>خریدار</th><th>مبلغ کل</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recentOrders as $o): ?>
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
<?php endif; ?>
