<?php /** شوکیس‌های ذخیره‌شده — /bookmarks */ ?>
<div class="container section">
    <h1 class="page-title">ذخیره‌شده‌ها</h1>
    <?php if (!empty($items)): ?>
        <div class="sc-grid">
            <?php foreach ($items as $card): $return = url('/bookmarks'); include __DIR__ . '/../partials/showcase_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card empty-state"><p>هنوز شوکیسی ذخیره نکرده‌اید. روی ☆ در صفحهٔ هر شوکیس بزنید.</p></div>
    <?php endif; ?>
</div>
