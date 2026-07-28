<?php
/**
 * BuyerOrderController — سفارش‌ها و دانلودهای خریدار.
 * امنیت داده: هر کوئری به user_id کاربر لاگین‌شده محدود است؛ سفارش دیگران → 404.
 */
final class BuyerOrderController extends BuyerBaseController
{
    /** فهرست سفارش‌های همین کاربر */
    public function index(): void
    {
        $this->buyer('orders/index', [
            'title'        => 'سفارش‌های من',
            'buyer_active' => 'orders',
            'orders'       => Order::forUser(Auth::id()),
        ]);
    }

    /** جزئیات یک سفارش — فقط اگر متعلق به همین کاربر باشد */
    public function show(array $params): void
    {
        $order = Order::findForUser((int) ($params['id'] ?? 0), Auth::id());
        if (!$order) {
            abort(404);
        }

        $this->buyer('orders/show', [
            'title'        => 'سفارش ' . $order['order_code'],
            'buyer_active' => 'orders',
            'order'        => $order,
            'items'        => Order::items((int) $order['id']),
            'keys'         => LicenseKey::forOrder((int) $order['id']),
        ]);
    }

    /** فهرست کلیدهای لایسنس/فایل‌های قابل دانلود این کاربر */
    public function downloads(): void
    {
        $this->buyer('downloads', [
            'title'        => 'دانلودها و لایسنس‌ها',
            'buyer_active' => 'downloads',
            'keys'         => LicenseKey::forUser(Auth::id()),
        ]);
    }
}
