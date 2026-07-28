<?php
/**
 * SellerStoreController — فروشگاه اکانت هوش مصنوعی برای فروشنده‌ها (پرامپت #۷).
 * خرید با بالانس کیف‌پول؛ کسر بالانس فقط از WalletService و داخل تراکنش.
 * ضد فروش همزمان بیش از موجودی: کد تحویل با UPDATE شرطی (status='available') ادعا می‌شود.
 */
final class SellerStoreController extends SellerBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureActive();
    }

    public function index(): void
    {
        $this->seller('store/index', [
            'title'         => 'فروشگاه اکانت',
            'seller_active' => 'store',
            'items'         => StoreItem::catalog(),
            'balance'       => (int) ($this->seller['balance'] ?? 0),
        ]);
    }

    public function show(array $params): void
    {
        $item = StoreItem::findActiveBySlug((string) ($params['slug'] ?? ''));
        if (!$item) {
            abort(404);
        }
        $this->seller('store/show', [
            'title'         => $item['title'],
            'seller_active' => 'store',
            'item'          => $item,
            'balance'       => (int) ($this->seller['balance'] ?? 0),
        ]);
    }

    public function buy(array $params): void
    {
        $this->requirePost();

        $item = StoreItem::findById((int) ($params['id'] ?? 0));
        if (!$item || $item['status'] !== 'active') {
            abort(404);
        }
        $price   = (int) $item['seller_price'];
        $balance = (int) ($this->seller['balance'] ?? 0);

        if ($price > 0 && $balance < $price) {
            flash('error', 'بالانس کیف‌پول برای این خرید کافی نیست. می‌توانید کیف‌پول را شارژ کنید یا مبلغ کمتری برداشت کنید.');
            redirect('/seller/store');
        }

        Database::beginTransaction();
        try {
            $code = StoreItem::firstAvailableCode((int) $item['id']);
            if (!$code) {
                Database::rollBack();
                flash('error', 'موجودی این آیتم تمام شده است.');
                redirect('/seller/store/' . $item['slug']);
            }

            // ثبت سفارش با اسنپ‌شات اطلاعات تحویل
            $orderId = StoreOrder::create([
                'seller_id'          => $this->sellerId(),
                'store_item_id'      => (int) $item['id'],
                'store_item_code_id' => (int) $code['id'],
                'price_paid'         => $price,
                'delivered_payload'  => $code['payload'],
            ]);

            // ادعای اتمیک کد؛ اگر همزمان فروخته شده باشد، برگرد
            if (!StoreItem::claimCode((int) $code['id'], $orderId)) {
                Database::rollBack();
                flash('error', 'این آیتم لحظه‌ای پیش فروخته شد؛ دوباره تلاش کنید.');
                redirect('/seller/store/' . $item['slug']);
            }

            // کسر بالانس (فقط اگر قیمت > 0)
            if ($price > 0) {
                WalletService::debit($this->sellerId(), $price, 'purchase_debit', 'store_order', $orderId,
                    'خرید «' . $item['title'] . '» از فروشگاه');
            }

            Database::commit();
        } catch (\RuntimeException $e) {
            Database::rollBack();
            flash('error', $e->getMessage());   // «بالانس کیف‌پول کافی نیست»
            redirect('/seller/store');
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[STORE] buy failed: ' . $e->getMessage());
            flash('error', 'خطا در انجام خرید.');
            redirect('/seller/store/' . $item['slug']);
        }

        flash('seller_ok', 'خرید انجام شد. اطلاعات تحویل در «خریدهای من» در دسترس است.');
        redirect('/seller/store/orders');
    }

    public function orders(): void
    {
        $this->seller('store/orders', [
            'title'         => 'خریدهای من از فروشگاه',
            'seller_active' => 'store',
            'orders'        => StoreOrder::forSeller($this->sellerId()),
        ]);
    }
}
