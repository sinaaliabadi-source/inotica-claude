<?php
/** فرم محصول (ساخت/ویرایش) + آپلود فایل + گزارش ارزیابی */
$isEdit = $product !== null;
$action = $isEdit ? url('/admin/products/' . $product['id'] . '/update') : url('/admin/products/store');
$val = function (string $k, $def = '') use ($product) { return e($product[$k] ?? $def); };
$req = $isEdit && !empty($product['tech_requirements']) ? implode("\n", json_decode((string) $product['tech_requirements'], true) ?: []) : '';
$feat = $isEdit && !empty($product['features']) ? implode("\n", json_decode((string) $product['features'], true) ?: []) : '';
?>
<a href="<?= e(url('/admin/products')) ?>" class="back-link">← بازگشت به فهرست</a>

<form method="post" action="<?= e($action) ?>" class="card admin-form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label class="field"><span class="field-label">فروشنده</span>
            <select name="seller_id" required>
                <?php foreach ($sellers as $s): ?>
                    <option value="<?= (int) $s['id'] ?>"<?= ($product['seller_id'] ?? '') == $s['id'] ? ' selected' : '' ?>><?= e($s['display_name']) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label class="field"><span class="field-label">دسته</span>
            <select name="category_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= ($product['category_id'] ?? '') == $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option>
                <?php endforeach; ?>
            </select></label>
    </div>

    <label class="field"><span class="field-label">عنوان</span><input type="text" name="title" value="<?= $val('title') ?>" required></label>
    <label class="field"><span class="field-label">اسلاگ (اختیاری؛ خالی = از عنوان)</span><input type="text" name="slug" value="<?= $val('slug') ?>" placeholder="anbarplus"></label>
    <label class="field"><span class="field-label">شعار کوتاه</span><input type="text" name="tagline" value="<?= $val('tagline') ?>"></label>
    <label class="field"><span class="field-label">توضیح</span><textarea name="description" rows="4"><?= $val('description') ?></textarea></label>

    <div class="grid-3">
        <label class="field"><span class="field-label">قیمت فایل (تومان)</span><input type="text" name="price_file" inputmode="numeric" value="<?= $val('price_file', '0') ?>" required></label>
        <label class="field"><span class="field-label">قیمت فایل+نصب</span><input type="text" name="price_install" inputmode="numeric" value="<?= $val('price_install') ?>"></label>
        <label class="field"><span class="field-label">قیمت +شخصی‌سازی</span><input type="text" name="price_custom" inputmode="numeric" value="<?= $val('price_custom') ?>"></label>
    </div>

    <div class="grid-3">
        <label class="field"><span class="field-label">سطح ارزیابی</span>
            <select name="eval_level">
                <?php foreach (Product::EVAL_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= ($product['eval_level'] ?? 'unverified') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label class="field"><span class="field-label">استقرار</span>
            <select name="hosting">
                <?php foreach (Product::HOSTING_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= ($product['hosting'] ?? 'cloud') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label class="field"><span class="field-label">وضعیت انتشار</span>
            <select name="status">
                <?php foreach (Product::STATUS_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= ($product['status'] ?? 'draft') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select></label>
    </div>

    <label class="check"><input type="checkbox" name="install_required" value="1"<?= !empty($product['install_required']) ? ' checked' : '' ?>> نیاز به نصب دارد</label>

    <label class="field"><span class="field-label">لینک دموی زنده</span><input type="url" name="demo_url" value="<?= $val('demo_url') ?>" placeholder="https://"></label>

    <div class="grid-3">
        <label class="field"><span class="field-label">پشتهٔ فنی</span><input type="text" name="tech_stack" value="<?= $val('tech_stack') ?>"></label>
        <label class="field"><span class="field-label">پایگاه‌داده</span><input type="text" name="tech_db" value="<?= $val('tech_db') ?>"></label>
        <label class="field"><span class="field-label">حداقل منابع سرور</span><input type="text" name="tech_server" value="<?= $val('tech_server') ?>"></label>
    </div>

    <div class="grid-2">
        <label class="field"><span class="field-label">امکانات (هر خط یک مورد)</span><textarea name="features" rows="5"><?= e($feat) ?></textarea></label>
        <label class="field"><span class="field-label">نیازمندی‌های نصب (هر خط یک مورد)</span><textarea name="tech_requirements" rows="5"><?= e($req) ?></textarea></label>
    </div>

    <div class="field">
        <span class="field-label">لایسنس‌های قابل‌ارائه</span>
        <div class="check-row">
            <?php foreach ($licenses as $l): ?>
                <label class="check"><input type="checkbox" name="licenses[]" value="<?= (int) $l['id'] ?>"<?= in_array((int) $l['id'], $selLicenses, true) ? ' checked' : '' ?>> <?= e($l['title']) ?></label>
            <?php endforeach; ?>
        </div>
    </div>

    <button class="btn btn-primary btn-lg"><?= $isEdit ? 'ذخیرهٔ تغییرات' : 'ساخت محصول' ?></button>
</form>

<?php if ($isEdit): ?>
    <!-- آپلود فایل محصول -->
    <div class="card">
        <h3>فایل محصول</h3>
        <p class="muted">فایل خارج از webroot در storage ذخیره و فقط از طریق دانلود امن ارائه می‌شود.</p>
        <?php if (!empty($files)): ?>
            <table class="admin-table">
                <thead><tr><th>نام اصلی</th><th>حجم</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
                <tbody>
                <?php foreach ($files as $file): ?>
                    <tr>
                        <td><?= e($file['original_name']) ?></td>
                        <td><?= fa_digits(round($file['size_bytes'] / 1048576, 2)) ?> MB</td>
                        <td><?= $file['is_active'] ? '<span class="pill pill--published">فعال</span>' : '<span class="pill">غیرفعال</span>' ?></td>
                        <td><?= jdate('Y/m/d', $file['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/products/' . $product['id'] . '/upload')) ?>" enctype="multipart/form-data" class="upload-form">
            <?= csrf_field() ?>
            <input type="file" name="product_file" required>
            <button class="btn btn-primary">آپلود</button>
        </form>
    </div>

    <!-- گزارش ارزیابی فنی -->
    <div class="card">
        <h3>گزارش ارزیابی فنی</h3>
        <form method="post" action="<?= e(url('/admin/products/' . $product['id'] . '/evaluation')) ?>" class="admin-form">
            <?= csrf_field() ?>
            <?php
            $statusOpts = ['pending' => 'در انتظار بررسی', 'passed' => 'تأیید شده', 'failed' => 'رد شده'];
            $axes = ['security' => 'امنیت کد', 'install' => 'تست نصب', 'db' => 'کیفیت دیتابیس', 'docs' => 'مستندات'];
            foreach ($axes as $key => $label):
                $cur = $evalReport[$key . '_status'] ?? 'pending';
                $note = $evalReport[$key . '_note'] ?? '';
            ?>
                <div class="grid-2 eval-row">
                    <label class="field"><span class="field-label"><?= e($label) ?></span>
                        <select name="<?= e($key) ?>_status">
                            <?php foreach ($statusOpts as $sk => $sv): ?>
                                <option value="<?= e($sk) ?>"<?= $cur === $sk ? ' selected' : '' ?>><?= e($sv) ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <label class="field"><span class="field-label">یادداشت</span>
                        <input type="text" name="<?= e($key) ?>_note" value="<?= e($note) ?>"></label>
                </div>
            <?php endforeach; ?>
            <label class="field"><span class="field-label">سطح ارزیابی نهایی (روی محصول اعمال می‌شود)</span>
                <select name="overall_level">
                    <?php foreach (Product::EVAL_LABELS as $k => $v): ?>
                        <option value="<?= e($k) ?>"<?= ($evalReport['overall_level'] ?? $product['eval_level']) === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <button class="btn btn-primary">ثبت گزارش ارزیابی</button>
        </form>
    </div>
<?php endif; ?>
