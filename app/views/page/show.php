<?php /** نمایش عمومی یک صفحهٔ CMS — body قبلاً با Html::clean پاک شده است */ ?>
<section class="section">
    <div class="container prose-container">
        <article class="card prose">
            <h1 class="page-title"><?= e($page['title']) ?></h1>
            <div class="prose-body">
                <?= $page['body'] // امن: در سمت ادمین با Html::clean پاک شده ?>
            </div>
        </article>
    </div>
</section>
