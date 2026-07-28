<?php /** مدیریت لیدها */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/leads')) ?>" class="admin-filter">
        <select name="type" onchange="this.form.submit()">
            <option value="">همهٔ انواع</option>
            <?php foreach (Lead::TYPE_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['type'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Lead::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<div class="card">
    <?php if (!empty($leads)): ?>
        <table class="admin-table">
            <thead><tr><th>نوع</th><th>نام</th><th>موبایل</th><th>جزئیات</th><th>پیگیری</th></tr></thead>
            <tbody>
            <?php foreach ($leads as $l): ?>
                <tr>
                    <td><span class="pill"><?= e(Lead::typeLabel($l['type'])) ?></span></td>
                    <td><?= e($l['name']) ?></td>
                    <td><?= e(fa_digits($l['mobile'])) ?></td>
                    <td class="lead-detail">
                        <?php if ($l['type'] === 'consult'): ?>
                            کسب‌وکار: <?= e($l['biz_type'] ?: '—') ?>
                        <?php else: ?>
                            دسته: <?= e($l['category'] ?: '—') ?>
                            <?php if ($l['demo_link']): ?> · <a href="<?= e($l['demo_link']) ?>" target="_blank" rel="noopener nofollow">دمو ↗</a><?php endif; ?>
                        <?php endif; ?>
                        <?php if ($l['description']): ?><div class="muted"><?= e(mb_substr($l['description'], 0, 120)) ?></div><?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= e(url('/admin/leads/' . $l['id'] . '/update')) ?>" class="status-form">
                            <?= csrf_field() ?>
                            <select name="status">
                                <?php foreach (Lead::STATUS_LABELS as $k => $v): ?>
                                    <option value="<?= e($k) ?>"<?= $l['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="admin_note" value="<?= e($l['admin_note'] ?? '') ?>" placeholder="یادداشت">
                            <button class="btn btn-ghost btn-sm">ذخیره</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">لیدی ثبت نشده است.</p><?php endif; ?>
</div>
