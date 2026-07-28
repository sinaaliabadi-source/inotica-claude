<?php /** تیکت — گفتگو و پاسخ */ ?>
<a href="<?= e(url('/admin/tickets')) ?>" class="back-link">← بازگشت به تیکت‌ها</a>

<div class="card">
    <div class="card-head">
        <h3><?= e($ticket['subject']) ?> <span class="muted">(<?= e($ticket['ticket_code']) ?>)</span></h3>
        <span class="pill pill--<?= e($ticket['status']) ?>"><?= e(Ticket::statusLabel($ticket['status'])) ?></span>
    </div>
    <div class="muted ticket-contact">
        فرستنده: <?= e($ticket['name'] ?: '—') ?>
        <?php if ($ticket['mobile']): ?> · <?= e(fa_digits($ticket['mobile'])) ?><?php endif; ?>
        <?php if ($ticket['product_title']): ?> · محصول: <?= e($ticket['product_title']) ?><?php endif; ?>
    </div>

    <div class="ticket-thread">
        <?php foreach ($messages as $m): ?>
            <div class="ticket-msg ticket-msg--<?= $m['sender_type'] === 'admin' ? 'admin' : 'user' ?>">
                <div class="ticket-msg-meta"><?= $m['sender_type'] === 'admin' ? 'پشتیبانی' : 'کاربر' ?> · <?= jdate('Y/m/d H:i', $m['created_at']) ?></div>
                <div class="ticket-msg-body"><?= nl2br(e($m['body'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($ticket['status'] !== 'closed'): ?>
        <form method="post" action="<?= e(url('/admin/tickets/' . $ticket['id'] . '/reply')) ?>" class="reply-form">
            <?= csrf_field() ?>
            <label class="field"><span class="field-label">پاسخ</span><textarea name="body" rows="3" required></textarea></label>
            <div class="row-actions">
                <button class="btn btn-primary">ارسال پاسخ</button>
            </div>
        </form>
        <form method="post" action="<?= e(url('/admin/tickets/' . $ticket['id'] . '/close')) ?>" onsubmit="return confirm('بستن تیکت؟')">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm">بستن تیکت</button>
        </form>
    <?php else: ?>
        <p class="muted">این تیکت بسته شده است.</p>
    <?php endif; ?>
</div>
