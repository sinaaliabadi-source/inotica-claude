<?php
/** شوکیس‌های من — فهرست با وضعیت */
$showcaseOk = flash('showcase_ok');
?>
<?php include __DIR__ . '/../partials/flash.php'; ?>

<section class="container section">
    <div class="card">
        <div class="card-head">
            <h2>شوکیس‌های من</h2>
            <a href="<?= e(url('/s/create')) ?>" class="btn btn-primary btn-sm">ثبت شوکیس جدید</a>
        </div>

        <?php if ($showcaseOk): ?>
            <div class="alert alert-success"><?= e($showcaseOk) ?></div>
        <?php endif; ?>

        <?php if (!empty($showcases)): ?>
            <table class="admin-table">
                <thead><tr><th>عنوان</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($showcases as $s): ?>
                    <?php
                        $cls = match ($s['status']) {
                            'pending'   => 'pill pill-warn',
                            'published' => 'pill pill-ok',
                            'rejected'  => 'pill pill-danger',
                            default     => 'pill',
                        };
                    ?>
                    <tr>
                        <td><?= e($s['title']) ?></td>
                        <td><span class="<?= e($cls) ?>"><?= e(Showcase::statusLabel($s['status'])) ?></span></td>
                        <td><?= jdate('Y/m/d', $s['created_at']) ?></td>
                        <td>
                            <?php if ($s['status'] === 'pending'): ?>
                                <a href="<?= e(url('/s/' . $s['id'] . '/edit')) ?>" class="btn btn-ghost btn-sm">ویرایش</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">هنوز شوکیسی ثبت نکرده‌اید. <a href="<?= e(url('/s/create')) ?>">ثبت اولین شوکیس</a></p>
        <?php endif; ?>
    </div>
</section>
