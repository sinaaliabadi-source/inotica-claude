<?php /** 404 */ ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>صفحه پیدا نشد — اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <div class="error-box">
        <div class="error-code">۴۰۴</div>
        <h1>این صفحه پیدا نشد</h1>
        <p class="muted">ممکن است آدرس اشتباه باشد یا صفحه جابه‌جا شده باشد.</p>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary">بازگشت به خانه</a>
    </div>
</body>
</html>
