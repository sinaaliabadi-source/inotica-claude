<?php /** مدیریت درخواست‌های برداشت */ ?>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('/admin/withdrawals')) ?>" class="admin-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (WithdrawalRequest::STATUS_LABELS as $k => $v): ?>
                <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm">فیلتر</button>
    </form>
</div>

<div class="card">
    <?php if (!empty($requests)): ?>
        <table class="admin-table">
            <thead><tr><th>فروشنده</th><th>مبلغ</th><th>مقصد</th><th>وضعیت</th><th>تاریخ</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $w): ?>
                <?php
                    $cls = match ($w['status']) {
                        'paid'     => 'pill pill-ok',
                        'rejected' => 'pill pill-danger',
                        'approved' => 'pill pill-warn',
                        default    => 'pill',
                    };
                ?>
                <tr>
                    <td><?= e($w['seller_name']) ?></td>
                    <td><?= toman($w['amount']) ?></td>
                    <td dir="ltr" style="text-align:right;font-size:.85rem">
                        <?php if ($w['card_number']): ?>کارت: <?= e($w['card_number']) ?><br><?php endif; ?>
                        <?php if ($w['iban']): ?>شبا: <?= e($w['iban']) ?><?php endif; ?>
                        <?php if ($w['account_number']): ?><br>حساب: <?= e($w['account_number']) ?><?php endif; ?>
                    </td>
                    <td><span class="<?= e($cls) ?>"><?= e(WithdrawalRequest::statusLabel($w['status'])) ?></span></td>
                    <td><?= jdate('Y/m/d', $w['created_at']) ?></td>
                    <td class="row-actions">
                        <?php if ($w['status'] === 'requested'): ?>
                            <form method="post" action="<?= e(url('/admin/withdrawals/' . $w['id'] . '/approve')) ?>" class="inline-form">
                                <?= csrf_field() ?><button class="btn btn-primary btn-sm">تأیید</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($w['status'] === 'approved'): ?>
                            <form method="post" action="<?= e(url('/admin/withdrawals/' . $w['id'] . '/paid')) ?>" class="inline-form"
                                  onsubmit="return confirm('پرداخت به‌صورت دستی انجام شده است؟');">
                                <?= csrf_field() ?>
                                <input type="text" name="admin_note" placeholder="کد پیگیری/یادداشت" class="input-sm">
                                <button class="btn btn-primary btn-sm">پرداخت شد</button>
                            </form>
                        <?php endif; ?>
                        <?php if (in_array($w['status'], ['requested', 'approved'], true)): ?>
                            <form method="post" action="<?= e(url('/admin/withdrawals/' . $w['id'] . '/reject')) ?>" class="inline-form"
                                  onsubmit="return confirm('درخواست رد شود و مبلغ به بالانس فروشنده برگردد؟');">
                                <?= csrf_field() ?><button class="btn btn-ghost btn-sm">رد</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($w['status'] === 'paid' && $w['paid_at']): ?>
                            <span class="muted"><?= jdate('Y/m/d', $w['paid_at']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">درخواست برداشتی وجود ندارد.</p>
    <?php endif; ?>
</div>
