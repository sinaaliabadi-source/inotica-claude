<?php
/** فرم ساخت/ویرایش شوکیس — $mode = create|edit ، $s = ردیف فعلی یا null */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('/s/' . rawurlencode($s['slug']) . '/update') : url('/s/store');
$val = function (string $key, $fallback = '') use ($s, $isEdit) {
    if ($isEdit && $s !== null) {
        return e((string) ($s[$key] ?? ''));
    }
    return old($key, (string) $fallback);
};
$curStatus = $isEdit ? ($s['status'] ?? 'draft') : (post('status') ?? 'draft');
?>
<div class="container section sc-form-wrap">
    <h1 class="page-title"><?= $isEdit ? 'ویرایش شوکیس' : 'ثبت شوکیس تازه' ?></h1>

    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="sc-form card">
        <?= csrf_field() ?>

        <label class="form-row">
            <span class="form-label">عنوان *</span>
            <input type="text" name="title" maxlength="120" required value="<?= $val('title') ?>" placeholder="مثلاً: داشبورد تحلیل فروش با Claude">
        </label>

        <label class="form-row">
            <span class="form-label">تگ‌لاین کوتاه</span>
            <input type="text" name="tagline" maxlength="160" value="<?= $val('tagline') ?>" placeholder="یک جملهٔ جذاب دربارهٔ پروژه">
        </label>

        <label class="form-row">
            <span class="form-label">توضیحات (Markdown) *</span>
            <textarea name="body" rows="10" required placeholder="داستان ساختش، چطور از AI استفاده کردی، چالش‌ها..."><?= $val('body') ?></textarea>
            <small class="form-hint">پشتیبانی از ## عنوان، **پررنگ**، *کج*، لیست، `کد` و [لینک](https://…)</small>
        </label>

        <label class="form-row">
            <span class="form-label">کاور <?= $isEdit ? '(برای تعویض انتخاب کنید)' : '*' ?></span>
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" <?= $isEdit ? '' : 'required' ?>>
            <small class="form-hint">JPG/PNG/WebP، حداکثر ۲ مگابایت.</small>
            <?php if ($isEdit && !empty($s['cover_image'])): ?>
                <img class="sc-form-cover-prev" src="<?= e(media_url($s['cover_image'])) ?>" alt="کاور فعلی">
            <?php endif; ?>
        </label>

        <label class="form-row">
            <span class="form-label">اسکرین‌شات‌ها (تا ۵ عدد)</span>
            <input type="file" name="screenshots[]" accept="image/jpeg,image/png,image/webp" multiple>
            <small class="form-hint">هر تصویر حداکثر ۵ مگابایت.</small>
        </label>

        <label class="form-row">
            <span class="form-label">لینک دموی زنده</span>
            <input type="url" name="live_demo_url" value="<?= $val('live_demo_url') ?>" placeholder="https://...">
        </label>

        <div class="form-row">
            <span class="form-label">ابزارهای استفاده‌شده</span>
            <div class="chip-check-row">
                <?php foreach ($allTools as $t): $checked = in_array((int) $t['id'], $usedTools ?? [], true); ?>
                    <label class="chip-check">
                        <input type="checkbox" name="tools[]" value="<?= (int) $t['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                        <span><?= e($t['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <label class="form-row">
            <span class="form-label">استک تکنولوژی</span>
            <input type="text" name="tech_stack" maxlength="500" value="<?= $val('tech_stack') ?>" placeholder="مثلاً: PHP، MySQL، Tailwind (با ویرگول جدا کنید)">
        </label>

        <div class="form-row">
            <span class="form-label">وضعیت انتشار</span>
            <div class="radio-row">
                <label class="radio-chip"><input type="radio" name="status" value="draft" <?= $curStatus !== 'published' ? 'checked' : '' ?>> پیش‌نویس</label>
                <label class="radio-chip"><input type="radio" name="status" value="published" <?= $curStatus === 'published' ? 'checked' : '' ?>> انتشار عمومی</label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-accent"><?= $isEdit ? 'ذخیرهٔ تغییرات' : 'ثبت شوکیس' ?></button>
            <a href="<?= e(url('/community')) ?>" class="btn btn-ghost">انصراف</a>
        </div>
    </form>

    <?php if ($isEdit && !empty($media)): ?>
        <div class="card sc-form-media">
            <h3 class="sc-side-title">اسکرین‌شات‌های فعلی</h3>
            <div class="sc-form-media-grid">
                <?php foreach ($media as $m): ?>
                    <div class="sc-form-media-item">
                        <img src="<?= e(media_url($m['thumb_path'] ?: $m['path'])) ?>" alt="">
                        <form method="post" action="<?= e(url('/s/' . rawurlencode($s['slug']) . '/media/delete')) ?>" onsubmit="return confirm('حذف این تصویر؟')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="media_id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="cmt-link cmt-link--danger">حذف</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
