<?php
/**
 * RegisterController — ثبت‌نام خریدار.
 * مسیرها: GET/POST /register
 * فقط نقش buyer اینجا ساخته می‌شود؛ ثبت فروشنده از مسیر «فروشنده شو» و تأیید ادمین است.
 */
final class RegisterController extends Controller
{
    protected string $layout = 'public';   // داخل قالب اصلی سایت — پرامپت #۸

    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect(Auth::dashboardPath());
        }
        $this->view('auth/register', [
            'title'      => 'ثبت‌نام خریدار — اینوتیکا',
            'nav_active' => '',
        ]);
    }

    public function register(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('register')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/register');
        }

        $name     = trim((string) post('name', ''));
        $email    = trim(mb_strtolower((string) post('email', '')));
        $mobile   = trim((string) post('mobile', ''));
        $password = (string) post('password', '');
        $confirm  = (string) post('password_confirm', '');

        $old = ['name' => $name, 'email' => $email, 'mobile' => $mobile];

        // اعتبارسنجی ورودی‌ها
        if (!valid_name($name)) {
            $this->fail('نام معتبر وارد کنید (حداقل ۲ نویسه).', $old);
        }
        if ($email === '' || !valid_email($email)) {
            $this->fail('ایمیل معتبر وارد کنید.', $old);
        }
        if ($mobile !== '' && !valid_mobile($mobile)) {
            $this->fail('شمارهٔ موبایل باید مثل 09xxxxxxxxx باشد.', $old);
        }
        if (mb_strlen($password) < 8) {
            $this->fail('رمز عبور باید حداقل ۸ نویسه باشد.', $old);
        }
        if ($password !== $confirm) {
            $this->fail('رمز عبور و تکرار آن یکسان نیستند.', $old);
        }

        // ایمیل یکتا
        if (User::findByEmail($email) !== null) {
            $this->fail('این ایمیل قبلاً ثبت شده است.', $old);
        }

        $userId = Database::insert(
            'INSERT INTO users (role, name, email, mobile, password_hash, status)
             VALUES ("buyer", ?, ?, ?, ?, "active")',
            [$name, $email, $mobile !== '' ? $mobile : null, password_hash($password, PASSWORD_DEFAULT)]
        );

        clear_old();
        // ورود خودکار پس از ثبت‌نام
        $user = User::find($userId);
        if ($user) {
            Auth::login($user);
        }

        // صدور و ارسال لینک تأیید ایمیل (لازم برای انتشار در کامیونیتی)
        try {
            $raw = EmailVerification::issue($userId);
            Notify::email($email, 'تأیید ایمیل اینوتیکا', "برای فعال‌سازی حساب کامیونیتی روی این لینک بزنید:\n" . url('/verify-email/' . $raw));
        } catch (\Throwable $e) {
            error_log('[register.verify] ' . $e->getMessage());
        }

        flash('buyer_ok', 'خوش آمدید! حساب شما ساخته شد. برای انتشار در کامیونیتی، ایمیل خود را تأیید کنید.');
        redirect('/buyer/dashboard');
    }

    /** خطای اعتبارسنجی: ذخیرهٔ مقادیر قبلی و بازگشت به فرم */
    private function fail(string $msg, array $old): void
    {
        flash('error', $msg);
        set_old($old);
        redirect('/register');
    }
}
