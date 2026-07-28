<?php
/** کارت محصول — انتظار: $prod (ردیف محصول با category_title, seller_name, ...) */
$evalClass = [
    'audited'    => 'badge-eval--audited',
    'tested'     => 'badge-eval--tested',
    'unverified' => 'badge-eval--unverified',
][$prod['eval_level']] ?? 'badge-eval--unverified';
?>
<a class="product-card" href="<?= e(url('/product/' . rawurlencode($prod['slug']))) ?>">
    <div class="product-card-media product-media--<?= e($prod['category_slug'] ?? 'crm') ?>">
        <span class="product-cat-chip"><?= e($prod['category_title']) ?></span>
    </div>
    <div class="product-card-body">
        <h3 class="product-card-title"><?= e($prod['title']) ?></h3>
        <p class="product-card-tagline"><?= e($prod['tagline']) ?></p>
        <div class="product-card-meta">
            <span class="badge-eval <?= $evalClass ?>"><?= e(Product::evalLabel($prod['eval_level'])) ?></span>
            <?php if ((float) $prod['rating'] > 0): ?>
                <span class="product-rating">★ <?= fa_digits(number_format((float) $prod['rating'], 1)) ?></span>
            <?php endif; ?>
        </div>
        <div class="product-card-foot">
            <span class="product-price"><?= e(toman_short($prod['price_file'])) ?></span>
            <span class="product-seller"><?= e($prod['seller_name']) ?></span>
        </div>
    </div>
</a>
