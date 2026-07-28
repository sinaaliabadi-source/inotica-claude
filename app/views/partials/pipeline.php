<?php
/**
 * پایپ‌لاین مرحله‌ای — انتظار: $steps (n, label, hasArrow, special?)
 */
$steps = $steps ?? [];
?>
<div class="pipeline">
    <?php foreach ($steps as $st): ?>
        <div class="pipeline-step<?= !empty($st['special']) ? ' is-special' : '' ?>">
            <div class="pipeline-num"><?= e($st['n']) ?></div>
            <div class="pipeline-label"><?= e($st['label']) ?></div>
        </div>
        <?php if (!empty($st['hasArrow'])): ?>
            <div class="pipeline-arrow">←</div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
