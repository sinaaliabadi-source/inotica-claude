<?php
/**
 * SellerOrderController — سفارش‌هایی که شامل محصولات این فروشنده‌اند (پرامپت #۲).
 * امنیت داده: دسترسی فقط به سفارش‌هایی که قلمی از این فروشنده دارند؛ در غیر این صورت 404.
 */
final class SellerOrderController extends SellerBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureActive();
    }

    public function index(): void
    {
        $this->seller('orders/index', [
            'title'         => 'سفارش‌های من',
            'seller_active' => 'orders',
            'orders'        => Order::forSeller($this->sellerId()),
        ]);
    }

    public function show(array $params): void
    {
        $order = Order::findForSeller((int) ($params['id'] ?? 0), $this->sellerId());
        if (!$order) {
            abort(404);
        }
        // فقط اقلام متعلق به این فروشنده نشان داده می‌شود (نه کل سفارش).
        $items = Order::itemsForSeller((int) $order['id'], $this->sellerId());
        $sellerTotal = 0;
        foreach ($items as $it) {
            $sellerTotal += (int) $it['unit_price'] * (int) $it['quantity'];
        }

        $split = Commission::breakdown($sellerTotal);   // تفکیک سهم پلتفرم/خالص (پرامپت #۱۱)

        $this->seller('orders/show', [
            'title'         => 'سفارش ' . $order['order_code'],
            'seller_active' => 'orders',
            'order'         => $order,
            'items'         => $items,
            'sellerTotal'   => $sellerTotal,
            'commission'    => $split['commission'],
            'sellerNet'     => $split['net'],
            'commissionPct' => Commission::percent(),
        ]);
    }
}
