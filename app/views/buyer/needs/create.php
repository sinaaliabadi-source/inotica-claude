<?php /** فرم ثبت نیاز در پنل خریدار */ ?>
<p class="back-link"><a href="<?= e(url('/buyer/needs')) ?>">→ بازگشت به نیازهای من</a></p>

<div class="card form-card">
    <h2>ثبت نیاز جدید</h2>
    <p class="muted">پس از ثبت، نیاز شما «در انتظار تأیید» می‌شود و بعد از تأیید ادمین در سیستم‌یاب منتشر می‌شود تا سازنده‌ها پیشنهاد بدهند. اطلاعات تماس از حساب شما استفاده می‌شود.</p>

    <form method="post" action="<?= e(url('/buyer/needs/store')) ?>" class="stacked-form" novalidate>
        <?= csrf_field() ?>
        <label class="field">
            <span class="field-label">عنوان نیاز</span>
            <input type="text" name="title" value="<?= old('title') ?>" placeholder="مثلاً سیستم مدیریت آموزشگاه زبان" required autofocus>
        </label>
        <label class="field">
            <span class="field-label">نوع کسب‌وکار</span>
            <input type="text" name="biz_type" value="<?= old('bizType') ?>" placeholder="مثلاً آموزشگاه ۳ شعبه‌ای">
        </label>
        <label class="field">
            <span class="field-label">شرح مسئله</span>
            <textarea name="problem" rows="4" placeholder="چه کاری باید انجام شود؟"><?= old('problem') ?></textarea>
        </label>
        <label class="field">
            <span class="field-label">بازهٔ بودجه</span>
            <select name="budget">
                <?php foreach ($budgetOptions as $b): ?>
                    <option<?= old('budget') === $b ? ' selected' : '' ?>><?= e($b) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            <span class="field-label">زمان‌بندی</span>
            <select name="timeline">
                <?php foreach ($timelineOptions as $t): ?>
                    <option<?= old('timeline') === $t ? ' selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn btn-primary">ثبت نیاز</button>
    </form>
</div>
