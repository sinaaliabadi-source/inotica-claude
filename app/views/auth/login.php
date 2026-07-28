<?php /** صفحهٔ ورود یکپارچه — داخل قالب اصلی سایت (هدر/فوتر عمومی) */ ?>
<section class="section">
    <div class="container auth-wrap">
        <div class="card auth-card">
            <h1 class="auth-title">ورود به اینوتیکا</h1>
            <p class="muted auth-sub">با یک حساب، به پنل خودت (مدیر، فروشنده یا خریدار) وارد می‌شوی.</p>

            <?php if ($err = flash('error')): ?>
                <div class="alert alert-error"><?= e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/login')) ?>" class="auth-form" novalidate>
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

            <p class="auth-alt">حساب نداری؟ <a href="<?= e(url('/register')) ?>">ثبت‌نام خریدار</a></p>
        </div>
    </div>
</section>
