<?php
/** فرم ساخت/ویرایش مطلب تازه‌ها */
$isEdit = $post !== null;
$action = $isEdit ? url('/admin/news/' . $post['id'] . '/update') : url('/admin/news/store');
$v = fn(string $k) => $isEdit ? e($post[$k] ?? '') : '';
?>
<p class="back-link"><a href="<?= e(url('/admin/news')) ?>">→ بازگشت به تازه‌ها</a></p>

<div class="card form-card" style="max-width:820px">
    <h2><?= $isEdit ? 'ویرایش مطلب' : 'مطلب جدید' ?></h2>
    <form method="post" action="<?= e($action) ?>" class="stacked-form" novalidate>
        <?= csrf_field() ?>
        <label class="field"><span class="field-label">عنوان *</span>
            <input type="text" name="title" value="<?= $v('title') ?>" required></label>
        <label class="field"><span class="field-label">اسلاگ (اختیاری)</span>
            <input type="text" name="slug" dir="ltr" value="<?= $v('slug') ?>"></label>
        <label class="field"><span class="field-label">خلاصه (excerpt)</span>
            <textarea name="excerpt" rows="2" maxlength="300"><?= $v('excerpt') ?></textarea></label>
        <label class="field"><span class="field-label">تصویر کاور (مسیر داخلی یا آدرس http)</span>
            <input type="text" name="cover_image" dir="ltr" value="<?= $v('cover_image') ?>" placeholder="/assets/img/... یا https://..."></label>
        <label class="field"><span class="field-label">متن مطلب (HTML مجاز محدود)</span>
            <textarea name="body" rows="12" dir="rtl"><?= $v('body') ?></textarea>
            <span class="muted" style="font-size:.8rem">اسکریپت و ویژگی‌های خطرناک خودکار حذف می‌شوند.</span></label>
        <label class="field"><span class="field-label">وضعیت</span>
            <select name="status">
                <?php foreach (Post::STATUS_LABELS as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= ($isEdit && $post['status'] === $k) ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیره' : 'ساخت مطلب' ?></button>
    </form>
</div>
