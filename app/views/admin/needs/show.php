<?php /** مدیریت یک نیاز + پیشنهادها */ ?>
<a href="<?= e(url('/admin/needs')) ?>" class="back-link">← بازگشت به نیازها</a>

<div class="card">
    <h3><?= e($need['title']) ?></h3>
    <table class="kv-table">
        <tr><th>کسب‌وکار</th><td><?= e($need['biz_type'] ?: '—') ?></td></tr>
        <tr><th>دسته</th><td><?= e($need['need_category'] ?: '—') ?></td></tr>
        <tr><th>شرح</th><td><?= e($need['problem_desc'] ?: $need['oneliner'] ?: '—') ?></td></tr>
        <tr><th>موبایل تماس</th><td><?= e(fa_digits($need['contact_mobile'] ?: '—')) ?></td></tr>
        <tr><th>تاریخ</th><td><?= jdate('Y/m/d', $need['created_at']) ?></td></tr>
    </table>
    <form method="post" action="<?= e(url('/admin/needs/' . $need['id'] . '/status')) ?>" class="status-form">
        <?= csrf_field() ?>
        <select name="status">
            <?php foreach (Need::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $need['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm">تغییر وضعیت</button>
    </form>
</div>

<div class="card">
    <h3>پیشنهادهای سازنده‌ها (<?= fa_digits(count($proposals)) ?>)</h3>
    <?php if (!empty($proposals)): ?>
        <?php foreach ($proposals as $pr): ?>
            <div class="proposal-item">
                <div class="proposal-head">
                    <strong><?= e($pr['builder_name']) ?></strong>
                    <span class="muted"><?= e(fa_digits($pr['builder_mobile'] ?: '')) ?></span>
                    <span class="pill"><?= e(NeedProposal::statusLabel($pr['status'])) ?></span>
                </div>
                <div class="proposal-meta">
                    <?php if ($pr['price']): ?>قیمت: <?= e(toman($pr['price'])) ?> · <?php endif; ?>
                    <?php if ($pr['duration']): ?>زمان: <?= e($pr['duration']) ?><?php endif; ?>
                </div>
                <p><?= e($pr['message']) ?></p>
                <form method="post" action="<?= e(url('/admin/needs/' . $need['id'] . '/proposal')) ?>" class="status-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="proposal_id" value="<?= (int) $pr['id'] ?>">
                    <select name="status">
                        <?php foreach (NeedProposal::STATUS_LABELS as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= $pr['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost btn-sm">به‌روزرسانی</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?><p class="muted">هنوز پیشنهادی ثبت نشده است.</p><?php endif; ?>
</div>
