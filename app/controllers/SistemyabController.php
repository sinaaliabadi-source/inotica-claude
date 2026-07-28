<?php
/**
 * SistemyabController — بورد نیازها، ثبت نیاز، ارسال پیشنهاد سازنده.
 */
final class SistemyabController extends Controller
{
    public function board(): void
    {
        $status = (array) get('status', []);
        $filters = [
            'category'   => trim((string) get('cat', '')),
            'max_budget' => get('max_budget', ''),
            'status'     => array_map('strval', $status),
        ];

        // ثبت نیاز از این‌جا حذف شده و به پنل خریدار منتقل شده است (پرامپت #۱۰).
        // برای خریدار لاگین‌شده → فرم پنل، برای ناشناس → صفحهٔ ورود.
        $canPostNeed = Auth::check() && Auth::is('buyer');
        $needCtaUrl  = $canPostNeed ? '/buyer/needs/create' : '/login';

        $this->view('sistemyab/board', [
            'title'         => 'سیستم‌یاب — اینوتیکا',
            'nav_active'    => 'sistemyab',
            'filters'       => $filters,
            'needs'         => Need::filter($filters),
            'needCategories'=> Need::distinctCategories(),
            'canPostNeed'   => $canPostNeed,
            'needCtaUrl'    => $needCtaUrl,
        ]);
    }

    /**
     * ثبت نیاز عمومی غیرفعال شده است (پرامپت #۱۰).
     * ثبت نیاز فقط از پنل خریدار انجام می‌شود؛ این مسیر برای سازگاری، کاربر را هدایت می‌کند.
     */
    public function submitNeed(): void
    {
        if (Auth::check() && Auth::is('buyer')) {
            redirect('/buyer/needs/create');
        }
        redirect('/login');
    }

    /** ارسال پیشنهاد سازنده برای یک نیاز */
    public function submitProposal(array $params): void
    {
        $this->requirePost();
        $slug = (string) ($params['slug'] ?? '');
        $need = Need::findBySlug($slug);
        if (!$need) {
            abort(404);
        }

        if (!RateLimiter::attempt('proposal_submit')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/sistemyab#need-' . $need['id']);
        }

        $name    = trim((string) post('builder_name', ''));
        $mobile  = trim((string) post('builder_mobile', ''));
        $price   = (int) preg_replace('/\D+/', '', (string) post('price', ''));
        $duration= trim((string) post('duration', ''));
        $message = trim((string) post('message', ''));

        if (!valid_name($name) || !valid_mobile($mobile) || mb_strlen($message) < 5) {
            flash('error', 'نام، موبایل و توضیح پیشنهاد (حداقل ۵ نویسه) لازم است.');
            redirect('/sistemyab#need-' . $need['id']);
        }

        NeedProposal::create([
            'need_id'        => (int) $need['id'],
            'builder_name'   => $name,
            'builder_mobile' => $mobile,
            'price'          => $price > 0 ? $price : null,
            'duration'       => $duration !== '' ? $duration : null,
            'message'        => $message,
        ]);
        Need::incrementProposals((int) $need['id']);

        flash('proposal_ok', $need['title']);
        redirect('/sistemyab#need-' . $need['id']);
    }
}
