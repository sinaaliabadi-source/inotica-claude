<?php
/**
 * BuyerBaseController — پایهٔ همهٔ کنترلرهای پنل خریدار.
 * چک نقش خریدار در سازنده اجرا می‌شود، پس هر اکشن محافظت‌شده است.
 */
abstract class BuyerBaseController extends Controller
{
    protected string $layout = 'buyer';

    public function __construct()
    {
        Auth::requireBuyer();
    }

    /** رندر ویوی خریدار با نشان‌کردن آیتم فعال سایدبار */
    protected function buyer(string $template, array $data = []): void
    {
        $this->view('buyer/' . $template, $data);
    }
}
