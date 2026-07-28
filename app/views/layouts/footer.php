<?php /** footer عمومی — منطبق با پروتوتایپ */ ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <div class="brand">
                <span class="brand-mark">i</span>
                <span class="brand-text">
                    <span class="brand-name brand-name--light">اینوتیکا</span>
                    <span class="brand-domain">inotica.com</span>
                </span>
            </div>
            <p class="footer-tagline">بازار تبدیل ساخته‌های خام به سیستم‌های قابل اتکا</p>
        </div>

        <nav class="footer-links">
            <a href="<?= e(url('/products')) ?>">محصولات</a>
            <a href="<?= e(url('/sistemyab')) ?>">سیستم‌یاب</a>
            <a href="<?= e(url('/news')) ?>">تازه‌ها</a>
            <a href="<?= e(url('/become-seller')) ?>">فروشنده شو</a>
            <a href="<?= e(url('/order/track')) ?>">پیگیری سفارش</a>
            <?php foreach (Page::publishedForFooter() as $fp): ?>
                <a href="<?= e(url('/page/' . $fp['slug'])) ?>"><?= e($fp['title']) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php $latestPosts = Post::latest(3); ?>
        <?php if (!empty($latestPosts)): ?>
            <div class="footer-news">
                <span class="footer-news-title">تازه‌ها</span>
                <?php foreach ($latestPosts as $lp): ?>
                    <a href="<?= e(url('/news/' . $lp['slug'])) ?>"><?= e($lp['title']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="footer-bottom container">
        © <?= fa_digits(jdate('Y')) ?> اینوتیکا — هیچ سیستمی نباید دوباره از صفر ساخته بشه
    </div>
</footer>
<noscript><style>[data-step][hidden]{display:block!important}[data-next],[data-prev]{display:none!important}</style></noscript>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
