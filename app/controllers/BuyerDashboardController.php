<?php
/**
 * BuyerDashboardController — خلاصهٔ پنل خریدار:
 * تعداد سفارش‌ها، آخرین سفارش‌ها و نیازهای ثبت‌شده. فقط دادهٔ کاربر لاگین‌شده.
 */
final class BuyerDashboardController extends BuyerBaseController
{
    public function index(): void
    {
        $uid = Auth::id();

        $this->buyer('dashboard', [
            'title'          => 'داشبورد من',
            'buyer_active'   => 'dashboard',
            'ordersCount'    => Order::countForUser($uid),
            'recentOrders'   => Order::forUser($uid, 5),
            'needsCount'     => Need::countForUser($uid),
            'downloadsCount' => LicenseKey::countForUser($uid),
        ]);
    }
}
