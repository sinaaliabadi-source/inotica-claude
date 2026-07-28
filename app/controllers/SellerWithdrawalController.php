<?php
/**
 * SellerWithdrawalController — درخواست برداشت فروشنده (پرامپت #۶).
 * هنگام ثبت درخواست، مبلغ بلافاصله از بالانس کسر (رزرو) می‌شود تا دوبار خرج نشود؛
 * درخواست به «لیست انتظار» می‌رود تا ادمین دستی پرداخت کند. اگر رد شود، مبلغ برمی‌گردد.
 */
final class SellerWithdrawalController extends SellerBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureActive();
    }

    public function index(): void
    {
        $this->seller('withdrawals/index', [
            'title'         => 'برداشت‌ها',
            'seller_active' => 'wallet',
            'balance'       => (int) ($this->seller['balance'] ?? 0),
            'requests'      => WithdrawalRequest::forSeller($this->sellerId()),
        ]);
    }

    public function create(): void
    {
        $this->seller('withdrawals/create', [
            'title'         => 'درخواست برداشت',
            'seller_active' => 'wallet',
            'balance'       => (int) ($this->seller['balance'] ?? 0),
        ]);
    }

    public function store(): void
    {
        $this->requirePost();

        $balance = (int) ($this->seller['balance'] ?? 0);
        $amount  = (int) digits_only((string) post('amount', ''));

        // مقصد پرداخت باید در نمایه ثبت شده باشد (شماره کارت یا شبا)
        $card    = (string) ($this->seller['card_number'] ?? '');
        $iban    = (string) ($this->seller['iban'] ?? '');
        $account = (string) ($this->seller['bank_account'] ?? '');
        if ($card === '' && $iban === '') {
            flash('error', 'ابتدا شماره کارت یا شبا را در نمایهٔ فروشنده ثبت کنید.');
            redirect('/seller/profile');
        }

        if ($amount <= 0) {
            flash('error', 'مبلغ برداشت باید بزرگ‌تر از صفر باشد.');
            redirect('/seller/withdrawals/create');
        }
        if ($amount > $balance) {
            flash('error', 'مبلغ برداشت از بالانس کیف‌پول بیشتر است.');
            redirect('/seller/withdrawals/create');
        }

        // ثبت درخواست + کسر رزرو از بالانس، هر دو در یک تراکنش
        Database::beginTransaction();
        try {
            $wid = WithdrawalRequest::create([
                'seller_id'      => $this->sellerId(),
                'amount'         => $amount,
                'card_number'    => $card !== '' ? $card : null,
                'iban'           => $iban !== '' ? $iban : null,
                'account_number' => $account !== '' ? $account : null,
            ]);
            WalletService::debit($this->sellerId(), $amount, 'withdrawal_debit', 'withdrawal', $wid,
                'رزرو برداشت درخواست #' . $wid);
            Database::commit();
        } catch (\RuntimeException $e) {
            Database::rollBack();
            flash('error', $e->getMessage());   // «بالانس کیف‌پول کافی نیست»
            redirect('/seller/withdrawals/create');
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[WITHDRAW] store failed: ' . $e->getMessage());
            flash('error', 'خطا در ثبت درخواست برداشت.');
            redirect('/seller/withdrawals/create');
        }

        flash('seller_ok', 'درخواست برداشت ثبت شد و در انتظار پرداخت توسط ادمین است.');
        redirect('/seller/withdrawals');
    }
}
