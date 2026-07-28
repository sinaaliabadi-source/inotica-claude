<?php
/**
 * SellerProfileController — ویرایش نمایهٔ فروشنده (پرامپت #۲): نام نمایشی، معرفی، آواتار.
 * ویرایش نمایه حتی برای حساب در انتظار تأیید مجاز است تا فروشنده بتواند نمایه‌اش را کامل کند.
 */
final class SellerProfileController extends SellerBaseController
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->seller) {
            flash('error', 'برای شما رکورد فروشنده‌ای ثبت نشده است.');
            redirect('/seller/dashboard');
        }
    }

    public function edit(): void
    {
        $this->seller('profile_edit', [
            'title'         => 'نمایهٔ فروشنده',
            'seller_active' => 'profile',
        ]);
    }

    public function update(): void
    {
        $this->requirePost();

        $displayName = trim((string) post('display_name', ''));
        $bio         = trim((string) post('bio', ''));

        if (!valid_name($displayName)) {
            flash('error', 'نام نمایشی معتبر وارد کنید (حداقل ۲ نویسه).');
            redirect('/seller/profile');
        }

        // اطلاعات بانکی (اختیاری؛ اگر پر شد باید معتبر باشد) — پرامپت #۶
        $cardRaw    = (string) post('card_number', '');
        $ibanRaw    = (string) post('iban', '');
        $accountRaw = (string) post('bank_account', '');

        $card = $cardRaw !== '' ? digits_only($cardRaw) : null;
        if ($card !== null && !valid_card_number($cardRaw)) {
            flash('error', 'شماره کارت باید ۱۶ رقم باشد.');
            redirect('/seller/profile');
        }
        $iban = $ibanRaw !== '' ? normalize_iban($ibanRaw) : null;
        if ($iban !== null && !valid_iban_ir($ibanRaw)) {
            flash('error', 'شمارهٔ شبا باید به شکل IR و ۲۴ رقم باشد.');
            redirect('/seller/profile');
        }
        $account = $accountRaw !== '' ? digits_only($accountRaw) : null;

        // آواتار فعلی را نگه دار مگر تصویر جدیدی آپلود شده باشد
        $avatar = $this->seller['avatar'] ?? null;
        if (!empty($_FILES['avatar']['name'])) {
            try {
                $avatar = Uploader::saveAvatar('avatar');
            } catch (\RuntimeException $e) {
                flash('error', $e->getMessage());
                redirect('/seller/profile');
            }
        }

        Seller::updateProfileFields((int) $this->seller['id'], [
            'display_name' => $displayName,
            'bio'          => $bio !== '' ? $bio : null,
            'avatar'       => $avatar,
            'bank_account' => $account,
            'iban'         => $iban,
            'card_number'  => $card,
        ]);

        flash('seller_ok', 'نمایه به‌روزرسانی شد.');
        redirect('/seller/profile');
    }
}
