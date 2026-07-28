<?php
/** فروشنده شو — محتوای پروتوتایپ + فرم ثبت اولیه (leads نوع seller) */
$becomeMobile = flash('become_ok');
$creatorPipeline = [
    ['n' => '۱', 'label' => 'تو می‌سازی', 'hasArrow' => true],
    ['n' => '۲', 'label' => 'ما ارزیابی می‌کنیم', 'hasArrow' => true],
    ['n' => '۳', 'label' => 'صفحهٔ فروش و لایسنس', 'hasArrow' => true],
    ['n' => '۴', 'label' => 'فروش، نصب، پشتیبانی', 'hasArrow' => true],
    ['n' => '۵', 'label' => 'درآمد پایدار برای تو', 'hasArrow' => false],
];
$sellerPaths = [
    ['title' => 'فروش چندباره با لایسنس', 'desc' => 'محصولت را یک‌بار می‌سازی و بارها با لایسنس شخصی، تجاری یا آژانسی می‌فروشی.'],
    ['title' => 'فروش محصول + خدمات نصب و شخصی‌سازی', 'desc' => 'علاوه بر فروش فایل، نصب و شخصی‌سازی را هم به عنوان خدمت ارائه می‌دهی.'],
    ['title' => 'واگذاری کامل پروژه', 'desc' => 'اگر نمی‌خواهی درگیر فروش و پشتیبانی باشی، پروژه را کامل به اینوتیکا واگذار می‌کنی.'],
];
$sellerBenefits = ['ارزیابی فنی رایگان اولیه', 'صفحهٔ فروش حرفه‌ای برای محصولت', 'درگاه پرداخت و تسویه', 'مدیریت لایسنس و نسخه‌ها', 'دسترسی به خریدار کسب‌وکاری واقعی'];
?>

<?php include __DIR__ . '/../partials/flash.php'; ?>

<section class="hero">
    <div class="container hero-inner">
        <span class="hero-eyebrow">فروشنده شو</span>
        <h1 class="hero-title">چیزی که ساختی، لیاقت زنده موندن داره</h1>
        <p class="hero-lead">پروژه‌ای که برای خودت یا یک مشتری ساختی را به محصولی با لایسنس، مشتری و درآمد تبدیل کن — یا کاملش را واگذار کن.</p>
    </div>
</section>

<section class="why-section">
    <div class="container">
        <h2 class="why-title">تو می‌سازی، ما ارزیابی، فروش، نصب و پشتیبانی را سیستم می‌کنیم</h2>
        <?php $steps = $creatorPipeline; include __DIR__ . '/../partials/pipeline.php'; ?>
    </div>
</section>

<section class="container section">
    <div class="how-grid how-grid--3">
        <?php foreach ($sellerPaths as $sp): ?>
            <div class="how-step"><h3><?= e($sp['title']) ?></h3><p><?= e($sp['desc']) ?></p></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section become-layout">
    <div class="become-benefits card">
        <h3>چه چیزی از ما می‌گیری</h3>
        <ul class="feature-list">
            <?php foreach ($sellerBenefits as $b): ?><li>＋ <?= e($b) ?></li><?php endforeach; ?>
        </ul>
        <div class="become-hint">
            هنوز محصولی نساختی؟
            <a href="<?= e(url('/sistemyab')) ?>">از بورد سیستم‌یاب یک نیاز واقعی بردار و اولین محصولت را با مشتریِ از قبل آماده بساز ←</a>
        </div>
    </div>

    <div class="become-form-wrap card" id="seller-form">
        <?php if ($becomeMobile): ?>
            <div class="consult-success">
                <div class="success-check">✓</div>
                <h2>درخواستت ثبت شد!</h2>
                <p>تیم ارزیابی فنی اینوتیکا ظرف ۴۸ ساعت با شمارهٔ <?= e(fa_digits($becomeMobile)) ?> تماس می‌گیرد.</p>
            </div>
        <?php else: ?>
            <h2>شروع ارزیابی رایگان</h2>
            <form method="post" action="<?= e(url('/become-seller')) ?>" class="become-form">
                <?= csrf_field() ?>
                <div class="grid-2">
                    <label class="field"><span class="field-label">نام شما</span>
                        <input type="text" name="name" value="<?= old('su_name') ?>" required></label>
                    <label class="field"><span class="field-label">موبایل</span>
                        <input type="tel" name="mobile" inputmode="numeric" value="<?= old('su_mobile') ?>" placeholder="09xxxxxxxxx" required></label>
                </div>
                <label class="field"><span class="field-label">دستهٔ محصول</span>
                    <select name="category">
                        <?php foreach ($categoryNames as $cn): ?>
                            <option<?= old('su_category') === $cn ? ' selected' : '' ?>><?= e($cn) ?></option>
                        <?php endforeach; ?>
                    </select></label>
                <label class="field"><span class="field-label">لینک دموی محصول (اختیاری)</span>
                    <input type="url" name="demo_link" value="<?= old('su_demo') ?>" placeholder="https://"></label>
                <label class="field"><span class="field-label">توضیح کوتاه محصول</span>
                    <textarea name="description" rows="3"><?= old('su_desc') ?></textarea></label>
                <button type="submit" class="btn btn-primary btn-lg btn-block">شروع ارزیابی رایگان</button>
            </form>
        <?php endif; ?>
    </div>
</section>
