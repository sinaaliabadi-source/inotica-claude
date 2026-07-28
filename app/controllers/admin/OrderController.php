<?php
/**
 * OrderController (admin) — مدیریت سفارش‌ها و مشاهدهٔ پرداخت.
 */
final class AdminOrderController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', ''), 'q' => trim((string) get('q', ''))];
        $this->admin('orders/index', [
            'title'        => 'مدیریت سفارش‌ها',
            'admin_active' => 'orders',
            'orders'       => Order::listing($f),
            'filters'      => $f,
        ]);
    }

    public function show(array $params): void
    {
        $order = Order::find((int) ($params['id'] ?? 0));
        if (!$order) {
            abort(404);
        }
        $this->admin('orders/show', [
            'title'        => 'سفارش ' . e($order['order_code']),
            'admin_active' => 'orders',
            'order'        => $order,
            'items'        => Order::items((int) $order['id']),
            'payments'     => Payment::forOrder((int) $order['id']),
        ]);
    }

    public function updateStatus(array $params): void
    {
        $this->requirePost();
        $id     = (int) ($params['id'] ?? 0);
        $status = (string) post('status', '');
        Order::updateStatus($id, $status);

        // اگر سفارش به paid/delivered رسید، درآمد فروش را به کیف‌پول فروشنده‌ها واریز کن
        // (idempotent؛ اگر قبلاً از مسیر درگاه واریز شده باشد، دوباره واریز نمی‌شود) — پرامپت #۵
        if (in_array($status, ['paid', 'delivered'], true)) {
            try {
                WalletService::creditOrderSales($id);
            } catch (\Throwable $e) {
                error_log('[WALLET] admin credit failed for order ' . $id . ': ' . $e->getMessage());
                flash('admin_err', 'وضعیت به‌روزرسانی شد اما واریز کیف‌پول با خطا مواجه شد؛ لاگ را بررسی کنید.');
                redirect('/admin/orders/' . $id);
            }
        }

        flash('admin_ok', 'وضعیت سفارش به‌روزرسانی شد.');
        redirect('/admin/orders/' . $id);
    }
}
