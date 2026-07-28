<?php /** نمایش پیام خطای عمومی */ ?>
<?php if ($__err = flash('error')): ?>
    <div class="container" style="margin-top:16px">
        <div class="alert alert-error"><?= e($__err) ?></div>
    </div>
<?php endif; ?>
