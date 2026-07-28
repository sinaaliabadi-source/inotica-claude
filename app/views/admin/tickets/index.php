<?php /** تیکت‌ها — فهرست */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/tickets')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (Ticket::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<div class="card">
    <?php if (!empty($tickets)): ?>
        <table class="admin-table">
            <thead><tr><th>کد</th><th>موضوع</th><th>محصول</th><th>فرستنده</th><th>وضعیت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><?= e($t['ticket_code']) ?></td>
                    <td><?= e($t['subject']) ?></td>
                    <td><?= e($t['product_title'] ?: '—') ?></td>
                    <td><?= e($t['name'] ?: '—') ?></td>
                    <td><span class="pill pill--<?= e($t['status']) ?>"><?= e(Ticket::statusLabel($t['status'])) ?></span></td>
                    <td class="row-actions"><a href="<?= e(url('/admin/tickets/' . $t['id'])) ?>" class="btn btn-ghost btn-sm">پاسخ</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?><p class="muted">تیکتی ثبت نشده است.</p><?php endif; ?>
</div>
