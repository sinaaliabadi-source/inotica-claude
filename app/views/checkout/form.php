<?php /** فرم ثبت سفارش (بدون ثبت‌نام) */ ?>
<?php include __DIR__ . '/../partials/flash.php'; ?>

<div class="container section">
    <nav class="breadcrumb">
        <a href="<?= e(url('/')) ?>">اینوتیکا</a> ←
        <a href="<?= e(url('/product/' . rawurlencode($p['slug']))) ?>"><?= e($p['title']) ?></a> ←
        <span>ثبت سفارش</span>
    </nav>

    <div class="checkout-layout">
        <form method="post" action="<?= e(url('/checkout')) ?>" class="card checkout-form">
            <?= csrf_field() ?>
            <input type="hidden" name="product" value="<?= e($p['slug']) ?>">

            <h1 class="checkout-title">ثبت سفارش «<?= e($p['title']) ?>»</h1>

            <div class="field-group">
                <span class="field-label">بستهٔ خرید</span>
                <div class="pkg-list">
                    <?php foreach ($packages as $i => $pk): ?>
                        <label class="pkg">
                            <input type="radio" name="package" value="<?= e($pk['key']) ?>"<?= $pk['key'] === $sel['package'] ? ' checked' : ($i === 0 && !in_array($sel['package'], array_column($packages, 'key'), true) ? ' checked' : '') ?>>
                            <span class="pkg-body">
                                <span class="pkg-head"><span class="pkg-label"><?= e($pk['label']) ?></span>
                                    <span class="pkg-price"><?= e($pk['prefix'] . toman_short($pk['price'])) ?></span></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (!empty($licenses)): ?>
                <div class="field-group">
                    <span class="field-label">نوع لایسنس</span>
                    <div class="lic-chips">
                        <?php foreach ($licenses as $i => $lic): ?>
                            <label class="chip chip--radio">
                                <input type="radio" name="license" value="<?= e($lic['code']) ?>"<?= $lic['code'] === $sel['license'] || $i === 0 ? ' checked' : '' ?>>
                                <?= e($lic['title']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="field-group">
                <span class="field-label">اطلاعات خریدار</span>
                <div class="grid-2">
                    <label class="field"><span class="field-label">نام و نام خانوادگی</span>
                        <input type="text" name="buyer_name" value="<?= old('buyer_name') ?>" required></label>
                    <label class="field"><span class="field-label">موبایل</span>
                        <input type="tel" name="buyer_mobile" inputmode="numeric" value="<?= old('buyer_mobile') ?>" placeholder="09xxxxxxxxx" required></label>
                </div>
                <label class="field"><span class="field-label">ایمیل (برای ارسال لینک دانلود)</span>
                    <input type="email" name="buyer_email" value="<?= old('buyer_email') ?>" placeholder="you@example.com"></label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">پرداخت و دریافت لایسنس</button>
            <p class="buy-note">پس از پرداخت موفق، کلید لایسنس و لینک دانلود بلافاصله نمایش داده می‌شود.</p>
        </form>

        <aside class="checkout-aside card">
            <div class="product-media--<?= e($p['category_slug']) ?> checkout-media"><?= e($p['category_title']) ?></div>
            <h3><?= e($p['title']) ?></h3>
            <p class="muted"><?= e($p['tagline']) ?></p>
            <div class="checkout-trust">
                <span class="trust-badge">✓ کد بررسی‌شده</span>
                <span class="trust-badge">✓ ۳ ماه پشتیبانی</span>
                <span class="trust-badge">✓ ضمانت بازگشت</span>
            </div>
        </aside>
    </div>
</div>
