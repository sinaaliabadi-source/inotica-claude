<?php
/** کارت نیاز سیستم‌یاب — انتظار: $nd (ردیف needs) */
$statusClass = [
    'open'      => 'need-status--open',
    'reviewing' => 'need-status--reviewing',
    'building'  => 'need-status--building',
][$nd['status']] ?? 'need-status--open';
$budget = '';
if ($nd['budget_min'] !== null && $nd['budget_max'] !== null) {
    $budget = fa_digits($nd['budget_min']) . ' تا ' . fa_digits($nd['budget_max']) . ' میلیون';
} elseif ($nd['budget_min'] !== null) {
    $budget = 'بالای ' . fa_digits($nd['budget_min']) . ' میلیون';
} else {
    $budget = 'توافقی';
}
?>
<div class="need-card" id="need-<?= (int) $nd['id'] ?>">
    <div class="need-card-head">
        <h3 class="need-title"><?= e($nd['title']) ?></h3>
        <span class="need-status <?= $statusClass ?>"><?= e(Need::statusLabel($nd['status'])) ?></span>
    </div>
    <?php if (!empty($nd['biz_type'])): ?>
        <div class="need-biz"><?= e($nd['biz_type']) ?></div>
    <?php endif; ?>
    <p class="need-oneliner"><?= e($nd['oneliner'] ?? '') ?></p>
    <div class="need-meta">
        <span>بودجه: <?= e($budget) ?></span>
        <span><?= fa_digits($nd['proposals_count']) ?> پیشنهاد</span>
        <?php if (!empty($nd['deadline_text'])): ?>
            <span>مهلت: <?= e($nd['deadline_text']) ?></span>
        <?php endif; ?>
    </div>

    <details class="need-proposal">
        <summary class="btn btn-ghost btn-sm">ارسال پیشنهاد</summary>
        <form method="post" action="<?= e(url('/sistemyab/proposal/' . rawurlencode($nd['slug']))) ?>" class="proposal-form">
            <?= csrf_field() ?>
            <div class="grid-2">
                <label class="field"><span class="field-label">نام سازنده</span>
                    <input type="text" name="builder_name" required></label>
                <label class="field"><span class="field-label">موبایل</span>
                    <input type="tel" name="builder_mobile" inputmode="numeric" placeholder="09xxxxxxxxx" required></label>
            </div>
            <div class="grid-2">
                <label class="field"><span class="field-label">قیمت پیشنهادی (تومان)</span>
                    <input type="text" name="price" inputmode="numeric"></label>
                <label class="field"><span class="field-label">زمان تحویل</span>
                    <input type="text" name="duration" placeholder="مثلاً ۳ هفته"></label>
            </div>
            <label class="field"><span class="field-label">توضیح پیشنهاد</span>
                <textarea name="message" rows="3" required></textarea></label>
            <button type="submit" class="btn btn-primary btn-sm">ارسال پیشنهاد</button>
        </form>
    </details>
</div>
