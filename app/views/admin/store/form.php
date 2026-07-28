<?php
/** فرم ساخت/ویرایش آیتم فروشگاه + مدیریت کدهای تحویل */
$isEdit = $item !== null;
$action = $isEdit ? url('/admin/store/' . $item['id'] . '/update') : url('/admin/store/store');
$v = fn(string $k) => $isEdit ? e($item[$k] ?? '') : '';
?>
<p class="back-link"><a href="<?= e(url('/admin/store')) ?>">→ بازگشت به فروشگاه</a></p>

<div class="card form-card" style="max-width:720px">
    <h2><?= $isEdit ? 'ویرایش آیتم' : 'آیتم جدید' ?></h2>
    <form method="post" action="<?= e($action) ?>" class="stacked-form" novalidate>
        <?= csrf_field() ?>
        <label class="field"><span class="field-label">عنوان *</span>
            <input type="text" name="title" value="<?= $v('title') ?>" required></label>
        <label class="field"><span class="field-label">اسلاگ (اختیاری)</span>
            <input type="text" name="slug" dir="ltr" value="<?= $v('slug') ?>"></label>
        <label class="field"><span class="field-label">ارائه‌دهنده</span>
            <input type="text" name="provider" value="<?= $v('provider') ?>" placeholder="ChatGPT / Claude / ..."></label>
        <label class="field"><span class="field-label">توضیحات</span>
            <textarea name="description" rows="3"><?= $v('description') ?></textarea></label>
        <div class="grid-2">
            <label class="field"><span class="field-label">قیمت مرجع (تومان)</span>
                <input type="text" name="original_price" inputmode="numeric" value="<?= $isEdit ? e((string) $item['original_price']) : '' ?>"></label>
            <label class="field"><span class="field-label">قیمت فروشنده (تومان) *</span>
                <input type="text" name="seller_price" inputmode="numeric" value="<?= $isEdit ? e((string) $item['seller_price']) : '' ?>" required></label>
        </div>
        <label class="field"><span class="field-label">وضعیت</span>
            <select name="status">
                <?php foreach (StoreItem::STATUS_LABELS as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= ($isEdit && $item['status'] === $k) ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیره' : 'ساخت آیتم' ?></button>
    </form>
</div>

<?php if ($isEdit): ?>
    <div class="card form-card" style="max-width:720px">
        <h2>موجودی کدهای تحویل</h2>
        <p class="muted">هر کد یک اکانت قابل تحویل است. کدهای «available» برای فروش در دسترس‌اند.</p>
        <?php if (!empty($codes)): ?>
            <table class="admin-table">
                <thead><tr><th>#</th><th>محتوای تحویل</th><th>وضعیت</th></tr></thead>
                <tbody>
                <?php foreach ($codes as $c): ?>
                    <tr>
                        <td><?= fa_digits($c['id']) ?></td>
                        <td><code class="key-code" style="white-space:pre-wrap"><?= e(mb_strimwidth($c['payload'], 0, 80, '…')) ?></code></td>
                        <td><span class="pill<?= $c['status'] === 'available' ? ' pill-ok' : '' ?>"><?= $c['status'] === 'available' ? 'در دسترس' : 'فروخته‌شده' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">هنوز کدی افزوده نشده است.</p>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/admin/store/' . $item['id'] . '/codes')) ?>" class="stacked-form" style="margin-top:14px">
            <?= csrf_field() ?>
            <label class="field"><span class="field-label">افزودن کد تحویل (هر خط یک اکانت/کد)</span>
                <textarea name="codes" rows="4" placeholder="user1@mail.com | password1&#10;user2@mail.com | password2"></textarea></label>
            <button type="submit" class="btn btn-ghost">افزودن کدها</button>
        </form>
    </div>
<?php endif; ?>
