<?php
/** صفحهٔ اختصاصی هر ابزار — /tools/{slug} */
$tabs = ['trending' => 'داغ', 'latest' => 'تازه‌ترین'];
$color = $tool['color'] ?? '#5B3DF6';
?>
<section class="hero hero--sm" style="--tool-color: <?= e($color) ?>">
    <div class="container hero-inner">
        <span class="hero-eyebrow">ابزار</span>
        <h1 class="hero-title">ساخته‌شده با <?= e($tool['name']) ?></h1>
        <?php if (!empty($tool['description'])): ?><p class="hero-sub"><?= e($tool['description']) ?></p><?php endif; ?>
    </div>
</section>

<div class="container section">
    <div class="sc-toolbar">
        <nav class="sc-tabs">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= e(url('/tools/' . rawurlencode($tool['slug']) . '?tab=' . $key)) ?>"
                   class="sc-tab<?= $tab === $key ? ' is-active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <a href="<?= e(url('/community')) ?>" class="muted">← همهٔ کامیونیتی</a>
    </div>

    <?php if (!empty($items)): ?>
        <div class="sc-grid">
            <?php foreach ($items as $card): $return = url('/tools/' . $tool['slug'] . '?tab=' . $tab); include __DIR__ . '/../partials/showcase_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="<?= e(url('/tools/' . rawurlencode($tool['slug']) . '?tab=' . $tab . '&page=' . $i)) ?>"
                       class="page-link<?= $i === $page ? ' is-active' : '' ?>"><?= fa_digits($i) ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="card empty-state"><p>هنوز شوکیسی با این ابزار ثبت نشده است.</p></div>
    <?php endif; ?>
</div>
