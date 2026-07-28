<?php
/**
 * SellerWalletController — نمایش بالانس و تاریخچهٔ تراکنش‌های کیف‌پول فروشنده (پرامپت #۵).
 */
final class SellerWalletController extends SellerBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureActive();
    }

    public function index(): void
    {
        $sid  = $this->sellerId();
        $type = (string) get('type', '');

        $this->seller('wallet', [
            'title'         => 'کیف‌پول',
            'seller_active' => 'wallet',
            'balance'       => (int) ($this->seller['balance'] ?? 0),
            'transactions'  => WalletTransaction::forSeller($sid, $type),
            'filterType'    => $type,
        ]);
    }
}
