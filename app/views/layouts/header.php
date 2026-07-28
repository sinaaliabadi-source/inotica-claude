<?php
/** header عمومی — منطبق با پروتوتایپ اینوتیکا (RTL) + ناوبری کامیونیتی (فاز ۱) */
$nav_active = $nav_active ?? '';
$pageTitle  = $title ?? 'اینوتیکا';
$menu = [
    'home'          => ['label' => 'خانه',        'href' => url('/')],
    'community'     => ['label' => 'کامیونیتی',    'href' => url('/community')],
    'products'      => ['label' => 'محصولات',      'href' => url('/products')],
    'sistemyab'     => ['label' => 'سیستم‌یاب',    'href' => url('/sistemyab')],
    'news'          => ['label' => 'تازه‌ها',      'href' => url('/news')],
];
$__authed  = Auth::check();
$__me      = $__authed ? Auth::user() : null;
$__unread  = $__authed ? Notification::unreadCount((int) Auth::id()) : 0;
$__meRow   = $__authed ? User::find((int) Auth::id()) : null;
$__myUser  = $__meRow['username'] ?? null;
$__myAvatar= $__meRow['avatar'] ?? null;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <?php if (!empty($metaDescription ?? '')): ?><meta name="description" content="<?= e($metaDescription) ?>"><?php endif; ?>
    <meta name="theme-color" content="#5B3DF6">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand-mark">i</span>
            <span class="brand-text">
                <span class="brand-name">اینوتیکا</span>
                <span class="brand-domain">inotica.com</span>
            </span>
        </a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle" hidden>
        <label for="nav-toggle" class="nav-burger" aria-label="منو">
            <span></span><span></span><span></span>
        </label>

        <nav class="main-nav">
            <?php foreach ($menu as $key => $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="nav-link<?= $nav_active === $key ? ' is-active' : '' ?>"><?= e($item['label']) ?></a>
            <?php endforeach; ?>

            <?php if ($__authed): ?>
                <a href="<?= e(url('/notifications')) ?>" class="nav-link nav-bell" aria-label="اعلان‌ها">
                    🔔<?php if ($__unread > 0): ?><span class="notif-badge"><?= fa_digits($__unread > 99 ? '99+' : $__unread) ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('/s/create')) ?>" class="btn btn-accent nav-cta">+ ثبت شوکیس</a>
                <a href="<?= e($__myUser ? url('/@' . $__myUser) : url('/settings/profile')) ?>" class="nav-link nav-me">
                    <?php if ($__myAvatar): ?><img class="nav-avatar" src="<?= e(media_url($__myAvatar)) ?>" alt=""><?php else: ?><span class="nav-avatar nav-avatar--ph"><?= e(mb_substr((string) ($__me['name'] ?? '؟'), 0, 1)) ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('/logout')) ?>" class="nav-link nav-logout">خروج</a>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>" class="nav-link">ورود</a>
                <a href="<?= e(url('/register')) ?>" class="btn btn-accent nav-cta">عضویت</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="site-main">
<?php if ($__ok = flash('community_ok')): ?>
    <div class="container" style="margin-top:16px"><div class="alert alert-success"><?= e($__ok) ?></div></div>
<?php endif; ?>
<?php if ($__er = flash('error')): ?>
    <div class="container" style="margin-top:16px"><div class="alert alert-error"><?= e($__er) ?></div></div>
<?php endif; ?>
