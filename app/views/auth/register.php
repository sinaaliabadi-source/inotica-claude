<?php /** ثبت‌نام خریدار — داخل قالب اصلی سایت */ ?>
<section class="section">
    <div class="container auth-wrap">
        <div class="card auth-card">
            <h1 class="auth-title">ثبت‌نام خریدار</h1>
            <p class="muted auth-sub">حساب خریدار رایگان است؛ با آن سفارش‌ها، دانلودها و نیازهایت را مدیریت می‌کنی.</p>

            <?php if ($err = flash('error')): ?>
                <div class="alert alert-error"><?= e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/register')) ?>" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <label class="field">
                    <span class="field-label">نام و نام خانوادگی</span>
                    <input type="text" name="name" value="<?= old('name') ?>" autocomplete="name" required autofocus>
                </label>
                <label class="field">
                    <span class="field-label">ایمیل</span>
                    <input type="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
                </label>
                <label class="field">
                    <span class="field-label">موبایل (اختیاری)</span>
                    <input type="tel" name="mobile" inputmode="numeric" value="<?= old('mobile') ?>" placeholder="09xxxxxxxxx" autocomplete="tel">
                </label>
                <label class="field">
                    <span class="field-label">رمز عبور (حداقل ۸ نویسه)</span>
                    <input type="password" name="password" autocomplete="new-password" required>
                </label>
                <label class="field">
                    <span class="field-label">تکرار رمز عبور</span>
                    <input type="password" name="password_confirm" autocomplete="new-password" required>
                </label>
                <button type="submit" class="btn btn-primary btn-block">ساخت حساب</button>
            </form>

            <p class="auth-alt">حساب داری؟ <a href="<?= e(url('/login')) ?>">ورود</a></p>
        </div>
    </div>
</section>
