<?php /** راهنمای تأیید ایمیل — /verify-email */ ?>
<div class="container section sc-form-wrap">
    <div class="card verify-card">
        <div class="verify-icon">✉️</div>
        <h1 class="page-title">ایمیل خود را تأیید کنید</h1>
        <p>برای انتشار شوکیس و گذاشتن کامنت، ابتدا باید ایمیل حساب خود را تأیید کنید.</p>
        <p class="muted">لینک تأیید به <b><?= e($me['email'] ?? '') ?></b> ارسال می‌شود.</p>

        <form method="post" action="<?= e(url('/verify-email/resend')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-accent">ارسال لینک تأیید</button>
        </form>

        <p class="form-hint">اگر ایمیل را دریافت نکردید، پوشهٔ اسپم را بررسی کنید یا چند دقیقه بعد دوباره تلاش کنید.</p>
    </div>
</div>
