<?php
/**
 * WithdrawalController (admin) — مدیریت درخواست‌های برداشت (پرامپت #۶).
 * پرداخت به‌صورت دستی (کارت‌به‌کارت/حواله) انجام می‌شود و ادمین آن را «پرداخت‌شده» می‌کند.
 * رد درخواست، مبلغ رزروشده را از طریق WalletService به بالانس فروشنده برمی‌گرداند.
 */
final class AdminWithdrawalController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', '')];
        $this->admin('withdrawals/index', [
            'title'        => 'درخواست‌های برداشت',
            'admin_active' => 'withdrawals',
            'requests'     => WithdrawalRequest::listing($f['status']),
            'filters'      => $f,
        ]);
    }

    /** تأیید: requested → approved (آماده پرداخت) */
    public function approve(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        $w  = WithdrawalRequest::findById($id);
        WithdrawalRequest::approve($id);
        $this->notifySeller($w, 'درخواست برداشت شما تأیید شد و آمادهٔ پرداخت است.');
        flash('admin_ok', 'درخواست تأیید شد و آمادهٔ پرداخت است.');
        redirect('/admin/withdrawals');
    }

    /** علامت‌گذاری پرداخت‌شده: approved → paid */
    public function paid(array $params): void
    {
        $this->requirePost();
        $id   = (int) ($params['id'] ?? 0);
        $note = trim((string) post('admin_note', ''));
        $w    = WithdrawalRequest::findById($id);
        if (WithdrawalRequest::markPaid($id, $note)) {
            $this->notifySeller($w, 'درخواست برداشت شما پرداخت شد.');
            flash('admin_ok', 'درخواست «پرداخت‌شده» ثبت شد.');
        } else {
            flash('admin_err', 'فقط درخواست‌های تأییدشده را می‌توان پرداخت‌شده کرد.');
        }
        redirect('/admin/withdrawals');
    }

    /** رد: مبلغ رزروشده به بالانس فروشنده برمی‌گردد (تراکنش adjustment) */
    public function reject(array $params): void
    {
        $this->requirePost();
        $id   = (int) ($params['id'] ?? 0);
        $note = trim((string) post('admin_note', ''));

        $w = WithdrawalRequest::findById($id);
        if (!$w) {
            abort(404);
        }

        Database::beginTransaction();
        try {
            // فقط اگر واقعاً از requested/approved به rejected رفت، مبلغ را برگردان (idempotent)
            if (WithdrawalRequest::reject($id, $note)) {
                WalletService::credit((int) $w['seller_id'], (int) $w['amount'], 'adjustment', 'withdrawal', $id,
                    'بازگشت مبلغ برداشت ردشده #' . $id);
                $this->notifySeller($w, 'درخواست برداشت شما رد شد و مبلغ به بالانس شما بازگشت.');
            }
            Database::commit();
            flash('admin_ok', 'درخواست رد و مبلغ به بالانس فروشنده بازگردانده شد.');
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[WITHDRAW] reject failed for ' . $id . ': ' . $e->getMessage());
            flash('admin_err', 'خطا در رد درخواست.');
        }
        redirect('/admin/withdrawals');
    }

    /** اعلان به کاربر صاحب این درخواست برداشت، اگر یافت شد */
    private function notifySeller(?array $withdrawal, string $message): void
    {
        if (!$withdrawal) {
            return;
        }
        $userId = Seller::userIdFor((int) $withdrawal['seller_id']);
        if ($userId) {
            Notification::create($userId, $message, '/seller/withdrawals');
        }
    }
}
