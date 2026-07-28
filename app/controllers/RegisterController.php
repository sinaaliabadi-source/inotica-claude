<?php
/**
 * RegisterController — ثبت‌نام خریدار و فروشنده (انتخاب نقش در همان فرم).
 * مسیرها: GET/POST /register
 * خریدار بلافاصله فعال می‌شود؛ فروشنده با حساب کاربری فعال (برای ورود) ولی
 * رکورد فروشندگی «در انتظار تأیید» ساخته می‌شود و تا تأیید ادمین محصولش منتشر نمی‌شود.
 */
final class RegisterController extends Controller
{
    protected string $layout = 'public';   // داخل قالب اصلی سایت — پرامپت #۸

    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect(Auth::dashboardPath());
        }
        $role = post('role') === 'seller' || get('role') === 'seller' ? 'seller' : 'buyer';
        $this->view('auth/register', [
            'title'      => 'ثبت‌نام — اینوتیکا',
            'nav_active' => '',
            'role'       => $role,
        ]);
    }

    public function register(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('register')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/register');
        }

        $role     = post('role') === 'seller' ? 'seller' : 'buyer';
        $name     = trim((string) post('name', ''));
        $email    = trim(mb_strtolower((string) post('email', '')));
        $mobile   = trim((string) post('mobile', ''));
        $password = (string) post('password', '');
        $confirm  = (string) post('password_confirm', '');

        $old = ['name' => $name, 'email' => $email, 'mobile' => $mobile, 'role' => $role];

        // اعتبارسنجی ورودی‌ها
        if (!valid_name($name)) {
            $this->fail('نام معتبر وارد کنید (حداقل ۲ نویسه).', $old);
        }
        if ($email === '' || !valid_email($email)) {
            $this->fail('ایمیل معتبر وارد کنید.', $old);
        }
        // موبایل برای فروشنده الزامی است (راه ارتباطی)، برای خریدار اختیاری
        if ($role === 'seller' && !valid_mobile($mobile)) {
            $this->fail('برای حساب فروشنده، شمارهٔ موبایل معتبر (09xxxxxxxxx) لازم است.', $old);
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

        $userId = $role === 'seller'
            ? $this->createSeller($name, $email, $mobile, $password)
            : $this->createBuyer($name, $email, $mobile, $password);

        clear_old();
        // ورود خودکار پس از ثبت‌نام
        $user = User::find($userId);
        if ($user) {
            Auth::login($user);
        }

        // صدور و ارسال لینک تأیید ایمیل (لازم برای انتشار در کامیونیتی)
        try {
            $raw = EmailVerification::issue($userId);
            Notify::email($email, 'تأیید ایمیل اینوتیکا', "برای فعال‌سازی حساب روی این لینک بزنید:\n" . url('/verify-email/' . $raw));
        } catch (\Throwable $e) {
            error_log('[register.verify] ' . $e->getMessage());
        }

        if ($role === 'seller') {
            flash('seller_ok', 'حساب فروشندگی شما ساخته شد و در انتظار تأیید ادمین است. می‌توانید نمایه و محصولات (پیش‌نویس) خود را آماده کنید.');
            redirect('/seller/dashboard');
        }

        flash('buyer_ok', 'خوش آمدید! حساب شما ساخته شد. برای انتشار در کامیونیتی، ایمیل خود را تأیید کنید.');
        redirect('/buyer/dashboard');
    }

    /** ساخت حساب خریدار (بلافاصله فعال) و بازگرداندن user_id */
    private function createBuyer(string $name, string $email, string $mobile, string $password): int
    {
        return Database::insert(
            'INSERT INTO users (role, name, email, mobile, password_hash, status)
             VALUES ("buyer", ?, ?, ?, ?, "active")',
            [$name, $email, $mobile !== '' ? $mobile : null, password_hash($password, PASSWORD_DEFAULT)]
        );
    }

    /** ساخت حساب فروشنده (کاربر فعال + رکورد فروشندگی pending) و بازگرداندن user_id */
    private function createSeller(string $name, string $email, string $mobile, string $password): int
    {
        // اسلاگ یکتا از نام
        $slug = slugify($name) ?: 'seller';
        while (Seller::slugExists($slug)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }
        // سال عضویت به شمسی
        [$jy] = gregorian_to_jalali((int) date('Y'), (int) date('n'), (int) date('j'));

        try {
            Seller::createWithUser([
                'display_name'      => $name,
                'email'             => $email,
                'mobile'            => $mobile !== '' ? $mobile : null,
                'password_hash'     => password_hash($password, PASSWORD_DEFAULT),
                'slug'              => $slug,
                'bio'               => null,
                'member_since_year' => $jy,
                'avg_response_hours'=> null,
                'sales_count'       => 0,
                'rating'            => 0,
                'resolve_rate'      => 0,
                'badges'            => null,
                'status'            => 'pending',   // در انتظار تأیید ادمین
            ]);
        } catch (\Throwable $e) {
            error_log('[register.seller] ' . $e->getMessage());
            $this->fail('خطا در ساخت حساب فروشنده. دوباره تلاش کنید.', ['name' => $name, 'email' => $email, 'mobile' => $mobile, 'role' => 'seller']);
        }

        $user = User::findByEmail($email);
        return (int) ($user['id'] ?? 0);
    }

    /** خطای اعتبارسنجی: ذخیرهٔ مقادیر قبلی و بازگشت به فرم */
    private function fail(string $msg, array $old): void
    {
        flash('error', $msg);
        set_old($old);
        redirect('/register' . (($old['role'] ?? '') === 'seller' ? '?role=seller' : ''));
    }
}
