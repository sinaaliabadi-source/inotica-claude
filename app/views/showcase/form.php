<?php
/** فرم ثبت/ویرایش شوکیس */
$isEdit = $showcase !== null;
$action = $isEdit ? url('/s/' . $showcase['id'] . '/update') : url('/s/store');
$v      = fn(string $k) => $isEdit ? e($showcase[$k] ?? '') : old($k);
?>
<?php include __DIR__ . '/../partials/flash.php'; ?>

<section class="container section">
    <p class="back-link"><a href="<?= e(url('/s')) ?>">→ بازگشت به شوکیس‌های من</a></p>

    <div class="card form-card" style="max-width:760px">
        <h2><?= $isEdit ? 'ویرایش شوکیس' : 'ثبت شوکیس جدید' ?></h2>
        <p class="muted">پس از ثبت، شوکیس شما بلافاصله منتشر می‌شود.</p>

        <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="stacked-form" novalidate>
            <?= csrf_field() ?>

            <label class="field"><span class="field-label">عنوان شوکیس *</span>
                <input type="text" name="title" value="<?= $v('title') ?>" required autofocus></label>

            <label class="field"><span class="field-label">شعار کوتاه</span>
                <input type="text" name="tagline" value="<?= $v('tagline') ?>" placeholder="یک جملهٔ کوتاه دربارهٔ شوکیس"></label>

            <label class="field"><span class="field-label">توضیحات</span>
                <textarea name="description" rows="5"><?= $v('description') ?></textarea></label>

            <label class="field"><span class="field-label">لینک دمو (اختیاری، http/https)</span>
                <input type="url" name="demo_url" dir="ltr" value="<?= $v('demo_url') ?>" placeholder="https://"></label>

            <label class="field"><span class="field-label">اسکرین‌شات (اختیاری، JPG/PNG/WebP تا ۵ مگابایت)</span>
                <input type="file" name="screenshot" accept="image/png,image/jpeg,image/webp"></label>

            <?php if ($isEdit && !empty($showcase['screenshot'])): ?>
                <div class="field">
                    <span class="field-label">اسکرین‌شات فعلی</span>
                    <img src="<?= e(asset($showcase['screenshot'])) ?>" alt="" style="max-width:240px;border-radius:8px;display:block">
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیرهٔ تغییرات' : 'ثبت شوکیس' ?></button>
        </form>
    </div>
</section>
