<?php
/** header عمومی — منطبق با پروتوتایپ اینوتیکا (RTL) */
$nav_active = $nav_active ?? '';
$pageTitle  = $title ?? 'اینوتیکا';
$menu = [
    'home'          => ['label' => 'خانه',        'href' => url('/')],
    'products'      => ['label' => 'محصولات',      'href' => url('/products')],
    'sistemyab'     => ['label' => 'سیستم‌یاب',    'href' => url('/sistemyab')],
    'community'     => ['label' => 'کامیونیتی',    'href' => url('/community')],
    'news'          => ['label' => 'تازه‌ها',      'href' => url('/news')],
    'become-seller' => ['label' => 'فروشنده شو',   'href' => url('/become-seller')],
];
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
            <a href="<?= e(url('/#consult')) ?>" class="btn btn-accent nav-cta">مشاورهٔ رایگان</a>
        </nav>
    </div>
</header>

<main class="site-main">
