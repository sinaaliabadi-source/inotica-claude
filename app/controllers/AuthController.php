<?php
/**
 * AuthController — ورود یکپارچهٔ هر سه نقش (admin/seller/buyer) از یک صفحه.
 * مسیرها: GET/POST /login , GET /logout
 * پس از ورود بر اساس نقش به داشبورد مربوطه ریدایرکت می‌شود.
 */
final class AuthController extends Controller
{
    protected string $layout = 'public';   // داخل قالب اصلی سایت (هدر/فوتر عمومی) — پرامپت #۸

    public function showLogin(): void
    {
        // اگر از قبل وارد شده، مستقیم به داشبورد نقشش
        if (Auth::check()) {
            redirect(Auth::dashboardPath());
        }
        $this->view('auth/login', [
            'title'      => 'ورود به اینوتیکا',
            'nav_active' => '',
        ]);
    }

    public function login(): void
    {
        $this->requirePost();

        // محدودیت نرخ روی تلاش ورود (مشترک همهٔ نقش‌ها)
        if (!RateLimiter::attempt('login')) {
            flash('error', 'تعداد تلاش‌های ورود زیاد است. چند دقیقه بعد دوباره تلاش کنید.');
            redirect('/login');
        }

        $email    = trim((string) post('email', ''));
        $password = (string) post('password', '');

        if ($email === '' || $password === '') {
            flash('error', 'ایمیل و رمز عبور را وارد کنید.');
            set_old(['email' => $email]);
            redirect('/login');
        }

        // هر سه نقش مجازند؛ پیام خطا عمومی است و نقش/دلیل را افشا نمی‌کند.
        $user = Auth::attempt($email, $password, ['admin', 'seller', 'buyer']);
        if (!$user) {
            flash('error', 'ایمیل یا رمز اشتباه است.');
            set_old(['email' => $email]);
            redirect('/login');
        }

        clear_old();
        redirect(Auth::dashboardPath($user['role']));
    }

    /** خروج — پاک‌سازی سشن و بازگشت به خانه (GET یا POST) */
    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}
