<?php
/**
 * PaymentController — بازگشت از درگاه، تأیید پرداخت، تولید لایسنس، صفحهٔ موفقیت.
 */
final class PaymentController extends Controller
{
    /** callback زرین‌پال: /payment/callback?Authority=..&Status=OK|NOK */
    public function callback(): void
    {
        $authority = trim((string) get('Authority', ''));
        $status    = (string) get('Status', '');

        if ($authority === '') {
            abort(404);
        }
        $payment = Payment::findByAuthority($authority);
        if (!$payment) {
            abort(404);
        }

        $orderId = (int) $payment['order_id'];

        // اگر قبلاً پرداخت و پردازش شده، مستقیم به موفقیت
        if ($payment['order_status'] === 'paid' || $payment['status'] === 'paid') {
            $_SESSION['last_order'] = $orderId;
            redirect('/checkout/success');
        }

        // کاربر پرداخت را لغو کرد
        if (strtoupper($status) !== 'OK') {
            Payment::markFailed((int) $payment['id'], 'canceled');
            redirect('/checkout/failed?order=' . rawurlencode($payment['order_code']));
        }

        // تأیید نزد زرین‌پال
        $res = Zarinpal::verify((int) $payment['amount'], $authority);
        if (!$res['ok']) {
            Payment::markFailed((int) $payment['id'], 'failed', $res['raw'] ?? null);
            flash('error', $res['error'] ?? 'تأیید پرداخت ناموفق بود.');
            redirect('/checkout/failed?order=' . rawurlencode($payment['order_code']));
        }

        // موفق: علامت‌گذاری + تولید لایسنس (به‌صورت idempotent)
        Database::beginTransaction();
        try {
            Payment::markPaid((int) $payment['id'], $res['ref_id'], $res['raw'] ?? null);
            Order::markPaid($orderId);

            if (!LicenseKey::existsForOrder($orderId)) {
                foreach (Order::items($orderId) as $item) {
                    LicenseKey::generate([
                        'order_id'      => $orderId,
                        'order_item_id' => (int) $item['id'],
                        'product_id'    => $item['product_id'] !== null ? (int) $item['product_id'] : null,
                        'license_id'    => $item['license_id'] !== null ? (int) $item['license_id'] : null,
                    ]);
                }
            }

            // واریز درآمد خالص فروش به کیف‌پول فروشنده‌ها (idempotent، داخل همین تراکنش) — پرامپت‌های #۵ و #۱۱
            WalletService::creditOrderSales($orderId);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[PAY] finalize failed: ' . $e->getMessage());
            flash('error', 'خطا در نهایی‌سازی سفارش. با پشتیبانی تماس بگیرید.');
            redirect('/checkout/failed?order=' . rawurlencode($payment['order_code']));
        }

        // اطلاع‌رسانی (stub)
        $order = Order::find($orderId);
        Notify::orderPaid($order, LicenseKey::forOrder($orderId));

        $_SESSION['last_order'] = $orderId;
        redirect('/checkout/success');
    }

    /** صفحهٔ موفقیت — از سشن آخرین سفارش خوانده می‌شود */
    public function success(): void
    {
        $orderId = (int) ($_SESSION['last_order'] ?? 0);
        $order   = $orderId ? Order::find($orderId) : null;
        if (!$order || $order['status'] !== 'paid') {
            redirect('/order/track');
        }
        $this->view('checkout/success', [
            'title'      => 'پرداخت موفق — اینوتیکا',
            'nav_active' => '',
            'order'      => $order,
            'keys'       => LicenseKey::forOrder($orderId),
        ]);
    }

    public function failed(): void
    {
        $this->view('checkout/failed', [
            'title'      => 'پرداخت ناموفق — اینوتیکا',
            'nav_active' => '',
            'code'       => (string) get('order', ''),
        ]);
    }
}
