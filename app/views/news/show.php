<?php /** نمایش عمومی یک مطلب تازه‌ها — body با Html::clean پاک شده است */ ?>
<section class="section">
    <div class="container prose-container">
        <p class="back-link"><a href="<?= e(url('/news')) ?>">→ بازگشت به تازه‌ها</a></p>
        <article class="card prose">
            <h1 class="page-title"><?= e($post['title']) ?></h1>
            <div class="news-meta muted"><?= jdate('j M Y', $post['published_at'] ?: $post['created_at']) ?></div>
            <?php if (!empty($post['cover_image'])): ?>
                <img class="news-cover news-cover--lg" src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>">
            <?php endif; ?>
            <div class="prose-body">
                <?= $post['body'] // امن: با Html::clean پاک شده ?>
            </div>
        </article>
    </div>
</section>
