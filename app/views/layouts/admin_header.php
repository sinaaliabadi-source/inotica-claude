<?php
/** header پنل ادمین — سایدبار راست، layout ساده و تمیز */
$admin_active = $admin_active ?? '';
$u = Auth::user();
$adminMenu = [
    ''          => ['label' => 'داشبورد',        'href' => url('/admin')],
    'products'  => ['label' => 'محصولات',        'href' => url('/admin/products')],
    'sellers'   => ['label' => 'فروشنده‌ها',      'href' => url('/admin/sellers')],
    'orders'    => ['label' => 'سفارش‌ها',        'href' => url('/admin/orders')],
    'withdrawals'=> ['label' => 'برداشت‌ها',       'href' => url('/admin/withdrawals')],
    'store'     => ['label' => 'فروشگاه اکانت',   'href' => url('/admin/store')],
    'needs'     => ['label' => 'سیستم‌یاب',       'href' => url('/admin/needs')],
    'showcases' => ['label' => 'شوکیس‌ها',        'href' => url('/admin/showcases')],
    'leads'     => ['label' => 'لیدها',           'href' => url('/admin/leads')],
    'reviews'   => ['label' => 'نظرات',           'href' => url('/admin/reviews')],
    'tickets'   => ['label' => 'تیکت‌ها',         'href' => url('/admin/tickets')],
    'pages'     => ['label' => 'صفحات',           'href' => url('/admin/pages')],
    'news'      => ['label' => 'تازه‌ها',          'href' => url('/admin/news')],
    'settings'  => ['label' => 'تنظیمات',         'href' => url('/admin/settings')],
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'پنل مدیریت') ?> — اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-brand">
            <span class="brand-mark">i</span>
            <span class="brand-name brand-name--light">اینوتیکا</span>
        </div>
        <nav class="admin-nav">
            <?php foreach ($adminMenu as $key => $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="admin-nav-link<?= $admin_active === $key ? ' is-active' : '' ?>"><?= e($item['label']) ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-page-title"><?= e($title ?? '') ?></div>
            <div class="admin-user">
                <span><?= e($u['name'] ?? '') ?></span>
                <form method="post" action="<?= e(url('/admin/logout')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">خروج</button>
                </form>
            </div>
        </header>
        <div class="admin-content">
            <?php if ($__ok = flash('admin_ok')): ?><div class="alert alert-success"><?= e($__ok) ?></div><?php endif; ?>
            <?php if ($__er = flash('admin_err')): ?><div class="alert alert-error"><?= e($__er) ?></div><?php endif; ?>
