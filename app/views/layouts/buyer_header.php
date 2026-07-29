<?php
/** header پنل خریدار — سایدبار راست، هم‌سبک پنل ادمین */
$buyer_active = $buyer_active ?? '';
$u = Auth::user();
$buyerMenu = [
    'dashboard' => ['label' => 'داشبورد',            'href' => url('/buyer/dashboard')],
    'orders'    => ['label' => 'سفارش‌های من',        'href' => url('/buyer/orders')],
    'downloads' => ['label' => 'دانلودها و لایسنس',   'href' => url('/buyer/downloads')],
    'needs'     => ['label' => 'نیازهای من',          'href' => url('/buyer/needs')],
    'showcases' => ['label' => 'شوکیس‌های من',        'href' => url('/s')],
    'notify'    => ['label' => 'اعلان‌ها',            'href' => url('/notifications')],
    'profile'   => ['label' => 'حساب کاربری',         'href' => url('/buyer/profile')],
];
$unreadCount = $u ? Notification::unreadCount((int) $u['id']) : 0;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'پنل کاربری') ?> — اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?= e(url('/')) ?>">
            <span class="brand-mark">i</span>
            <span class="brand-name brand-name--light">اینوتیکا</span>
        </a>
        <nav class="admin-nav">
            <?php foreach ($buyerMenu as $key => $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="admin-nav-link<?= $buyer_active === $key ? ' is-active' : '' ?>"><?= e($item['label']) ?><?= ($key === 'notify' && $unreadCount > 0) ? ' (' . fa_digits($unreadCount) . ')' : '' ?></a>
            <?php endforeach; ?>
            <?php if (!empty($u['slug'])): ?>
                <a href="<?= e(url('/@' . $u['slug'])) ?>" class="admin-nav-link">پروفایل عمومی من</a>
            <?php endif; ?>
            <a href="<?= e(url('/')) ?>" class="admin-nav-link">↩ بازگشت به سایت</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-page-title"><?= e($title ?? '') ?></div>
            <div class="admin-user">
                <span><?= e($u['name'] ?? '') ?></span>
                <a href="<?= e(url('/logout')) ?>" class="btn btn-ghost btn-sm">خروج</a>
            </div>
        </header>
        <div class="admin-content">
            <?php if ($__ok = flash('buyer_ok')): ?><div class="alert alert-success"><?= e($__ok) ?></div><?php endif; ?>
            <?php if ($__er = flash('error')): ?><div class="alert alert-error"><?= e($__er) ?></div><?php endif; ?>
