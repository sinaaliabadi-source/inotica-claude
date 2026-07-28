<?php
/**
 * SellerBaseController — پایهٔ همهٔ کنترلرهای پنل فروشنده.
 * چک نقش فروشنده در سازنده اجرا می‌شود و رکورد فروشنده (sellers) در دسترس اکشن‌ها قرار می‌گیرد.
 * توسعهٔ کامل پنل فروشنده در فاز بعد (پرامپت #۲) انجام می‌شود.
 */
abstract class SellerBaseController extends Controller
{
    protected string $layout = 'seller';

    /** رکورد فروشنده متعلق به کاربر جاری (WHERE user_id = Auth::id()) یا null */
    protected ?array $seller = null;

    public function __construct()
    {
        Auth::requireSeller();
        $this->seller = Database::fetch(
            'SELECT * FROM sellers WHERE user_id = ? LIMIT 1',
            [Auth::id()]
        );
    }

    /** آیا حساب فروشنده فعال است؟ */
    protected function isActive(): bool
    {
        return $this->seller && ($this->seller['status'] ?? '') === 'active';
    }

    /**
     * اکشن‌هایی که به حساب فعال نیاز دارند (افزودن محصول، سفارش‌ها) این را صدا می‌زنند؛
     * اگر حساب هنوز تأیید نشده باشد، به داشبورد (صفحهٔ «در انتظار تأیید») برمی‌گردد.
     */
    protected function ensureActive(): void
    {
        if (!$this->isActive()) {
            flash('error', 'حساب فروشندگی شما هنوز تأیید نشده است.');
            redirect('/seller/dashboard');
        }
    }

    /** شناسهٔ فروشندهٔ جاری (۰ اگر رکورد نداشته باشد) */
    protected function sellerId(): int
    {
        return (int) ($this->seller['id'] ?? 0);
    }

    /** رندر ویوی فروشنده با نشان‌کردن آیتم فعال سایدبار */
    protected function seller(string $template, array $data = []): void
    {
        $data['seller'] = $data['seller'] ?? $this->seller;
        $this->view('seller/' . $template, $data);
    }
}
