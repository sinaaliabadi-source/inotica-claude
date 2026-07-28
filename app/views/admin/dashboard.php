<?php /** داشبورد ادمین — شمارنده‌ها + آخرین لیدها/نیازها */ ?>
<div class="stat-cards">
    <a class="stat-card" href="<?= e(url('/admin/orders?status=pending')) ?>">
        <span class="stat-card-num"><?= fa_digits($stats['orders_pending']) ?></span>
        <span class="stat-card-label">سفارش در انتظار پرداخت</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/orders?status=paid')) ?>">
        <span class="stat-card-num"><?= fa_digits($stats['orders_paid']) ?></span>
        <span class="stat-card-label">سفارش پرداخت‌شده</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/leads?status=new')) ?>">
        <span class="stat-card-num"><?= fa_digits($stats['leads_new']) ?></span>
        <span class="stat-card-label">لید جدید</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/needs?status=open')) ?>">
        <span class="stat-card-num"><?= fa_digits($stats['needs_open']) ?></span>
        <span class="stat-card-label">نیاز باز</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/products?status=pending')) ?>">
        <span class="stat-card-num"><?= fa_digits($stats['products_pending']) ?></span>
        <span class="stat-card-label">محصول در انتظار/پیش‌نویس</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/reviews?status=pending')) ?>">
        <span class="stat-card-num"><?= fa_digits($stats['reviews_pending']) ?></span>
        <span class="stat-card-label">نظر در انتظار تأیید</span>
    </a>
</div>

<div class="admin-cols">
    <div class="card">
        <div class="card-head"><h3>آخرین لیدها</h3><a href="<?= e(url('/admin/leads')) ?>">همه ←</a></div>
        <?php if (!empty($latestLeads)): ?>
            <table class="admin-table">
                <thead><tr><th>نوع</th><th>نام</th><th>موبایل</th><th>وضعیت</th></tr></thead>
                <tbody>
                <?php foreach ($latestLeads as $l): ?>
                    <tr>
                        <td><?= e(Lead::typeLabel($l['type'])) ?></td>
                        <td><?= e($l['name']) ?></td>
                        <td><?= e(fa_digits($l['mobile'])) ?></td>
                        <td><span class="pill"><?= e(Lead::statusLabel($l['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?><p class="muted">لیدی ثبت نشده است.</p><?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h3>آخرین نیازها</h3><a href="<?= e(url('/admin/needs')) ?>">همه ←</a></div>
        <?php if (!empty($latestNeeds)): ?>
            <table class="admin-table">
                <thead><tr><th>عنوان</th><th>وضعیت</th><th>پیشنهادها</th></tr></thead>
                <tbody>
                <?php foreach ($latestNeeds as $n): ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/needs/' . $n['id'])) ?>"><?= e($n['title']) ?></a></td>
                        <td><span class="pill"><?= e(Need::statusLabel($n['status'])) ?></span></td>
                        <td><?= fa_digits($n['proposals_count']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?><p class="muted">نیازی ثبت نشده است.</p><?php endif; ?>
    </div>
</div>
