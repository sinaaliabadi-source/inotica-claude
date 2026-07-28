<?php
/**
 * EmailVerificationController — تأیید ایمیل اجباری پیش از پست‌کردن.
 * صدور توکن، ارسال لینک (فعلاً از طریق Notify که در فایل log می‌کند) و مصرف توکن.
 */
final class EmailVerificationController extends CommunityBaseController
{
    /** صفحهٔ راهنمای تأیید ایمیل */
    public function notice(): void
    {
        $this->requireLogin();
        $user = $this->currentUser();
        if ($user && $user['email_verified_at'] !== null) {
            flash('community_ok', 'ایمیل شما قبلاً تأیید شده است.');
            redirect('/community');
        }
        $this->view('community/verify_notice', [
            'title'      => 'تأیید ایمیل — اینوتیکا',
            'nav_active' => 'community',
            'me'         => $user,
        ]);
    }

    /** ارسال مجدد لینک تأیید */
    public function resend(): void
    {
        $this->requirePost();
        $this->requireLogin();
        $user = $this->currentUser();
        if (!$user) {
            redirect('/login');
        }
        if ($user['email_verified_at'] !== null) {
            redirect('/community');
        }
        if (!RateLimiter::attempt('verify_resend')) {
            flash('error', 'کمی صبر کنید و دوباره تلاش کنید.');
            redirect('/verify-email');
        }

        $raw  = EmailVerification::issue((int) $user['id']);
        $link = url('/verify-email/' . $raw);
        Notify::email(
            (string) $user['email'],
            'تأیید ایمیل اینوتیکا',
            "برای فعال‌سازی حساب کامیونیتی روی این لینک بزنید:\n" . $link
        );

        flash('community_ok', 'لینک تأیید به ایمیل شما ارسال شد. صندوق ورودی (و اسپم) را بررسی کنید.');
        redirect('/verify-email');
    }

    /** مصرف توکن از لینک ایمیل */
    public function verify(array $params): void
    {
        $token = (string) ($params['token'] ?? '');
        $userId = EmailVerification::consume($token);

        if ($userId === null) {
            flash('error', 'لینک تأیید نامعتبر یا منقضی شده است. لینک تازه بگیرید.');
            redirect(Auth::check() ? '/verify-email' : '/login');
        }

        flash('community_ok', 'ایمیل شما با موفقیت تأیید شد. حالا می‌توانید شوکیس ثبت کنید!');
        redirect(Auth::check() ? '/community' : '/login');
    }
}
