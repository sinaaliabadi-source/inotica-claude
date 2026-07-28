<?php /** نیازهای خریدار — فهرست با وضعیت */ ?>
<div class="card">
    <div class="card-head">
        <h2>نیازهای من</h2>
        <a href="<?= e(url('/buyer/needs/create')) ?>" class="btn btn-primary btn-sm">ثبت نیاز جدید</a>
    </div>
    <?php if (!empty($needs)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>بودجه</th><th>پیشنهادها</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            <?php foreach ($needs as $n): ?>
                <?php
                    // برچسب وضعیت با تأکید بر pending/open
                    $cls = match ($n['status']) {
                        'pending'  => 'pill pill-warn',
                        'open'     => 'pill pill-ok',
                        'rejected' => 'pill pill-danger',
                        default    => 'pill',
                    };
                ?>
                <tr>
                    <td><?= e($n['title']) ?></td>
                    <td><?= $n['budget_min'] !== null ? fa_digits($n['budget_min']) . '–' . fa_digits((string) $n['budget_max']) . ' م' : 'توافقی' ?></td>
                    <td><?= fa_digits($n['proposals_count']) ?></td>
                    <td><span class="<?= e($cls) ?>"><?= e(Need::statusLabel($n['status'])) ?></span></td>
                    <td><?= jdate('Y/m/d', $n['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز نیازی ثبت نکرده‌اید. <a href="<?= e(url('/buyer/needs/create')) ?>">ثبت اولین نیاز</a></p>
    <?php endif; ?>
</div>
