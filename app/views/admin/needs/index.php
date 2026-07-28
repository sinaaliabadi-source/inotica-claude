<?php /** مدیریت نیازها — فهرست */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/needs')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Need::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm">فیلتر</button>
    </form>
</div>
<div class="card">
    <?php if (!empty($needs)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>کسب‌وکار</th><th>بودجه</th><th>پیشنهادها</th><th>وضعیت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($needs as $n): ?>
                <?php $back = '/admin/needs' . ($filters['status'] !== '' ? '?status=' . rawurlencode($filters['status']) : ''); ?>
                <tr>
                    <td><?= e($n['title']) ?></td>
                    <td><?= e($n['biz_type'] ?: '—') ?></td>
                    <td><?= $n['budget_min'] !== null ? fa_digits($n['budget_min']) . '–' . fa_digits((string) $n['budget_max']) . ' م' : 'توافقی' ?></td>
                    <td><?= fa_digits($n['proposals_count']) ?></td>
                    <td>
                        <span class="pill<?= $n['status'] === 'pending' ? ' pill-warn' : '' ?>"><?= e(Need::statusLabel($n['status'])) ?></span>
                    </td>
                    <td class="row-actions">
                        <?php if ($n['status'] === 'pending'): ?>
                            <form method="post" action="<?= e(url('/admin/needs/' . $n['id'] . '/approve')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn-primary btn-sm">تأیید</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/needs/' . $n['id'] . '/reject')) ?>" class="inline-form"
                                  onsubmit="return confirm('این نیاز رد شود؟');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn-ghost btn-sm">رد</button>
                            </form>
                        <?php endif; ?>
                        <a href="<?= e(url('/admin/needs/' . $n['id'])) ?>" class="btn btn-ghost btn-sm">مدیریت</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">نیازی ثبت نشده است.</p><?php endif; ?>
</div>
