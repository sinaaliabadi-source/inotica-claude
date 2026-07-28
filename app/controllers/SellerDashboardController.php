<?php
/**
 * SellerDashboardController — داشبورد فروشنده (پرامپت #۲):
 * خلاصهٔ تعداد محصولات، فروش کل، بالانس کیف‌پول و آخرین سفارش‌ها. فقط دادهٔ خود فروشنده.
 * توجه: بالانس کیف‌پول در پرامپت #۵ کامل می‌شود؛ تا آن زمان اگر ستون balance نباشد ۰ نمایش داده می‌شود.
 */
final class SellerDashboardController extends SellerBaseController
{
    public function index(): void
    {
        // اگر حساب فروشنده هنوز تأیید نشده، صفحهٔ «در انتظار تأیید» نشان داده می‌شود.
        if (!$this->isActive()) {
            $this->seller('dashboard', [
                'title'         => 'پنل فروشنده',
                'seller_active' => 'dashboard',
                'pending'       => true,
            ]);
            return;
        }

        $sid   = $this->sellerId();
        $gross = Order::salesTotalForSeller($sid);
        // تفکیک سهم پلتفرم و درآمد خالص از کل فروش محقق‌شده (پرامپت #۱۱)
        $split = Commission::breakdown($gross);

        $this->seller('dashboard', [
            'title'          => 'داشبورد فروشنده',
            'seller_active'  => 'dashboard',
            'pending'        => false,
            'productsCount'  => Product::countForSeller($sid),
            'ordersCount'    => Order::countForSeller($sid),
            'salesTotal'     => $gross,
            'commissionPaid' => $split['commission'],
            'netIncome'      => $split['net'],
            'commissionPct'  => Commission::percent(),
            'balance'        => (int) ($this->seller['balance'] ?? 0),   // پرامپت #۵ این را پر می‌کند
            'recentOrders'   => Order::forSeller($sid, 5),
        ]);
    }
}
