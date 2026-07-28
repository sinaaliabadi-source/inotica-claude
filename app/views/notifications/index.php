<?php
/** فهرست اعلان‌ها — /notifications */
?>
<div class="container section">
    <h1 class="page-title">اعلان‌ها</h1>

    <?php if (!empty($items)): ?>
        <div class="notif-list card">
            <?php foreach ($items as $n): ?>
                <?php
                    $actorName = $n['actor_name'] ?? 'یک کاربر';
                    $link = '#';
                    if ($n['type'] === Notification::TYPE_FOLLOW && !empty($n['actor_username'])) {
                        $link = url('/@' . $n['actor_username']);
                    } elseif ($n['target_type'] === 'post' && $n['target_id']) {
                        $p = Showcase::find((int) $n['target_id']);
                        $link = $p ? url('/s/' . $p['slug']) : '#';
                    }
                ?>
                <a class="notif-item<?= (int) $n['is_read'] === 0 ? ' is-unread' : '' ?>" href="<?= e($link) ?>">
                    <span class="notif-avatar">
                        <?php if (!empty($n['actor_avatar'])): ?><img src="<?= e(media_url($n['actor_avatar'])) ?>" alt=""><?php else: ?><span class="notif-avatar-ph"><?= e(mb_substr((string) $actorName, 0, 1)) ?></span><?php endif; ?>
                    </span>
                    <span class="notif-text">
                        <b><?= e($actorName) ?></b> <?= e(Notification::typeText($n['type'])) ?>
                        <?php if (!empty($n['data']) && $n['type'] !== Notification::TYPE_FOLLOW): ?>
                            <span class="muted">«<?= e($n['data']) ?>»</span>
                        <?php endif; ?>
                    </span>
                    <span class="notif-time muted"><?= e(jdate('j M Y', $n['created_at'])) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card empty-state"><p>هنوز اعلانی ندارید.</p></div>
    <?php endif; ?>
</div>
