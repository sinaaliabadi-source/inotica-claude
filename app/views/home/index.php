<?php
/** صفحهٔ اصلی کامل — منطبق با پروتوتایپ */
$trustItems = [
    ['title' => 'ارزیابی فنی قبل از انتشار', 'desc' => 'کد، امنیت و کیفیت دیتابیس هر محصول قبل از عرضه بررسی می‌شود.', 'cls' => 'trust--brand'],
    ['title' => 'نصب و استقرار توسط متخصص', 'desc' => 'تیم فنی فروشنده یا اینوتیکا نصب را روی سرور شما انجام می‌دهد.', 'cls' => 'trust--accent'],
    ['title' => 'پشتیبانی و ضمانت بازگشت', 'desc' => '۳ ماه پشتیبانی رایگان همراه هر خرید، با ضمانت بازگشت وجه.', 'cls' => 'trust--success'],
];
$pipelineSteps = [
    ['n' => '۱', 'label' => 'پروژه خام', 'hasArrow' => true],
    ['n' => '۲', 'label' => 'ارزیابی فنی', 'hasArrow' => true],
    ['n' => '۳', 'label' => 'لایسنس و مستندسازی', 'hasArrow' => true],
    ['n' => '۴', 'label' => 'نصب و استقرار', 'hasArrow' => true],
    ['n' => '۵', 'label' => 'سیستم زنده در یک کسب‌وکار', 'hasArrow' => false],
];
$howSteps = [
    ['n' => '۱', 'title' => 'انتخاب و دموی آنلاین', 'desc' => 'یک سیستم آماده پیدا می‌کنی که دقیقاً همون کاری رو می‌کنه که لازم داری، و همون‌جا دموی زنده‌اش رو امتحان می‌کنی.'],
    ['n' => '۲', 'title' => 'ارزیابی فنی را ببین', 'desc' => 'قبل از هر تصمیمی، گزارش شفاف امنیت، تست نصب و کیفیت دیتابیس همون محصول رو می‌بینی.'],
    ['n' => '۳', 'title' => 'خرید با لایسنس شفاف', 'desc' => 'لایسنس شخصی، تجاری یا آژانسی رو انتخاب می‌کنی و همون‌جا خرید رو نهایی می‌کنی.'],
    ['n' => '۴', 'title' => 'نصب و تحویل', 'desc' => 'تیم فنی همون سیستم رو روی سرور تو نصب می‌کنه و تبدیل می‌شه به یک سیستم زنده در کسب‌وکارت.'],
];
$caseStudies = [
    ['title' => 'پخش مواد غذایی', 'beforeNum' => '۲-۳ دقیقه', 'beforeText' => 'تأیید هر فاکتور با تماس تلفنی', 'afterNum' => 'لحظه‌ای', 'afterText' => 'تأیید فاکتور مستقیم در سیستم', 'product' => 'فروشگار'],
    ['title' => 'کلینیک دندانپزشکی', 'beforeNum' => '٪۴۰', 'beforeText' => 'نوبت‌هایی که با تماس از دست می‌رفت', 'afterNum' => '۲۴ ساعته', 'afterText' => 'رزرو آنلاین بدون وقفه', 'product' => 'نوبت‌یار'],
    ['title' => 'فروشگاه پوشاک ۳ شعبه‌ای', 'beforeNum' => 'اکسل', 'beforeText' => 'مغایرت مداوم موجودی بین شعبه‌ها', 'afterNum' => 'یکپارچه', 'afterText' => 'موجودی لحظه‌ای در همه شعبه‌ها', 'product' => 'انبارپلاس'],
];
$consultMobile = flash('consult_ok');
?>

<?php include __DIR__ . '/../partials/flash.php'; ?>

<!-- هیرو + جستجو -->
<section class="hero">
    <div class="container hero-inner">
        <span class="hero-eyebrow">مشاورهٔ رایگان انتخاب نرم‌افزار</span>
        <h1 class="hero-title">نرم‌افزار آمادهٔ کسب‌وکارت را همین هفته راه بینداز</h1>
        <p class="hero-lead">
            به‌جای ساخت نرم‌افزار از صفر، از میان ده‌ها سیستم CRM، حسابداری، انبارداری، رزرو و
            اتوماسیون که اینوتیکا از نظر فنی ارزیابی کرده انتخاب کن، دموی زنده‌اش را ببین و با نصب
            و پشتیبانی تحویل بگیر.
        </p>
        <form class="hero-search" method="get" action="<?= e(url('/products')) ?>">
            <input type="text" name="q" placeholder="دنبال چه سیستمی هستی؟ مثلاً حسابداری، رزرو نوبت ...">
            <button type="submit" class="btn btn-primary">جستجو</button>
        </form>
        <div class="hero-chips">
            <?php foreach ($categories as $c): ?>
                <a class="chip" href="<?= e(url('/products?cat=' . rawurlencode($c['slug']))) ?>"><?= e($c['title']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- محصولات منتخب -->
<section class="container section">
    <div class="section-head">
        <h2 class="section-title">محصولات منتخب</h2>
        <a class="section-link" href="<?= e(url('/products')) ?>">مشاهدهٔ همه محصولات ←</a>
    </div>
    <?php if (!empty($featured)): ?>
        <div class="product-grid">
            <?php foreach ($featured as $prod): ?>
                <?php include __DIR__ . '/../partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card empty-state">
            <p>هنوز محصولی منتشر نشده است. اگر سیستمی می‌خواهی، در «سیستم‌یاب» ثبتش کن تا سازنده‌ها برایت بسازند.</p>
            <a href="<?= e(url('/sistemyab')) ?>" class="btn btn-primary">رفتن به سیستم‌یاب</a>
        </div>
    <?php endif; ?>
</section>

<!-- چرا اینوتیکا + مانیفست + پایپ‌لاین -->
<section class="why-section">
    <div class="container">
        <span class="section-eyebrow">چرا اینوتیکا</span>
        <h2 class="why-title">اینوتیکا ساخته‌های خام را به سیستم‌های قابل اتکا تبدیل می‌کند.</h2>
        <p class="manifesto">«هیچ سیستمی که یک بار ساخته شده، نباید دوباره از صفر ساخته بشه.»</p>

        <?php $steps = $pipelineSteps; include __DIR__ . '/../partials/pipeline.php'; ?>

        <div class="trust-grid">
            <?php foreach ($trustItems as $t): ?>
                <div class="trust-item <?= e($t['cls']) ?>">
                    <span class="trust-dot"></span>
                    <h3><?= e($t['title']) ?></h3>
                    <p><?= e($t['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- چطور کار می‌کند -->
<section class="container section">
    <h2 class="section-title center">چطور کار می‌کند</h2>
    <div class="how-grid">
        <?php foreach ($howSteps as $s): ?>
            <div class="how-step">
                <div class="how-num"><?= e($s['n']) ?></div>
                <h3><?= e($s['title']) ?></h3>
                <p><?= e($s['desc']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="sistemyab-inline">
        سیستمی که می‌خوای پیدا نشد؟ در «سیستم‌یاب» نیازت را ثبت کن تا سازنده‌ها برایت پیشنهاد بدهند.
        <a href="<?= e(url('/sistemyab')) ?>">مشاهدهٔ سیستم‌یاب ←</a>
    </div>
</section>

<!-- قصه‌های تبدیل -->
<section class="stories-section">
    <div class="container">
        <h2 class="section-title center">قصه‌های تبدیل</h2>
        <p class="section-sub center">پروژه‌های خامی که با اینوتیکا به سیستم‌های زنده تبدیل شدند.</p>
        <div class="stories-grid">
            <?php foreach ($caseStudies as $cs): ?>
                <div class="story-card">
                    <h3 class="story-title"><?= e($cs['title']) ?></h3>
                    <div class="story-ba">
                        <div class="story-before">
                            <span class="ba-label">قبل</span>
                            <span class="ba-num"><?= e($cs['beforeNum']) ?></span>
                            <span class="ba-text"><?= e($cs['beforeText']) ?></span>
                        </div>
                        <div class="story-arrow">←</div>
                        <div class="story-after">
                            <span class="ba-label">بعد</span>
                            <span class="ba-num"><?= e($cs['afterNum']) ?></span>
                            <span class="ba-text"><?= e($cs['afterText']) ?></span>
                        </div>
                    </div>
                    <div class="story-product">با «<?= e($cs['product']) ?>»</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- بنر سیستم‌یاب -->
<section class="container section">
    <div class="sistemyab-banner">
        <div>
            <h2>سیستمی که می‌خوای پیدا نشد؟ سفارش بده تا برات ساخته بشه</h2>
            <p>نیازت را ثبت کن، سازنده‌های تأییدشدهٔ اینوتیکا پیشنهاد قیمت و زمان می‌دهند و با پرداخت امن مرحله‌ای ساخته و تحویل داده می‌شود.</p>
        </div>
        <a href="<?= e(url('/sistemyab')) ?>" class="btn btn-accent btn-lg">ثبت نیاز جدید</a>
    </div>
</section>

<!-- فرم مشاورهٔ رایگان -->
<section class="consult-section" id="consult">
    <div class="container consult-inner">
        <?php if ($consultMobile): ?>
            <div class="consult-card consult-success">
                <div class="success-check">✓</div>
                <h2>درخواستت ثبت شد!</h2>
                <p>کارشناسان اینوتیکا ظرف ۲۴ ساعت آینده با شمارهٔ <?= e(fa_digits($consultMobile)) ?> تماس می‌گیرند و بهترین گزینه را برایت پیشنهاد می‌دهند.</p>
            </div>
        <?php else: ?>
            <div class="consult-card">
                <h2>هنوز مطمئن نیستی کدام سیستم مناسب توست؟</h2>
                <p>فرم مشاورهٔ رایگان را پر کن، کارشناس‌های ما بهترین گزینه را پیشنهاد می‌دهند.</p>
                <form method="post" action="<?= e(url('/consult')) ?>" class="consult-form">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <label class="field"><span class="field-label">نام</span>
                            <input type="text" name="name" value="<?= old('consult_name') ?>" required></label>
                        <label class="field"><span class="field-label">موبایل</span>
                            <input type="tel" name="mobile" inputmode="numeric" value="<?= old('consult_mobile') ?>" placeholder="09xxxxxxxxx" required></label>
                    </div>
                    <label class="field"><span class="field-label">نوع کسب‌وکار</span>
                        <select name="biz_type">
                            <?php foreach ($bizOptions as $b): ?>
                                <option<?= old('consult_biz') === $b ? ' selected' : '' ?>><?= e($b) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">درخواست مشاورهٔ رایگان</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
