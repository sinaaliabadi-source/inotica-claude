<?php
/** کارت شوکیس — انتظار: $card (ردیف post با author_*). اختیاری: $votedIds, $viewerId, $return */
$__voted   = in_array((int) $card['id'], $votedIds ?? [], true);
$__viewer  = $viewerId ?? null;
$__return  = $return ?? '/community';
$__cover   = media_url($card['cover_image'] ?? '');
$__slug    = (string) $card['slug'];
?>
<article class="sc-card">
    <a class="sc-card-cover" href="<?= e(url('/s/' . rawurlencode($__slug))) ?>">
        <?php if ($__cover !== ''): ?>
            <img src="<?= e($__cover) ?>" alt="<?= e($card['title']) ?>" loading="lazy">
        <?php else: ?>
            <span class="sc-card-cover-ph"><?= e(mb_substr((string) $card['title'], 0, 1)) ?></span>
        <?php endif; ?>
    </a>
    <div class="sc-card-body">
        <h3 class="sc-card-title"><a href="<?= e(url('/s/' . rawurlencode($__slug))) ?>"><?= e($card['title']) ?></a></h3>
        <?php if (!empty($card['tagline'])): ?>
            <p class="sc-card-tagline"><?= e($card['tagline']) ?></p>
        <?php endif; ?>
        <div class="sc-card-foot">
            <?php if (!empty($card['author_username'])): ?>
                <a class="sc-card-author" href="<?= e(url('/@' . $card['author_username'])) ?>">
                    <?php if (!empty($card['author_avatar'])): ?>
                        <img class="sc-mini-avatar" src="<?= e(media_url($card['author_avatar'])) ?>" alt="">
                    <?php else: ?>
                        <span class="sc-mini-avatar sc-mini-avatar--ph"><?= e(mb_substr((string) ($card['author_name'] ?? '؟'), 0, 1)) ?></span>
                    <?php endif; ?>
                    <span><?= e($card['author_name'] ?? '') ?></span>
                </a>
            <?php endif; ?>

            <?php if ($__viewer): ?>
                <form method="post" action="<?= e(url('/s/' . rawurlencode($__slug) . '/upvote')) ?>" class="sc-upvote-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e($__return) ?>">
                    <button type="submit" class="sc-upvote<?= $__voted ? ' is-active' : '' ?>" aria-label="آپ‌ووت">
                        ▲ <span><?= fa_digits((int) $card['upvotes_count']) ?></span>
                    </button>
                </form>
            <?php else: ?>
                <a class="sc-upvote" href="<?= e(url('/login')) ?>">▲ <span><?= fa_digits((int) $card['upvotes_count']) ?></span></a>
            <?php endif; ?>
        </div>
    </div>
</article>
