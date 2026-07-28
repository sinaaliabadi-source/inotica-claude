<?php
/** فرم ساخت/ویرایش محصول فروشنده */
$isEdit = $product !== null;
$action = $isEdit ? url('/seller/products/' . $product['id'] . '/update') : url('/seller/products/store');
// مقدار فیلد: هنگام ویرایش از خود محصول، هنگام ساخت از old()
$v = fn(string $k) => $isEdit ? e($product[$k] ?? '') : old($k);
// تبدیل JSON به فهرست خطی برای textarea
$lines = function (?string $json): string {
    if (!$json) return '';
    $a = json_decode($json, true);
    return is_array($a) ? e(implode("\n", $a)) : '';
};
$curStatus = $isEdit ? $product['status'] : 'draft';
$locked    = $isEdit && in_array($curStatus, ['published', 'rejected'], true); // وضعیت ادمینی
?>
<p class="back-link"><a href="<?= e(url('/seller/products')) ?>">→ بازگشت به محصولات</a></p>

<div class="card form-card" style="max-width:760px">
    <h2><?= $isEdit ? 'ویرایش محصول' : 'محصول جدید' ?></h2>

    <form method="post" action="<?= e($action) ?>" class="stacked-form" novalidate>
        <?= csrf_field() ?>

        <label class="field"><span class="field-label">عنوان محصول *</span>
            <input type="text" name="title" value="<?= $v('title') ?>" required></label>

        <label class="field"><span class="field-label">اسلاگ (اختیاری — خالی بگذارید تا خودکار ساخته شود)</span>
            <input type="text" name="slug" value="<?= $v('slug') ?>" dir="ltr" placeholder="my-product"></label>

        <label class="field"><span class="field-label">دسته *</span>
            <select name="category_id" required>
                <option value="">— انتخاب دسته —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= ($isEdit && (int) $product['category_id'] === (int) $c['id']) ? ' selected' : '' ?>><?= e($c['title']) ?></option>
                <?php endforeach; ?>
            </select></label>

        <label class="field"><span class="field-label">شعار کوتاه</span>
            <input type="text" name="tagline" value="<?= $v('tagline') ?>" placeholder="یک جملهٔ کوتاه دربارهٔ محصول"></label>

        <label class="field"><span class="field-label">توضیحات</span>
            <textarea name="description" rows="5"><?= $v('description') ?></textarea></label>

        <div class="grid-3">
            <label class="field"><span class="field-label">قیمت فایل (تومان) *</span>
                <input type="text" name="price_file" inputmode="numeric" value="<?= $isEdit ? e((string) $product['price_file']) : old('price_file') ?>" required></label>
            <label class="field"><span class="field-label">قیمت نصب (اختیاری)</span>
                <input type="text" name="price_install" inputmode="numeric" value="<?= $v('price_install') ?>"></label>
            <label class="field"><span class="field-label">قیمت اختصاصی (اختیاری)</span>
                <input type="text" name="price_custom" inputmode="numeric" value="<?= $v('price_custom') ?>"></label>
        </div>
        <?php $pct = Commission::percent(); ?>
        <p class="muted commission-note">از هر فروش، <?= fa_digits((string) $pct) ?>٪ سهم پلتفرم کسر می‌شود و <?= fa_digits((string) (100 - $pct)) ?>٪ درآمد خالص شماست.</p>

        <div class="grid-2">
            <label class="field"><span class="field-label">نوع میزبانی</span>
                <select name="hosting">
                    <?php foreach (Product::HOSTING_LABELS as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= ($isEdit && $product['hosting'] === $k) ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label class="check" style="align-self:end">
                <input type="checkbox" name="install_required" value="1"<?= ($isEdit && (int) $product['install_required'] === 1) ? ' checked' : '' ?>> نیاز به نصب دارد
            </label>
        </div>

        <label class="field"><span class="field-label">لینک دموی آنلاین (اختیاری، http/https)</span>
            <input type="url" name="demo_url" dir="ltr" value="<?= $v('demo_url') ?>" placeholder="https://demo.example.com"></label>

        <div class="grid-3">
            <label class="field"><span class="field-label">تکنولوژی</span>
                <input type="text" name="tech_stack" value="<?= $v('tech_stack') ?>" placeholder="PHP 8.1 / Laravel"></label>
            <label class="field"><span class="field-label">دیتابیس</span>
                <input type="text" name="tech_db" value="<?= $v('tech_db') ?>" placeholder="MySQL 8"></label>
            <label class="field"><span class="field-label">سرور</span>
                <input type="text" name="tech_server" value="<?= $v('tech_server') ?>" placeholder="Nginx"></label>
        </div>

        <label class="field"><span class="field-label">پیش‌نیازها (هر مورد در یک خط)</span>
            <textarea name="tech_requirements" rows="3" placeholder="وب‌سرور Nginx یا Apache&#10;SSL برای دامنه"><?= $lines($isEdit ? ($product['tech_requirements'] ?? null) : null) ?></textarea></label>

        <label class="field"><span class="field-label">امکانات (هر مورد در یک خط)</span>
            <textarea name="features" rows="4" placeholder="مدیریت چند انبار&#10;گزارش ورود و خروج"><?= $lines($isEdit ? ($product['features'] ?? null) : null) ?></textarea></label>

        <div class="field">
            <span class="field-label">لایسنس‌های قابل ارائه</span>
            <div class="check-row">
                <?php foreach ($licenses as $lic): ?>
                    <label class="check">
                        <input type="checkbox" name="licenses[]" value="<?= (int) $lic['id'] ?>"<?= in_array((int) $lic['id'], $selLicenses, true) ? ' checked' : '' ?>>
                        <?= e($lic['title']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="field">
            <span class="field-label">وضعیت انتشار</span>
            <?php if ($locked): ?>
                <p class="muted">این محصول توسط ادمین «<?= e(Product::statusLabel($curStatus)) ?>» شده است؛ ویرایش شما وضعیت را تغییر نمی‌دهد.</p>
            <?php else: ?>
                <label class="check"><input type="radio" name="status" value="draft"<?= $curStatus === 'draft' ? ' checked' : '' ?>> پیش‌نویس (نمایش داده نمی‌شود)</label>
                <label class="check"><input type="radio" name="status" value="pending"<?= $curStatus === 'pending' ? ' checked' : '' ?>> ارسال برای بررسی ادمین</label>
                <p class="muted">انتشار عمومی فقط پس از تأیید ادمین انجام می‌شود.</p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیرهٔ تغییرات' : 'ساخت محصول' ?></button>
    </form>
</div>

<?php if ($isEdit): ?>
    <div class="card form-card" style="max-width:760px">
        <h2>فایل قابل دانلود محصول</h2>
        <?php if (!empty($files)): ?>
            <table class="admin-table">
                <thead><tr><th>نام فایل</th><th>حجم</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
                <tbody>
                <?php foreach ($files as $f): ?>
                    <tr>
                        <td><?= e($f['original_name']) ?></td>
                        <td><?= fa_number(round($f['size_bytes'] / 1024)) ?> KB</td>
                        <td><span class="pill<?= (int) $f['is_active'] === 1 ? ' pill-ok' : '' ?>"><?= (int) $f['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?></span></td>
                        <td><?= jdate('Y/m/d', $f['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">هنوز فایلی برای این محصول آپلود نشده است.</p>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/seller/products/' . $product['id'] . '/upload')) ?>" enctype="multipart/form-data" class="stacked-form" style="margin-top:14px">
            <?= csrf_field() ?>
            <label class="field"><span class="field-label">آپلود فایل جدید (آخرین فایل فعال می‌شود)</span>
                <input type="file" name="product_file" required></label>
            <button type="submit" class="btn btn-ghost">آپلود فایل</button>
        </form>
    </div>
<?php endif; ?>
