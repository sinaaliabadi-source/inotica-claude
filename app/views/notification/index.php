<?php /** اعلان‌های کاربر */ ?>
<?php include __DIR__ . '/../partials/flash.php'; ?>

<section class="container section">
    <div class="card">
        <h2>اعلان‌ها</h2>

        <?php if (!empty($notifications)): ?>
            <table class="admin-table">
                <thead><tr><th>پیام</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($notifications as $n): ?>
                    <tr>
                        <td<?= (int) $n['is_read'] === 0 ? ' style="font-weight:700"' : '' ?>><?= e($n['message']) ?></td>
                        <td><?= jdate('Y/m/d H:i', $n['created_at']) ?></td>
                        <td><?php if (!empty($n['link'])): ?><a href="<?= e(url($n['link'])) ?>">مشاهده</a><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">هنوز اعلانی ندارید.</p>
        <?php endif; ?>
    </div>
</section>
