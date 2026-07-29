<?php
/** header پنل فروشنده — سایدبار راست، هم‌سبک پنل ادمین. توسعهٔ کامل در پرامپت #۲ */
$seller_active = $seller_active ?? '';
$u = Auth::user();
$sellerMenu = [
    'dashboard' => ['label' => 'داشبورد',   'href' => url('/seller/dashboard')],
    'products'  => ['label' => 'محصولات من', 'href' => url('/seller/products')],
    'orders'    => ['label' => 'سفارش‌ها',    'href' => url('/seller/orders')],
    'wallet'    => ['label' => 'کیف‌پول',      'href' => url('/seller/wallet')],
    'store'     => ['label' => 'فروشگاه اکانت', 'href' => url('/seller/store')],
    'showcases' => ['label' => 'شوکیس‌های من', 'href' => url('/s')],
    'profile'   => ['label' => 'نمایهٔ من',   'href' => url('/seller/profile')],
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'پنل فروشنده') ?> — اینوتیکا</title>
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
            <?php foreach ($sellerMenu as $key => $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="admin-nav-link<?= $seller_active === $key ? ' is-active' : '' ?>"><?= e($item['label']) ?></a>
            <?php endforeach; ?>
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
            <?php if ($__ok = flash('seller_ok')): ?><div class="alert alert-success"><?= e($__ok) ?></div><?php endif; ?>
            <?php if ($__er = flash('error')): ?><div class="alert alert-error"><?= e($__er) ?></div><?php endif; ?>
