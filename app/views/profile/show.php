<?php /** پروفایل عمومی کاربر و شوکیس‌های او */ ?>
<section class="hero">
    <div class="container hero-inner">
        <h1 class="hero-title"><?= e($profileUser['name']) ?></h1>
        <p class="hero-lead">@<?= e($profileUser['slug']) ?></p>
    </div>
</section>

<section class="container section">
    <h2>شوکیس‌ها</h2>
    <?php if (!empty($showcases)): ?>
        <div class="how-grid how-grid--3">
            <?php foreach ($showcases as $s): ?>
                <div class="how-step card">
                    <?php if (!empty($s['screenshot'])): ?>
                        <img src="<?= e(asset($s['screenshot'])) ?>" alt="" style="width:100%;border-radius:8px;margin-bottom:10px">
                    <?php endif; ?>
                    <h3><?= e($s['title']) ?></h3>
                    <?php if (!empty($s['tagline'])): ?><p><?= e($s['tagline']) ?></p><?php endif; ?>
                    <?php if (!empty($s['demo_url'])): ?>
                        <a href="<?= e($s['demo_url']) ?>" target="_blank" rel="noopener">مشاهدهٔ دمو ←</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted">این کاربر هنوز شوکیسی ثبت نکرده است.</p>
    <?php endif; ?>
</section>
