<?php
/** پروفایل عمومی — /@username */
$u = $profileUser;
$avatar = media_url($u['avatar'] ?? '');
$specialties = array_filter(array_map('trim', preg_split('/[،,]/u', (string) ($u['specialties'] ?? '')) ?: []));
?>
<div class="container section">
    <header class="profile-head card">
        <div class="profile-id">
            <?php if ($avatar !== ''): ?>
                <img class="profile-avatar" src="<?= e($avatar) ?>" alt="">
            <?php else: ?>
                <span class="profile-avatar profile-avatar--ph"><?= e(mb_substr((string) $u['name'], 0, 1)) ?></span>
            <?php endif; ?>
            <div class="profile-id-text">
                <h1 class="profile-name"><?= e($u['name']) ?></h1>
                <div class="muted">@<?= e($u['username']) ?></div>
                <?php if (!empty($u['bio'])): ?><p class="profile-bio"><?= e($u['bio']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="profile-side">
            <?php if ($isSelf): ?>
                <a class="btn btn-ghost" href="<?= e(url('/settings/profile')) ?>">ویرایش پروفایل</a>
            <?php elseif ($canFollow): ?>
                <form method="post" action="<?= e(url('/users/' . (int) $u['id'] . '/follow')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn <?= $isFollowing ? 'btn-ghost' : 'btn-accent' ?>"><?= $isFollowing ? 'دنبال‌شده ✓' : '+ دنبال کردن' ?></button>
                </form>
            <?php else: ?>
                <a class="btn btn-accent" href="<?= e(url('/login')) ?>">+ دنبال کردن</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="profile-stats">
        <div class="profile-stat"><b><?= fa_digits((int) $u['showcases_count']) ?></b><span>شوکیس</span></div>
        <div class="profile-stat"><b><?= fa_digits((int) $u['followers_count']) ?></b><span>فالوور</span></div>
        <div class="profile-stat"><b><?= fa_digits((int) $u['following_count']) ?></b><span>دنبال‌شده</span></div>
        <div class="profile-stat"><b><?= fa_digits((int) $u['upvotes_received_count']) ?></b><span>آپ‌ووت</span></div>
    </div>

    <?php if (!empty($tools) || !empty($specialties) || !empty($u['website']) || !empty($u['twitter']) || !empty($u['github']) || !empty($u['discord'])): ?>
        <div class="card profile-about">
            <?php if (!empty($tools)): ?>
                <div class="profile-about-block">
                    <span class="sc-side-title">ابزارها</span>
                    <div class="chip-row">
                        <?php foreach ($tools as $t): ?><a class="tool-chip" href="<?= e(url('/tools/' . rawurlencode($t['slug']))) ?>"><?= e($t['name']) ?></a><?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($specialties)): ?>
                <div class="profile-about-block">
                    <span class="sc-side-title">تخصص‌ها</span>
                    <div class="chip-row"><?php foreach ($specialties as $sp): ?><span class="tag-chip"><?= e($sp) ?></span><?php endforeach; ?></div>
                </div>
            <?php endif; ?>
            <div class="profile-links">
                <?php if (!empty($u['website'])): ?><a href="<?= e($u['website']) ?>" target="_blank" rel="noopener nofollow">🌐 وب‌سایت</a><?php endif; ?>
                <?php if (!empty($u['twitter'])): ?><a href="https://twitter.com/<?= e($u['twitter']) ?>" target="_blank" rel="noopener nofollow">🐦 <?= e($u['twitter']) ?></a><?php endif; ?>
                <?php if (!empty($u['github'])): ?><a href="https://github.com/<?= e($u['github']) ?>" target="_blank" rel="noopener nofollow">🐙 <?= e($u['github']) ?></a><?php endif; ?>
                <?php if (!empty($u['discord'])): ?><span>💬 <?= e($u['discord']) ?></span><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <h2 class="sc-section-title">شوکیس‌ها</h2>
    <?php if (!empty($showcases)): ?>
        <div class="sc-grid">
            <?php foreach ($showcases as $card):
                $card['author_username'] = $u['username'];
                $card['author_name']     = $u['name'];
                $card['author_avatar']   = $u['avatar'];
                $return = url('/@' . $u['username']);
                include __DIR__ . '/../partials/showcase_card.php';
            endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card empty-state"><p><?= $isSelf ? 'هنوز شوکیسی نساخته‌ای.' : 'هنوز شوکیسی منتشر نکرده است.' ?></p>
            <?php if ($isSelf): ?><a class="btn btn-accent" href="<?= e(url('/s/create')) ?>">+ اولین شوکیس</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>
