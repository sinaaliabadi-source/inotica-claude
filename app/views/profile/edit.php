<?php
/** ویرایش پروفایل کامیونیتی — /settings/profile */
$v = fn (string $k) => e((string) ($me[$k] ?? ''));
?>
<div class="container section sc-form-wrap">
    <h1 class="page-title">ویرایش پروفایل</h1>

    <?php if (empty($me['email_verified_at'])): ?>
        <div class="alert alert-warn">
            ایمیل شما هنوز تأیید نشده است. برای انتشار شوکیس، ابتدا
            <a href="<?= e(url('/verify-email')) ?>">ایمیل خود را تأیید کنید</a>.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/settings/profile')) ?>" enctype="multipart/form-data" class="sc-form card">
        <?= csrf_field() ?>

        <label class="form-row">
            <span class="form-label">نام کاربری (یوزرنیم) *</span>
            <input type="text" name="username" required pattern="[A-Za-z0-9_]{3,30}" value="<?= $v('username') ?>" placeholder="مثلاً sina_dev">
            <small class="form-hint">آدرس عمومی شما: <?= e(url('/@')) ?>یوزرنیم — فقط حروف انگلیسی، عدد و زیرخط (۳ تا ۳۰ نویسه).</small>
        </label>

        <label class="form-row">
            <span class="form-label">معرفی کوتاه (Bio)</span>
            <textarea name="bio" rows="3" maxlength="500" placeholder="یک پاراگراف دربارهٔ خودت"><?= $v('bio') ?></textarea>
        </label>

        <label class="form-row">
            <span class="form-label">آواتار</span>
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
            <small class="form-hint">JPG/PNG/WebP، حداکثر ۲ مگابایت.</small>
            <?php if (!empty($me['avatar'])): ?><img class="sc-form-cover-prev sc-form-cover-prev--sm" src="<?= e(media_url($me['avatar'])) ?>" alt=""><?php endif; ?>
        </label>

        <div class="form-grid-2">
            <label class="form-row">
                <span class="form-label">وب‌سایت</span>
                <input type="url" name="website" value="<?= $v('website') ?>" placeholder="https://...">
            </label>
            <label class="form-row">
                <span class="form-label">توییتر (X)</span>
                <input type="text" name="twitter" value="<?= $v('twitter') ?>" placeholder="username">
            </label>
            <label class="form-row">
                <span class="form-label">گیت‌هاب</span>
                <input type="text" name="github" value="<?= $v('github') ?>" placeholder="username">
            </label>
            <label class="form-row">
                <span class="form-label">دیسکورد</span>
                <input type="text" name="discord" value="<?= $v('discord') ?>" placeholder="username#0000">
            </label>
        </div>

        <label class="form-row">
            <span class="form-label">تخصص‌ها</span>
            <input type="text" name="specialties" value="<?= $v('specialties') ?>" placeholder="مثلاً: فرانت‌اند، اتوماسیون، طراحی UI (با ویرگول جدا کنید)">
        </label>

        <div class="form-row">
            <span class="form-label">ابزارهایی که با آن‌ها کار می‌کنی</span>
            <div class="chip-check-row">
                <?php foreach ($allTools as $t): $checked = in_array((int) $t['id'], $myToolIds ?? [], true); ?>
                    <label class="chip-check">
                        <input type="checkbox" name="tools[]" value="<?= (int) $t['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                        <span><?= e($t['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-accent">ذخیرهٔ پروفایل</button>
            <?php if (!empty($me['username'])): ?><a href="<?= e(url('/@' . $me['username'])) ?>" class="btn btn-ghost">مشاهدهٔ پروفایل</a><?php endif; ?>
        </div>
    </form>
</div>
