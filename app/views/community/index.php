<?php /** کامیونیتی — فهرست عمومی شوکیس‌ها */ ?>
<section class="hero">
    <div class="container hero-inner">
        <h1 class="hero-title">کامیونیتی</h1>
        <p class="hero-lead">شوکیس‌هایی که کاربران اینوتیکا ساخته و به اشتراک گذاشته‌اند.</p>
    </div>
</section>

<section class="container section">
    <?php if (!empty($showcases)): ?>
        <div class="how-grid how-grid--3">
            <?php foreach ($showcases as $s): ?>
                <div class="how-step card">
                    <?php if (!empty($s['screenshot'])): ?>
                        <img src="<?= e(asset($s['screenshot'])) ?>" alt="" style="width:100%;border-radius:8px;margin-bottom:10px">
                    <?php endif; ?>
                    <h3><?= e($s['title']) ?></h3>
                    <?php if (!empty($s['tagline'])): ?><p><?= e($s['tagline']) ?></p><?php endif; ?>
                    <p class="muted">
                        <?php if (!empty($s['user_slug'])): ?>
                            <a href="<?= e(url('/@' . $s['user_slug'])) ?>">@<?= e($s['user_slug']) ?></a>
                        <?php else: ?>
                            <?= e($s['user_name']) ?>
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($s['demo_url'])): ?>
                        <a href="<?= e($s['demo_url']) ?>" target="_blank" rel="noopener">مشاهدهٔ دمو ←</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted">هنوز شوکیسی ثبت نشده است.</p>
    <?php endif; ?>
</section>
