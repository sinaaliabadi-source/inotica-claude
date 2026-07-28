<?php
/**
 * AdminBaseController — پایهٔ همهٔ کنترلرهای پنل.
 * چک نقش ادمین در سازنده اجرا می‌شود، پس هر اکشن محافظت‌شده است.
 */
abstract class AdminBaseController extends Controller
{
    protected string $layout = 'admin';

    public function __construct()
    {
        Auth::requireAdmin();
    }

    /** رندر ویوی ادمین با نشان‌کردن آیتم فعال سایدبار */
    protected function admin(string $template, array $data = []): void
    {
        $this->view('admin/' . $template, $data);
    }
}
