<?php
/**
 * LeadController — ثبت فرم مشاورهٔ رایگان و درخواست فروشنده‌شو (جدول leads).
 */
final class LeadController extends Controller
{
    /** فرم مشاورهٔ رایگان صفحهٔ اصلی */
    public function consult(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('lead_consult')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/#consult');
        }

        $name   = trim((string) post('name', ''));
        $mobile = trim((string) post('mobile', ''));
        $biz    = trim((string) post('biz_type', ''));

        if (!$this->validName($name) || !$this->validMobile($mobile)) {
            flash('error', 'نام و شمارهٔ موبایل معتبر را وارد کنید.');
            set_old(['consult_name' => $name, 'consult_mobile' => $mobile, 'consult_biz' => $biz]);
            redirect('/#consult');
        }

        Lead::create([
            'type'     => 'consult',
            'name'     => $name,
            'mobile'   => $mobile,
            'biz_type' => $biz !== '' ? $biz : null,
        ]);

        clear_old();
        flash('consult_ok', $mobile);
        redirect('/#consult');
    }

    /** فرم ثبت اولیهٔ فروشنده/محصول (صفحهٔ «فروشنده شو») */
    public function becomeSeller(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('lead_seller')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/become-seller');
        }

        $name   = trim((string) post('name', ''));
        $mobile = trim((string) post('mobile', ''));
        $cat    = trim((string) post('category', ''));
        $demo   = trim((string) post('demo_link', ''));
        $desc   = trim((string) post('description', ''));

        if (!$this->validName($name) || !$this->validMobile($mobile)) {
            flash('error', 'نام و شمارهٔ موبایل معتبر را وارد کنید.');
            set_old([
                'su_name' => $name, 'su_mobile' => $mobile, 'su_category' => $cat,
                'su_demo' => $demo, 'su_desc' => $desc,
            ]);
            redirect('/become-seller');
        }

        // فقط لینک http/https پذیرفته می‌شود (اختیاری)
        $safeDemo = safe_http_url($demo);

        Lead::create([
            'type'        => 'seller',
            'name'        => $name,
            'mobile'      => $mobile,
            'category'    => $cat !== '' ? $cat : null,
            'demo_link'   => $safeDemo,
            'description' => $desc !== '' ? $desc : null,
        ]);

        clear_old();
        flash('become_ok', $mobile);
        redirect('/become-seller');
    }

    private function validName(string $v): bool
    {
        $len = mb_strlen($v);
        return $len >= 2 && $len <= 100;
    }

    private function validMobile(string $v): bool
    {
        return (bool) preg_match('/^09\d{9}$/', $v);
    }
}
