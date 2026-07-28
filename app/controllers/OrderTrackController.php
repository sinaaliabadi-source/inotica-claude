<?php
/**
 * OrderTrackController — پیگیری سفارش با کد سفارش + موبایل.
 */
final class OrderTrackController extends Controller
{
    public function form(): void
    {
        $this->view('checkout/track', [
            'title'      => 'پیگیری سفارش — اینوتیکا',
            'nav_active' => '',
            'order'      => null,
            'keys'       => [],
            'searched'   => false,
        ]);
    }

    public function track(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('order_track')) {
            flash('error', 'تعداد تلاش‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/order/track');
        }

        $code   = trim((string) post('order_code', ''));
        $mobile = trim((string) post('mobile', ''));

        $order = ($code !== '' && valid_mobile($mobile))
            ? Order::findByCodeAndMobile($code, $mobile)
            : null;

        $this->view('checkout/track', [
            'title'      => 'پیگیری سفارش — اینوتیکا',
            'nav_active' => '',
            'order'      => $order,
            'keys'       => ($order && $order['status'] === 'paid') ? LicenseKey::forOrder((int) $order['id']) : [],
            'searched'   => true,
            'inCode'     => $code,
            'inMobile'   => $mobile,
        ]);
    }
}
