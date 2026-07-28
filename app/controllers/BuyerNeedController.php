<?php
/**
 * BuyerNeedController — ثبت نیاز از داخل پنل خریدار (پرامپت #۱۰).
 * ثبت نیاز فقط برای کاربر لاگین‌شده؛ نیاز تازه وضعیت «pending» می‌گیرد و پس از تأیید ادمین عمومی می‌شود (پرامپت #۹).
 */
final class BuyerNeedController extends BuyerBaseController
{
    /** فهرست نیازهای همین کاربر با وضعیت‌شان */
    public function index(): void
    {
        $this->buyer('needs/index', [
            'title'        => 'نیازهای من',
            'buyer_active' => 'needs',
            'needs'        => Need::forUser(Auth::id()),
        ]);
    }

    /** فرم ثبت نیاز */
    public function create(): void
    {
        $this->buyer('needs/create', [
            'title'          => 'ثبت نیاز جدید',
            'buyer_active'   => 'needs',
            'budgetOptions'  => ['۵ تا ۱۰ میلیون', '۱۰ تا ۲۰ میلیون', '۲۰ تا ۳۵ میلیون', 'بالای ۳۵ میلیون', 'نمی‌دانم، راهنمایی‌ام کنید'],
            'timelineOptions'=> ['در کمتر از یک ماه', '۱ تا ۳ ماه', 'بیشتر از ۳ ماه'],
        ]);
    }

    /** ذخیرهٔ نیاز */
    public function store(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('need_submit')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/buyer/needs/create');
        }

        $title    = trim((string) post('title', ''));
        $bizType  = trim((string) post('biz_type', ''));
        $problem  = trim((string) post('problem', ''));
        $budget   = trim((string) post('budget', ''));
        $timeline = trim((string) post('timeline', ''));

        if (mb_strlen($title) < 4) {
            flash('error', 'عنوان نیاز باید حداقل ۴ نویسه باشد.');
            set_old(compact('title', 'bizType', 'problem', 'budget', 'timeline'));
            redirect('/buyer/needs/create');
        }

        // اطلاعات تماس از پروفایل کاربر پر می‌شود
        $me = User::find((int) Auth::id());

        Need::createForBuyer([
            'user_id'        => (int) Auth::id(),
            'title'          => $title,
            'biz_type'       => $bizType !== '' ? $bizType : null,
            'oneliner'       => $problem !== '' ? mb_substr($problem, 0, 240) : null,
            'problem_desc'   => $problem !== '' ? $problem : null,
            'budget'         => $budget,
            'timeline'       => $timeline !== '' ? $timeline : null,
            'contact_name'   => $me['name'] ?? null,
            'contact_mobile' => $me['mobile'] ?? null,
        ]);

        clear_old();
        flash('buyer_ok', 'نیاز شما ثبت شد و پس از تأیید ادمین در سیستم‌یاب منتشر می‌شود.');
        redirect('/buyer/needs');
    }
}
