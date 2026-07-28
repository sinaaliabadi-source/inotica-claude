<?php /** فهرست عمومی تازه‌ها */ ?>
<section class="hero hero--sm">
    <div class="container hero-inner">
        <span class="hero-eyebrow">تازه‌ها</span>
        <h1 class="hero-title">آخرین مطالب و اخبار اینوتیکا</h1>
    </div>
</section>

<div class="container section">
    <?php if (!empty($posts)): ?>
        <div class="news-grid">
            <?php foreach ($posts as $p): ?>
                <article class="card news-card">
                    <?php if (!empty($p['cover_image'])): ?>
                        <a href="<?= e(url('/news/' . $p['slug'])) ?>"><img class="news-cover" src="<?= e($p['cover_image']) ?>" alt="<?= e($p['title']) ?>"></a>
                    <?php endif; ?>
                    <div class="news-body">
                        <h2 class="news-title"><a href="<?= e(url('/news/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h2>
                        <div class="news-meta muted"><?= jdate('j M Y', $p['published_at'] ?: $p['created_at']) ?></div>
                        <?php if (!empty($p['excerpt'])): ?><p class="news-excerpt"><?= e($p['excerpt']) ?></p><?php endif; ?>
                        <a href="<?= e(url('/news/' . $p['slug'])) ?>" class="read-more">ادامه ←</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="<?= e(url('/news?page=' . $i)) ?>" class="page-link<?= $i === $page ? ' is-active' : '' ?>"><?= fa_digits($i) ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="card empty-state"><p>هنوز مطلبی منتشر نشده است.</p></div>
    <?php endif; ?>
</div>
