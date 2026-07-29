<?php /** مدیریت شوکیس‌ها — فهرست */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/showcases')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Showcase::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm">فیلتر</button>
    </form>
</div>
<div class="card">
    <?php if (!empty($showcases)): ?>
        <table class="admin-table">
            <thead><tr><th>عنوان</th><th>کاربر</th><th>لینک دمو</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($showcases as $s): ?>
                <?php $back = '/admin/showcases' . ($filters['status'] !== '' ? '?status=' . rawurlencode($filters['status']) : ''); ?>
                <tr>
                    <td><?= e($s['title']) ?></td>
                    <td><?= e($s['user_name'] ?? '—') ?></td>
                    <td><?php if ($s['demo_url']): ?><a href="<?= e($s['demo_url']) ?>" target="_blank" rel="noopener">لینک</a><?php else: ?>—<?php endif; ?></td>
                    <td><span class="pill<?= $s['status'] === 'pending' ? ' pill-warn' : '' ?>"><?= e(Showcase::statusLabel($s['status'])) ?></span></td>
                    <td><?= jdate('Y/m/d', $s['created_at']) ?></td>
                    <td class="row-actions">
                        <?php if ($s['status'] === 'pending'): ?>
                            <form method="post" action="<?= e(url('/admin/showcases/' . $s['id'] . '/approve')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn-primary btn-sm">تأیید</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/showcases/' . $s['id'] . '/reject')) ?>" class="inline-form"
                                  onsubmit="return confirm('این شوکیس رد شود؟');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn-ghost btn-sm">رد</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">شوکیسی ثبت نشده است.</p><?php endif; ?>
</div>
