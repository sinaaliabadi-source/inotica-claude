<?php /** 403 */ ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>دسترسی مجاز نیست — اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <div class="error-box">
        <div class="error-code">۴۰۳</div>
        <h1>دسترسی مجاز نیست</h1>
        <p class="muted">برای مشاهدهٔ این بخش اجازهٔ لازم را ندارید.</p>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary">بازگشت به خانه</a>
    </div>
</body>
</html>
