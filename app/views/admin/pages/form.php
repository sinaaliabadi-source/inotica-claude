<?php
/** فرم ساخت/ویرایش صفحهٔ CMS */
$isEdit = $page !== null;
$action = $isEdit ? url('/admin/pages/' . $page['id'] . '/update') : url('/admin/pages/store');
$v = fn(string $k) => $isEdit ? e($page[$k] ?? '') : '';
?>
<p class="back-link"><a href="<?= e(url('/admin/pages')) ?>">→ بازگشت به صفحات</a></p>

<div class="card form-card" style="max-width:820px">
    <h2><?= $isEdit ? 'ویرایش صفحه' : 'صفحهٔ جدید' ?></h2>
    <form method="post" action="<?= e($action) ?>" class="stacked-form" novalidate>
        <?= csrf_field() ?>
        <label class="field"><span class="field-label">عنوان *</span>
            <input type="text" name="title" value="<?= $v('title') ?>" required></label>
        <label class="field"><span class="field-label">اسلاگ (اختیاری)</span>
            <input type="text" name="slug" dir="ltr" value="<?= $v('slug') ?>" placeholder="about-us"></label>
        <label class="field"><span class="field-label">توضیح متا (SEO)</span>
            <input type="text" name="meta_description" value="<?= $v('meta_description') ?>" maxlength="255"></label>
        <label class="field"><span class="field-label">محتوای صفحه (HTML مجاز محدود)</span>
            <textarea name="body" rows="12" dir="rtl"><?= $v('body') ?></textarea>
            <span class="muted" style="font-size:.8rem">تگ‌های مجاز: p, h2-h4, ul/ol/li, a, img, strong, em, blockquote, code, pre. اسکریپت و ویژگی‌های خطرناک خودکار حذف می‌شوند.</span></label>
        <label class="field"><span class="field-label">وضعیت</span>
            <select name="status">
                <?php foreach (Page::STATUS_LABELS as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= ($isEdit && $page['status'] === $k) ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیره' : 'ساخت صفحه' ?></button>
    </form>
</div>
