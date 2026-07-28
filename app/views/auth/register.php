<?php
/** ثبت‌نام خریدار/فروشنده — انتخاب نقش در همان فرم */
$role = ($role ?? 'buyer') === 'seller' ? 'seller' : 'buyer';
?>
<section class="section">
    <div class="container auth-wrap">
        <div class="card auth-card">
            <h1 class="auth-title">ثبت‌نام در اینوتیکا</h1>

            <!-- انتخاب نقش -->
            <div class="role-switch">
                <a href="<?= e(url('/register')) ?>" class="role-tab<?= $role === 'buyer' ? ' is-active' : '' ?>">خریدار</a>
                <a href="<?= e(url('/register?role=seller')) ?>" class="role-tab<?= $role === 'seller' ? ' is-active' : '' ?>">فروشنده</a>
            </div>

            <p class="muted auth-sub">
                <?php if ($role === 'seller'): ?>
                    حساب فروشندگی رایگان است. پس از ثبت‌نام، حساب شما در انتظار تأیید ادمین قرار می‌گیرد و می‌توانید نمایه و محصولاتتان را آماده کنید.
                <?php else: ?>
                    حساب خریدار رایگان است؛ با آن سفارش‌ها، دانلودها و نیازهایت را مدیریت می‌کنی.
                <?php endif; ?>
            </p>

            <?php if ($err = flash('error')): ?>
                <div class="alert alert-error"><?= e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/register')) ?>" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="role" value="<?= e($role) ?>">
                <label class="field">
                    <span class="field-label"><?= $role === 'seller' ? 'نام فروشگاه / نام نمایشی' : 'نام و نام خانوادگی' ?></span>
                    <input type="text" name="name" value="<?= old('name') ?>" autocomplete="name" required autofocus>
                </label>
                <label class="field">
                    <span class="field-label">ایمیل</span>
                    <input type="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
                </label>
                <label class="field">
                    <span class="field-label">موبایل<?= $role === 'seller' ? '' : ' (اختیاری)' ?></span>
                    <input type="tel" name="mobile" inputmode="numeric" value="<?= old('mobile') ?>" placeholder="09xxxxxxxxx" autocomplete="tel"<?= $role === 'seller' ? ' required' : '' ?>>
                </label>
                <label class="field">
                    <span class="field-label">رمز عبور (حداقل ۸ نویسه)</span>
                    <input type="password" name="password" autocomplete="new-password" required>
                </label>
                <label class="field">
                    <span class="field-label">تکرار رمز عبور</span>
                    <input type="password" name="password_confirm" autocomplete="new-password" required>
                </label>
                <button type="submit" class="btn btn-primary btn-block"><?= $role === 'seller' ? 'ساخت حساب فروشنده' : 'ساخت حساب خریدار' ?></button>
            </form>

            <p class="auth-alt">حساب داری؟ <a href="<?= e(url('/login')) ?>">ورود</a></p>
        </div>
    </div>
</section>
