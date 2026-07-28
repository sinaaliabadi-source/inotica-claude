<?php /** 500 */ ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>خطای سرور — اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <div class="error-box">
        <div class="error-code">۵۰۰</div>
        <h1>خطایی رخ داد</h1>
        <p class="muted">مشکلی پیش آمد. لطفاً کمی بعد دوباره تلاش کنید.</p>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary">بازگشت به خانه</a>
    </div>
</body>
</html>
