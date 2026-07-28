<?php
/** صفحهٔ شوکیس — /s/{slug} */
$cover = media_url($s['cover_image'] ?? '');
$stack = array_filter(array_map('trim', preg_split('/[،,]/u', (string) ($s['tech_stack'] ?? '')) ?: []));
$showcaseSlug = (string) $s['slug'];
?>
<article class="container section sc-single">

    <?php if ($s['status'] !== 'published'): ?>
        <div class="alert alert-warn">این شوکیس هنوز پیش‌نویس است و فقط برای شما نمایش داده می‌شود.</div>
    <?php endif; ?>

    <header class="sc-single-head">
        <div class="sc-single-heading">
            <h1 class="sc-single-title"><?= e($s['title']) ?></h1>
            <?php if (!empty($s['tagline'])): ?><p class="sc-single-tagline"><?= e($s['tagline']) ?></p><?php endif; ?>
        </div>
        <div class="sc-single-actions">
            <?php if ($viewerId): ?>
                <form method="post" action="<?= e(url('/s/' . rawurlencode($showcaseSlug) . '/upvote')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e(url('/s/' . $showcaseSlug)) ?>">
                    <button type="submit" class="sc-upvote sc-upvote--lg<?= $hasUpvoted ? ' is-active' : '' ?>">▲ <span><?= fa_digits((int) $s['upvotes_count']) ?></span><small>آپ‌ووت</small></button>
                </form>
                <form method="post" action="<?= e(url('/s/' . rawurlencode($showcaseSlug) . '/bookmark')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e(url('/s/' . $showcaseSlug)) ?>">
                    <button type="submit" class="btn btn-ghost<?= $hasBookmarked ? ' is-active' : '' ?>"><?= $hasBookmarked ? '★ ذخیره‌شده' : '☆ ذخیره' ?></button>
                </form>
            <?php else: ?>
                <a class="sc-upvote sc-upvote--lg" href="<?= e(url('/login')) ?>">▲ <span><?= fa_digits((int) $s['upvotes_count']) ?></span><small>آپ‌ووت</small></a>
            <?php endif; ?>
        </div>
    </header>

    <div class="sc-single-grid">
        <div class="sc-single-main">
            <?php if ($cover !== ''): ?>
                <img class="sc-single-cover" src="<?= e($cover) ?>" alt="<?= e($s['title']) ?>">
            <?php endif; ?>

            <?php if (!empty($media)): ?>
                <div class="sc-gallery">
                    <?php foreach ($media as $m): ?>
                        <a href="<?= e(media_url($m['path'])) ?>" target="_blank" rel="noopener">
                            <img src="<?= e(media_url($m['thumb_path'] ?: $m['path'])) ?>" alt="اسکرین‌شات" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="sc-body prose"><?= $bodyHtml ?></div>

            <!-- کامنت‌ها -->
            <section class="sc-comments" id="comments">
                <h2 class="sc-section-title">کامنت‌ها (<?= fa_digits($commentCount) ?>)</h2>

                <?php if ($viewerId): ?>
                    <form method="post" action="<?= e(url('/s/' . rawurlencode($showcaseSlug) . '/comment')) ?>" class="cmt-form cmt-form--root">
                        <?= csrf_field() ?>
                        <textarea name="body" rows="3" maxlength="2000" placeholder="نظرت را بنویس..." required></textarea>
                        <button type="submit" class="btn btn-accent">ارسال کامنت</button>
                    </form>
                <?php else: ?>
                    <p class="muted">برای گذاشتن کامنت <a href="<?= e(url('/login')) ?>">وارد شوید</a>.</p>
                <?php endif; ?>

                <?php if (!empty($comments)): ?>
                    <div class="cmt-list">
                        <?php foreach ($comments as $comment): $isReply = false; include __DIR__ . '/../partials/comment.php'; ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted">هنوز کامنتی نیست. اولین نفر باش!</p>
                <?php endif; ?>
            </section>
        </div>

        <aside class="sc-single-side">
            <!-- نویسنده -->
            <div class="card sc-author-card">
                <a class="sc-author-top" href="<?= e(url('/@' . ($s['author_username'] ?? ''))) ?>">
                    <?php if (!empty($s['author_avatar'])): ?>
                        <img class="sc-author-avatar" src="<?= e(media_url($s['author_avatar'])) ?>" alt="">
                    <?php else: ?>
                        <span class="sc-author-avatar sc-author-avatar--ph"><?= e(mb_substr((string) ($s['author_name'] ?? '؟'), 0, 1)) ?></span>
                    <?php endif; ?>
                    <div>
                        <div class="sc-author-name"><?= e($s['author_name'] ?? '') ?></div>
                        <?php if (!empty($s['author_username'])): ?><div class="muted">@<?= e($s['author_username']) ?></div><?php endif; ?>
                    </div>
                </a>
                <?php if (!empty($s['author_bio'])): ?><p class="sc-author-bio"><?= e($s['author_bio']) ?></p><?php endif; ?>
            </div>

            <?php if (!empty($tools)): ?>
                <div class="card sc-side-block">
                    <h3 class="sc-side-title">ساخته‌شده با</h3>
                    <div class="chip-row">
                        <?php foreach ($tools as $t): ?>
                            <a class="tool-chip" href="<?= e(url('/tools/' . rawurlencode($t['slug']))) ?>"><?= e($t['name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($stack)): ?>
                <div class="card sc-side-block">
                    <h3 class="sc-side-title">تکنولوژی</h3>
                    <div class="chip-row">
                        <?php foreach ($stack as $tech): ?><span class="tag-chip"><?= e($tech) ?></span><?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($s['live_demo_url'])): ?>
                <a class="btn btn-primary btn-block" href="<?= e($s['live_demo_url']) ?>" target="_blank" rel="noopener nofollow">مشاهدهٔ دموی زنده ↗</a>
            <?php endif; ?>

            <?php if ($isOwner): ?>
                <div class="card sc-side-block">
                    <h3 class="sc-side-title">مدیریت</h3>
                    <a class="btn btn-ghost btn-block" href="<?= e(url('/s/' . rawurlencode($showcaseSlug) . '/edit')) ?>">ویرایش</a>
                    <form method="post" action="<?= e(url('/s/' . rawurlencode($showcaseSlug) . '/delete')) ?>" onsubmit="return confirm('این شوکیس حذف شود؟')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-block cmt-link--danger">حذف شوکیس</button>
                    </form>
                </div>
            <?php elseif ($viewerId): ?>
                <details class="card sc-side-block sc-report">
                    <summary class="muted">گزارش این شوکیس</summary>
                    <form method="post" action="<?= e(url('/report')) ?>" class="cmt-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="target_type" value="post">
                        <input type="hidden" name="target_id" value="<?= (int) $s['id'] ?>">
                        <select name="reason">
                            <?php foreach (Report::REASONS as $rk => $rl): ?><option value="<?= e($rk) ?>"><?= e($rl) ?></option><?php endforeach; ?>
                        </select>
                        <textarea name="note" rows="2" maxlength="500" placeholder="توضیح (اختیاری)"></textarea>
                        <button type="submit" class="btn btn-sm">ارسال گزارش</button>
                    </form>
                </details>
            <?php endif; ?>

            <div class="sc-stats muted">
                <span>👁 <?= fa_digits((int) $s['views_count']) ?></span>
                <span>💬 <?= fa_digits((int) $s['comments_count']) ?></span>
                <span>★ <?= fa_digits((int) $s['bookmarks_count']) ?></span>
            </div>
        </aside>
    </div>
</article>
