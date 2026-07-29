<?php /** شوکیس‌ها — فهرست (بدون نیاز به تأیید؛ بلافاصله پس از ثبت منتشر می‌شوند) */ ?>
<div class="card">
    <?php if (!empty($showcases)): ?>
        <table class="admin-table">
            <thead><tr><th>اسکرین‌شات</th><th>عنوان</th><th>کاربر</th><th>لینک دمو</th><th>تاریخ</th></tr></thead>
            <tbody>
            <?php foreach ($showcases as $s): ?>
                <tr>
                    <td>
                        <?php if (!empty($s['screenshot'])): ?>
                            <img src="<?= e(asset($s['screenshot'])) ?>" alt="" style="width:64px;height:40px;object-fit:cover;border-radius:6px">
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= e($s['title']) ?></td>
                    <td><?= e($s['user_name'] ?? '—') ?></td>
                    <td><?php if ($s['demo_url']): ?><a href="<?= e($s['demo_url']) ?>" target="_blank" rel="noopener">لینک</a><?php else: ?>—<?php endif; ?></td>
                    <td><?= jdate('Y/m/d', $s['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">شوکیسی ثبت نشده است.</p><?php endif; ?>
</div>
