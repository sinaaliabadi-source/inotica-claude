<?php /** ویرایش نمایه و تغییر رمز خریدار */ ?>
<div class="card form-card">
    <h2>اطلاعات حساب</h2>
    <form method="post" action="<?= e(url('/buyer/profile')) ?>" class="stacked-form" novalidate>
        <?= csrf_field() ?>
        <label class="field">
            <span class="field-label">نام و نام خانوادگی</span>
            <input type="text" name="name" value="<?= e($me['name'] ?? '') ?>" required>
        </label>
        <label class="field">
            <span class="field-label">ایمیل (غیرقابل تغییر)</span>
            <input type="email" value="<?= e($me['email'] ?? '') ?>" disabled>
        </label>
        <label class="field">
            <span class="field-label">موبایل</span>
            <input type="tel" name="mobile" inputmode="numeric" value="<?= e($me['mobile'] ?? '') ?>" placeholder="09xxxxxxxxx">
        </label>

        <hr class="form-sep">
        <h3>تغییر رمز عبور (اختیاری)</h3>
        <p class="muted">اگر نمی‌خواهید رمز را تغییر دهید، این سه فیلد را خالی بگذارید.</p>
        <label class="field">
            <span class="field-label">رمز فعلی</span>
            <input type="password" name="current_password" autocomplete="current-password">
        </label>
        <label class="field">
            <span class="field-label">رمز جدید (حداقل ۸ نویسه)</span>
            <input type="password" name="new_password" autocomplete="new-password">
        </label>
        <label class="field">
            <span class="field-label">تکرار رمز جدید</span>
            <input type="password" name="new_password_confirm" autocomplete="new-password">
        </label>

        <button type="submit" class="btn btn-primary">ذخیرهٔ تغییرات</button>
    </form>
</div>
