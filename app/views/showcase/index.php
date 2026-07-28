<?php
/** فید کامیونیتی — تب‌های Trending/Latest/Following + فیلتر ابزار */
$tabs = ['trending' => 'داغ', 'latest' => 'تازه‌ترین', 'following' => 'دنبال‌شده‌ها'];
$toolSlug = $activeTool['slug'] ?? '';
$tabHref = function (string $t) use ($toolSlug) {
    $q = 'tab=' . $t . ($toolSlug !== '' ? '&tool=' . rawurlencode($toolSlug) : '');
    return url('/community?' . $q);
};
?>
<section class="hero hero--sm">
    <div class="container hero-inner">
        <span class="hero-eyebrow">کامیونیتی وایب‌کدرها</span>
        <h1 class="hero-title">ساخته‌هایت را با AI به نمایش بگذار</h1>
        <p class="hero-sub">شوکیس بساز، آپ‌ووت بگیر، و ببین بقیه با Claude، Cursor و بقیهٔ ابزارها چه می‌سازند.</p>
        <a href="<?= e(url('/s/create')) ?>" class="btn btn-accent">+ ثبت شوکیس تازه</a>
    </div>
</section>

<div class="container section">
    <div class="sc-toolbar">
        <nav class="sc-tabs">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= e($tabHref($key)) ?>" class="sc-tab<?= $tab === $key ? ' is-active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="sc-tool-filter">
        <a href="<?= e(url('/community?tab=' . $tab)) ?>" class="tool-chip<?= $toolSlug === '' ? ' is-active' : '' ?>">همه</a>
        <?php foreach ($allTools as $t): ?>
            <a href="<?= e(url('/community?tab=' . $tab . '&tool=' . rawurlencode($t['slug']))) ?>"
               class="tool-chip<?= $toolSlug === $t['slug'] ? ' is-active' : '' ?>"><?= e($t['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($items)): ?>
        <div class="sc-grid">
            <?php foreach ($items as $card): $return = url('/community?tab=' . $tab . ($toolSlug !== '' ? '&tool=' . $toolSlug : '')); include __DIR__ . '/../partials/showcase_card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="<?= e($tabHref($tab) . '&page=' . $i) ?>" class="page-link<?= $i === $page ? ' is-active' : '' ?>"><?= fa_digits($i) ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="card empty-state">
            <?php if ($tab === 'following'): ?>
                <p>هنوز کسی را دنبال نکرده‌اید یا دنبال‌شده‌ها شوکیسی ندارند.</p>
            <?php else: ?>
                <p>هنوز شوکیسی اینجا نیست. <a href="<?= e(url('/s/create')) ?>">اولین نفر باش!</a></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
