<?php
/** فرم فروشنده (ساخت/ویرایش) */
$isEdit = $seller !== null;
$action = $isEdit ? url('/admin/sellers/' . $seller['id'] . '/update') : url('/admin/sellers/store');
$v = fn(string $k, $d = '') => e($seller[$k] ?? $d);
$badgeText = implode("\n", $badges);
?>
<a href="<?= e(url('/admin/sellers')) ?>" class="back-link">← بازگشت به فهرست</a>

<form method="post" action="<?= e($action) ?>" class="card admin-form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label class="field"><span class="field-label">نام نمایشی</span><input type="text" name="display_name" value="<?= $v('display_name') ?>" required></label>
        <label class="field"><span class="field-label">اسلاگ (اختیاری)</span><input type="text" name="slug" value="<?= $v('slug') ?>"></label>
    </div>

    <?php if (!$isEdit): ?>
        <div class="grid-2">
            <label class="field"><span class="field-label">ایمیل ورود (اختیاری)</span><input type="email" name="email"></label>
            <label class="field"><span class="field-label">موبایل</span><input type="tel" name="mobile" inputmode="numeric"></label>
        </div>
        <label class="field"><span class="field-label">رمز عبور (برای ورود فروشنده — اختیاری)</span><input type="password" name="password" autocomplete="new-password"></label>
    <?php endif; ?>

    <label class="field"><span class="field-label">بیوگرافی</span><textarea name="bio" rows="3"><?= $v('bio') ?></textarea></label>

    <div class="grid-3">
        <label class="field"><span class="field-label">سال عضویت (شمسی)</span><input type="text" name="member_since_year" inputmode="numeric" value="<?= $v('member_since_year') ?>" placeholder="1399"></label>
        <label class="field"><span class="field-label">میانگین پاسخ (ساعت)</span><input type="text" name="avg_response_hours" inputmode="numeric" value="<?= $v('avg_response_hours') ?>"></label>
        <label class="field"><span class="field-label">تعداد فروش</span><input type="text" name="sales_count" inputmode="numeric" value="<?= $v('sales_count', '0') ?>"></label>
    </div>
    <div class="grid-3">
        <label class="field"><span class="field-label">امتیاز (۰ تا ۵)</span><input type="text" name="rating" inputmode="decimal" value="<?= $v('rating', '0') ?>"></label>
        <label class="field"><span class="field-label">نرخ حل مشکل (٪)</span><input type="text" name="resolve_rate" inputmode="numeric" value="<?= $v('resolve_rate', '0') ?>"></label>
        <label class="field"><span class="field-label">وضعیت</span>
            <select name="status">
                <?php foreach (Seller::STATUS_LABELS as $k => $lbl): ?>
                    <option value="<?= e($k) ?>"<?= ($seller['status'] ?? 'active') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select></label>
    </div>

    <label class="field"><span class="field-label">نشان‌ها (هر خط یک مورد)</span><textarea name="badges" rows="3"><?= e($badgeText) ?></textarea></label>

    <button class="btn btn-primary btn-lg"><?= $isEdit ? 'ذخیرهٔ تغییرات' : 'ساخت فروشنده' ?></button>
</form>
