<?php
/** لیست محصولات با فیلتر امن روی GET */
$f      = $filters;
$items  = $result['items'];
$total  = $result['total'];
$pages  = $result['pages'];
$page   = $result['page'];
$maxCap = 60000000; // سقف اسلایدر قیمت (تومان)
$curMax = ($f['max_price'] !== '' && $f['max_price'] !== null) ? (int) $f['max_price'] : $maxCap;
$sorts  = ['popular' => 'پرفروش‌ترین', 'cheap' => 'ارزان‌ترین', 'expensive' => 'گران‌ترین', 'rating' => 'بالاترین امتیاز', 'newest' => 'جدیدترین'];
$in = fn(array $arr, $v) => in_array($v, $arr, true);
?>

<?php include __DIR__ . '/../partials/flash.php'; ?>

<div class="container section list-layout">

    <!-- سایدبار فیلترها -->
    <aside class="filters">
        <form method="get" action="<?= e(url('/products')) ?>" class="filter-form">
            <?php if ($f['q'] !== ''): ?>
                <input type="hidden" name="q" value="<?= e($f['q']) ?>">
            <?php endif; ?>

            <div class="filter-head">
                <span>فیلترها</span>
                <a href="<?= e(url('/products')) ?>" class="filter-reset">پاک کردن</a>
            </div>

            <div class="filter-block">
                <span class="filter-label">دسته</span>
                <div class="filter-chips">
                    <a class="chip<?= $f['category'] === '' ? ' chip--active' : '' ?>" href="<?= e(url('/products')) ?>">همه</a>
                    <?php foreach ($categories as $c): ?>
                        <a class="chip<?= $f['category'] === $c['slug'] ? ' chip--active' : '' ?>"
                           href="<?= e(url('/products?cat=' . rawurlencode($c['slug']))) ?>"><?= e($c['title']) ?></a>
                    <?php endforeach; ?>
                </div>
                <?php if ($f['category'] !== ''): ?>
                    <input type="hidden" name="cat" value="<?= e($f['category']) ?>">
                <?php endif; ?>
            </div>

            <div class="filter-block">
                <label class="filter-label" for="mp">حداکثر قیمت: <span id="mpv"><?= e(toman_short($curMax)) ?></span></label>
                <input type="range" id="mp" name="max_price" min="5000000" max="<?= $maxCap ?>" step="1000000" value="<?= (int) $curMax ?>">
            </div>

            <div class="filter-block">
                <span class="filter-label">سطح ارزیابی</span>
                <?php foreach (Product::EVAL_LABELS as $k => $label): ?>
                    <label class="check"><input type="checkbox" name="eval[]" value="<?= e($k) ?>"<?= $in($f['eval'], $k) ? ' checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </div>

            <div class="filter-block">
                <span class="filter-label">نوع لایسنس</span>
                <?php foreach (['personal' => 'شخصی', 'commercial' => 'تجاری', 'agency' => 'آژانسی'] as $k => $label): ?>
                    <label class="check"><input type="checkbox" name="license[]" value="<?= e($k) ?>"<?= $in($f['license'], $k) ? ' checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </div>

            <div class="filter-block">
                <span class="filter-label">استقرار</span>
                <?php foreach (Product::HOSTING_LABELS as $k => $label): ?>
                    <label class="check"><input type="checkbox" name="hosting[]" value="<?= e($k) ?>"<?= $in($f['hosting'], $k) ? ' checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
                <label class="check"><input type="checkbox" name="no_install" value="1"<?= !empty($f['no_install']) ? ' checked' : '' ?>> فقط بدون نیاز به نصب</label>
            </div>

            <div class="filter-block">
                <label class="filter-label" for="mr">حداقل امتیاز: <span id="mrv"><?= fa_digits(number_format((float) ($f['min_rating'] ?: 0), 1)) ?></span></label>
                <input type="range" id="mr" name="min_rating" min="0" max="5" step="0.5" value="<?= e((string) ($f['min_rating'] ?: 0)) ?>">
            </div>

            <?php if ($f['sort'] !== 'popular'): ?><input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><?php endif; ?>
            <button type="submit" class="btn btn-primary btn-block">اعمال فیلتر</button>
        </form>
    </aside>

    <!-- نتایج -->
    <div class="list-main">
        <div class="list-toolbar">
            <span class="result-count"><?= fa_digits($total) ?> نتیجه</span>
            <form method="get" action="<?= e(url('/products')) ?>" class="sort-form" id="sortForm">
                <?php foreach (['cat' => $f['category'], 'q' => $f['q'], 'max_price' => $f['max_price'], 'min_rating' => $f['min_rating']] as $k => $v): ?>
                    <?php if ($v !== '' && $v !== null): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endif; ?>
                <?php endforeach; ?>
                <?php foreach (['eval', 'license', 'hosting'] as $mk): foreach ($f[$mk] as $mv): ?>
                    <input type="hidden" name="<?= e($mk) ?>[]" value="<?= e($mv) ?>">
                <?php endforeach; endforeach; ?>
                <?php if (!empty($f['no_install'])): ?><input type="hidden" name="no_install" value="1"><?php endif; ?>
                <label>مرتب‌سازی:
                    <select name="sort" onchange="document.getElementById('sortForm').submit()">
                        <?php foreach ($sorts as $k => $label): ?>
                            <option value="<?= e($k) ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </form>
        </div>

        <?php if (!empty($items)): ?>
            <div class="product-grid">
                <?php foreach ($items as $prod): ?>
                    <?php include __DIR__ . '/../partials/product_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="pagination">
                    <?php
                    parse_str((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY), $qs);
                    for ($i = 1; $i <= $pages; $i++):
                        $qs['page'] = $i;
                        $href = url('/products?' . http_build_query($qs));
                    ?>
                        <a class="page-link<?= $i === $page ? ' is-active' : '' ?>" href="<?= e($href) ?>"><?= fa_digits($i) ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="card empty-state">
                <h3>چیزی که می‌خواستی پیدا نشد؟</h3>
                <p>در سیستم‌یاب ثبتش کن تا سازنده‌های اینوتیکا برایت بسازنش.</p>
                <a href="<?= e(url('/sistemyab')) ?>" class="btn btn-primary">ثبت نیاز در سیستم‌یاب</a>
            </div>
        <?php endif; ?>
    </div>
</div>
