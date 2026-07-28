<?php
/** صفحهٔ محصول — گالری، خرید سه‌گزینه‌ای، تب‌ها، کارت فروشنده */
$askOk   = flash('ask_ok');
$galleryLabels = [];
foreach ($images as $img) { $galleryLabels[] = $img['label']; }
if (empty($galleryLabels)) {
    // برچسب‌های پیش‌فرض گالری بر اساس دسته (تا صفحه خالی نباشد)
    $galleryLabels = ['نمای کلی', 'داشبورد', 'گزارش‌ها', 'تنظیمات'];
}
$evalCards = [
    ['title' => 'بررسی امنیت کد', 'key' => 'security_status', 'desc' => 'بررسی آسیب‌پذیری‌های امنیتی رایج و نحوهٔ نگه‌داری داده‌های حساس.'],
    ['title' => 'تست نصب',        'key' => 'install_status',  'desc' => 'نصب کامل روی محیط تست، از صفر تا راه‌اندازی، انجام و تأیید شده است.'],
    ['title' => 'کیفیت دیتابیس',  'key' => 'db_status',       'desc' => 'ساختار جداول و روابط داده‌ای مطابق استانداردهای پایدار بررسی شده.'],
    ['title' => 'مستندات',        'key' => 'docs_status',     'desc' => 'راهنمای نصب، تنظیمات و استفاده برای تیم فنی و کاربر نهایی موجود است.'],
];
?>

<?php include __DIR__ . '/../partials/flash.php'; ?>

<div class="container section">
    <nav class="breadcrumb">
        <a href="<?= e(url('/')) ?>">اینوتیکا</a> ←
        <a href="<?= e(url('/products?cat=' . rawurlencode($p['category_slug']))) ?>"><?= e($p['category_title']) ?></a> ←
        <span><?= e($p['title']) ?></span>
    </nav>

    <div class="product-layout">
        <!-- ستون راست: گالری + تب‌ها -->
        <div class="product-detail">
            <div class="gallery product-media--<?= e($p['category_slug']) ?>">
                <div class="gallery-main" id="galleryMain"><?= e($galleryLabels[0]) ?></div>
                <div class="gallery-thumbs">
                    <?php foreach ($galleryLabels as $i => $lbl): ?>
                        <span class="gallery-thumb<?= $i === 0 ? ' is-active' : '' ?>"><?= e($lbl) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($p['demo_url'])): ?>
                    <a href="<?= e($p['demo_url']) ?>" target="_blank" rel="noopener nofollow" class="demo-link">مشاهدهٔ دموی زنده ↗</a>
                <?php endif; ?>
            </div>

            <!-- تب‌ها (CSS-only) -->
            <div class="tabs">
                <input type="radio" name="ptab" id="tab-info" checked>
                <input type="radio" name="ptab" id="tab-eval">
                <input type="radio" name="ptab" id="tab-spec">
                <input type="radio" name="ptab" id="tab-reviews">
                <input type="radio" name="ptab" id="tab-ask">
                <div class="tab-bar">
                    <label for="tab-info">معرفی و امکانات</label>
                    <label for="tab-eval">گزارش ارزیابی فنی</label>
                    <label for="tab-spec">مشخصات فنی</label>
                    <label for="tab-reviews">نظرات خریداران</label>
                    <label for="tab-ask" id="ask">پرسش از فروشنده</label>
                </div>

                <!-- معرفی -->
                <div class="tab-panel tab-info">
                    <p class="product-desc"><?= e($p['description'] ?: $p['tagline']) ?></p>
                    <?php if (!empty($features)): ?>
                        <ul class="feature-list">
                            <?php foreach ($features as $ft): ?><li>＋ <?= e($ft) ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <!-- ارزیابی -->
                <div class="tab-panel tab-eval">
                    <div class="eval-grid">
                        <?php foreach ($evalCards as $ec):
                            $st = $eval[$ec['key']] ?? 'pending';
                            $ok = $st === 'passed';
                        ?>
                            <div class="eval-card">
                                <div class="eval-icon <?= $ok ? 'eval-icon--ok' : 'eval-icon--wait' ?>"><?= $ok ? '✓' : '…' ?></div>
                                <div>
                                    <h4><?= e($ec['title']) ?> <span class="eval-status"><?= e(EvaluationReport::statusLabel($st)) ?></span></h4>
                                    <p><?= e($ec['desc']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- مشخصات فنی -->
                <div class="tab-panel tab-spec">
                    <table class="spec-table">
                        <tr><th>پشتهٔ فنی</th><td><?= e($p['tech_stack'] ?: '—') ?></td></tr>
                        <tr><th>پایگاه‌داده</th><td><?= e($p['tech_db'] ?: '—') ?></td></tr>
                        <tr><th>حداقل منابع سرور</th><td><?= e($p['tech_server'] ?: '—') ?></td></tr>
                        <tr><th>استقرار</th><td><?= e(Product::hostingLabel($p['hosting'])) ?></td></tr>
                    </table>
                    <?php if (!empty($techReq)): ?>
                        <h4 class="spec-req-title">نیازمندی‌های نصب</h4>
                        <ul class="feature-list">
                            <?php foreach ($techReq as $r): ?><li>— <?= e($r) ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <!-- نظرات -->
                <div class="tab-panel tab-reviews">
                    <?php if (!empty($reviews)): ?>
                        <?php foreach ($reviews as $rv): ?>
                            <div class="review-item">
                                <div class="review-head">
                                    <strong><?= e($rv['reviewer_name']) ?></strong>
                                    <?php if (!empty($rv['reviewer_role'])): ?><span class="muted">· <?= e($rv['reviewer_role']) ?></span><?php endif; ?>
                                    <span class="review-rating">★ <?= fa_digits(number_format((float) $rv['rating'], 1)) ?></span>
                                    <?php if (!empty($rv['is_verified_purchase'])): ?><span class="verified-badge">خرید تأییدشده</span><?php endif; ?>
                                </div>
                                <p><?= e($rv['text']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="muted">هنوز نظر تأییدشده‌ای برای این محصول ثبت نشده است.</p>
                    <?php endif; ?>
                </div>

                <!-- پرسش از فروشنده -->
                <div class="tab-panel tab-ask">
                    <?php if ($askOk): ?>
                        <div class="alert alert-success">سوالت برای فروشنده ارسال شد. معمولاً ظرف ۲ ساعت پاسخ می‌گیری.</div>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('/product/' . rawurlencode($p['slug']) . '/ask')) ?>" class="ask-form">
                        <?= csrf_field() ?>
                        <div class="grid-2">
                            <label class="field"><span class="field-label">نام</span><input type="text" name="name" required></label>
                            <label class="field"><span class="field-label">موبایل</span><input type="tel" name="mobile" inputmode="numeric" placeholder="09xxxxxxxxx" required></label>
                        </div>
                        <label class="field"><span class="field-label">سؤال شما</span><textarea name="body" rows="4" required></textarea></label>
                        <button type="submit" class="btn btn-primary">ارسال سؤال</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ستون چپ: باکس خرید -->
        <aside class="buy-box">
            <div class="card">
                <span class="buy-cat"><?= e($p['category_title']) ?></span>
                <h1 class="buy-title"><?= e($p['title']) ?></h1>
                <div class="buy-rating">
                    <?php if ((float) $p['rating'] > 0): ?>
                        ★ <?= fa_digits(number_format((float) $p['rating'], 1)) ?>
                        <span class="muted">(<?= fa_digits($p['reviews_count']) ?> نظر تأییدشده)</span>
                    <?php else: ?>
                        <span class="muted">هنوز امتیازی ثبت نشده</span>
                    <?php endif; ?>
                </div>

                <form method="get" action="<?= e(url('/checkout')) ?>" class="buy-form">
                    <input type="hidden" name="product" value="<?= e($p['slug']) ?>">
                    <div class="pkg-list">
                        <?php foreach ($packages as $i => $pk): ?>
                            <label class="pkg">
                                <input type="radio" name="package" value="<?= e($pk['key']) ?>"<?= $i === 0 ? ' checked' : '' ?>>
                                <span class="pkg-body">
                                    <span class="pkg-head"><span class="pkg-label"><?= e($pk['label']) ?></span>
                                        <span class="pkg-price"><?= e($pk['prefix'] . toman_short($pk['price'])) ?></span></span>
                                    <span class="pkg-desc"><?= e($pk['desc']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($licenses)): ?>
                        <div class="lic-pick">
                            <span class="field-label">نوع لایسنس</span>
                            <div class="lic-chips">
                                <?php foreach ($licenses as $i => $lic): ?>
                                    <label class="chip chip--radio">
                                        <input type="radio" name="license" value="<?= e($lic['code']) ?>"<?= $i === 0 ? ' checked' : '' ?>>
                                        <?= e($lic['title']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">درخواست خرید</button>
                    <p class="buy-note">۳ ماه پشتیبانی رایگان همراه خرید</p>
                </form>

                <div class="trust-badges">
                    <?php foreach (['کد بررسی‌شده', 'نصب تست‌شده', 'هویت فروشنده تأییدشده'] as $tb): ?>
                        <span class="trust-badge">✓ <?= e($tb) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- کارت فروشنده -->
            <div class="card seller-card">
                <div class="seller-head">
                    <span class="seller-avatar"><?= e(mb_substr($p['seller_name'], 0, 1)) ?></span>
                    <div>
                        <strong><?= e($p['seller_name']) ?></strong>
                        <div class="muted">فروشندهٔ این محصول</div>
                    </div>
                </div>
                <a href="<?= e(url('/seller/' . rawurlencode($p['seller_slug']))) ?>" class="btn btn-ghost btn-block">مشاهدهٔ پروفایل ←</a>
            </div>
        </aside>
    </div>
</div>
