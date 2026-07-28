<?php
/**
 * کامنت — انتظار: $comment (با کلید 'replies')، $showcaseSlug، $viewerId، $isReply(bool اختیاری).
 * ترد یک‌سطحی؛ پاسخ‌ها فقط زیر کامنت ریشه رندر می‌شوند.
 */
$__isReply = $isReply ?? false;
$__owner   = ($viewerId ?? null) !== null && (int) $comment['user_id'] === (int) $viewerId;
?>
<div class="cmt<?= $__isReply ? ' cmt--reply' : '' ?>" id="c<?= (int) $comment['id'] ?>">
    <div class="cmt-avatar">
        <?php if (!empty($comment['author_avatar'])): ?>
            <img src="<?= e(media_url($comment['author_avatar'])) ?>" alt="">
        <?php else: ?>
            <span class="cmt-avatar-ph"><?= e(mb_substr((string) ($comment['author_name'] ?? '؟'), 0, 1)) ?></span>
        <?php endif; ?>
    </div>
    <div class="cmt-main">
        <div class="cmt-head">
            <?php if (!empty($comment['author_username'])): ?>
                <a class="cmt-author" href="<?= e(url('/@' . $comment['author_username'])) ?>"><?= e($comment['author_name']) ?></a>
            <?php else: ?>
                <span class="cmt-author"><?= e($comment['author_name'] ?? '') ?></span>
            <?php endif; ?>
            <span class="cmt-time muted"><?= e(jdate('j M Y', $comment['created_at'])) ?></span>
        </div>
        <div class="cmt-body"><?= nl2br(e($comment['body'])) ?></div>
        <div class="cmt-actions">
            <?php if (($viewerId ?? null) && !$__isReply): ?>
                <details class="cmt-reply">
                    <summary>پاسخ</summary>
                    <form method="post" action="<?= e(url('/s/' . rawurlencode($showcaseSlug) . '/comment')) ?>" class="cmt-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="parent_id" value="<?= (int) $comment['id'] ?>">
                        <textarea name="body" rows="2" maxlength="2000" placeholder="پاسخ شما..." required></textarea>
                        <button type="submit" class="btn btn-sm btn-accent">ارسال پاسخ</button>
                    </form>
                </details>
            <?php endif; ?>
            <?php if ($__owner): ?>
                <form method="post" action="<?= e(url('/comment/' . (int) $comment['id'] . '/delete')) ?>" onsubmit="return confirm('حذف این کامنت؟')" class="cmt-inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="cmt-link cmt-link--danger">حذف</button>
                </form>
            <?php elseif ($viewerId ?? null): ?>
                <details class="cmt-report">
                    <summary class="cmt-link">گزارش</summary>
                    <form method="post" action="<?= e(url('/report')) ?>" class="cmt-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="target_type" value="comment">
                        <input type="hidden" name="target_id" value="<?= (int) $comment['id'] ?>">
                        <select name="reason">
                            <?php foreach (Report::REASONS as $rk => $rl): ?>
                                <option value="<?= e($rk) ?>"><?= e($rl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm">ارسال گزارش</button>
                    </form>
                </details>
            <?php endif; ?>
        </div>

        <?php if (!empty($comment['replies'])): ?>
            <div class="cmt-replies">
                <?php foreach ($comment['replies'] as $reply): ?>
                    <?php $__c = $comment; $comment = $reply; $isReply = true; include __DIR__ . '/comment.php'; $comment = $__c; $isReply = false; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
