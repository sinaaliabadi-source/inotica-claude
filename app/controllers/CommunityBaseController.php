<?php
/**
 * CommunityBaseController — پایهٔ کنترلرهای کامیونیتی (فاز ۱).
 * قالب عمومی سایت را می‌گیرد و ابزارهای مشترک (کاربر فعلی، الزام تأیید ایمیل) دارد.
 */
abstract class CommunityBaseController extends Controller
{
    protected string $layout = 'public';

    /** رکورد کامل کاربر واردشده یا null */
    protected function currentUser(): ?array
    {
        $id = Auth::id();
        return $id ? User::find($id) : null;
    }

    /** الزام ورود؛ در غیر این صورت ریدایرکت به /login */
    protected function requireLogin(): void
    {
        Auth::requireLogin();
    }

    /**
     * الزام تأیید ایمیل پیش از پست‌کردن (شوکیس/کامنت).
     * اگر تأیید نشده باشد پیام و ریدایرکت به صفحهٔ راهنمای تأیید.
     */
    protected function requireVerified(): void
    {
        $this->requireLogin();
        if (!User::isVerified((int) Auth::id())) {
            flash('error', 'برای انتشار محتوا ابتدا باید ایمیل خود را تأیید کنید.');
            redirect('/verify-email');
        }
    }

    /** الزام داشتن یوزرنیم؛ برای پروفایل عمومی و انتشار لازم است */
    protected function requireUsername(): array
    {
        $user = $this->currentUser();
        if (!$user) {
            redirect('/login');
        }
        if (empty($user['username'])) {
            flash('error', 'برای ادامه ابتدا یک نام کاربری (یوزرنیم) انتخاب کنید.');
            redirect('/settings/profile');
        }
        return $user;
    }
}
