<?php
/**
 * AuthController (admin) — لاگین/لاگ‌اوت ادمین
 * مسیرها: GET/POST /admin/login , POST /admin/logout
 */
final class AdminAuthController extends Controller
{
    protected string $layout = 'none';

    public function showLogin(): void
    {
        // ورود یکپارچه شده است؛ این مسیر قدیمی به /login هدایت می‌شود (پرامپت #۱).
        redirect('/login');
    }

    public function login(): void
    {
        $this->requirePost();

        // محدودیت نرخ روی تلاش ورود
        if (!RateLimiter::attempt('admin_login')) {
            flash('error', 'تعداد تلاش‌های ورود زیاد است. چند دقیقه بعد دوباره تلاش کنید.');
            redirect('/admin/login');
        }

        $email    = trim((string) post('email', ''));
        $password = (string) post('password', '');

        if ($email === '' || $password === '') {
            flash('error', 'ایمیل و رمز عبور را وارد کنید.');
            set_old(['email' => $email]);
            redirect('/admin/login');
        }

        $user = Auth::attempt($email, $password, ['admin']);
        if (!$user) {
            flash('error', 'ایمیل یا رمز عبور نادرست است.');
            set_old(['email' => $email]);
            redirect('/admin/login');
        }

        clear_old();
        redirect('/admin');
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        redirect('/login');
    }
}
