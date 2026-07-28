<?php /** صف گزارش‌های محتوای کامیونیتی */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/reports')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <?php foreach (Report::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <span class="muted">گزارش‌های باز: <?= fa_digits($openCount) ?></span>
</div>

<div class="card">
    <?php if (!empty($reports)): ?>
        <table class="admin-table">
            <thead><tr><th>نوع</th><th>محتوا</th><th>دلیل</th><th>توضیح</th><th>گزارش‌دهنده</th><th>تاریخ</th><th>اقدام</th></tr></thead>
            <tbody>
            <?php foreach ($reports as $r): ?>
                <tr>
                    <td><?= $r['target_type'] === 'post' ? 'شوکیس' : 'کامنت' ?></td>
                    <td class="cell-wrap">
                        <?php if (!empty($r['link'])): ?>
                            <a href="<?= e($r['link']) ?>" target="_blank" rel="noopener"><?= e($r['preview']) ?></a>
                        <?php else: ?><?= e($r['preview']) ?><?php endif; ?>
                    </td>
                    <td><span class="pill"><?= e(Report::reasonLabel($r['reason'])) ?></span></td>
                    <td class="cell-wrap"><?= e(mb_substr((string) ($r['note'] ?? ''), 0, 120)) ?></td>
                    <td><?= e($r['reporter_name'] ?? '—') ?></td>
                    <td><?= e(jdate('j M Y', $r['created_at'])) ?></td>
                    <td class="row-actions">
                        <?php if ($r['status'] === 'open'): ?>
                            <form method="post" action="<?= e(url('/admin/reports/' . (int) $r['id'] . '/resolve')) ?>" onsubmit="return confirm('محتوا حذف و گزارش بسته شود؟')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="remove" value="1">
                                <button class="btn btn-danger btn-sm">حذف محتوا</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/reports/' . (int) $r['id'] . '/resolve')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-success btn-sm">رسیدگی شد</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/reports/' . (int) $r['id'] . '/dismiss')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm">رد</button>
                            </form>
                        <?php else: ?>
                            <span class="pill"><?= e(Report::statusLabel($r['status'])) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">گزارشی در این وضعیت نیست.</p><?php endif; ?>
</div>
