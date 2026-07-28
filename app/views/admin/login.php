<?php /** صفحهٔ ورود ادمین — layout مستقل (none) */ ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'ورود مدیر') ?> — اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-box">
        <div class="auth-brand">
            <span class="brand-mark">i</span>
            <span class="brand-name">اینوتیکا</span>
        </div>
        <h1 class="auth-title">ورود به پنل مدیریت</h1>

        <?php if ($err = flash('error')): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/admin/login')) ?>" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span class="field-label">ایمیل</span>
                <input type="email" name="email" value="<?= old('email') ?>" autocomplete="username" required autofocus>
            </label>
            <label class="field">
                <span class="field-label">رمز عبور</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit" class="btn btn-primary btn-block">ورود</button>
        </form>
    </div>
</body>
</html>
