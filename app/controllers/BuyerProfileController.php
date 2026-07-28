<?php
/**
 * BuyerProfileController — ویرایش نمایه و تغییر رمز خریدار.
 */
final class BuyerProfileController extends BuyerBaseController
{
    public function edit(): void
    {
        $this->buyer('profile', [
            'title'        => 'حساب کاربری',
            'buyer_active' => 'profile',
            'me'           => User::find((int) Auth::id()),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        $uid = (int) Auth::id();

        $name   = trim((string) post('name', ''));
        $mobile = trim((string) post('mobile', ''));

        if (!valid_name($name)) {
            flash('error', 'نام معتبر وارد کنید.');
            redirect('/buyer/profile');
        }
        if ($mobile !== '' && !valid_mobile($mobile)) {
            flash('error', 'شمارهٔ موبایل باید مثل 09xxxxxxxxx باشد.');
            redirect('/buyer/profile');
        }

        Database::run(
            'UPDATE users SET name = ?, mobile = ? WHERE id = ?',
            [$name, $mobile !== '' ? $mobile : null, $uid]
        );
        // به‌روزرسانی نام در سشن
        $_SESSION['auth']['name'] = $name;

        // تغییر رمز (اختیاری) — فقط اگر فیلد رمز جدید پر شده باشد
        $newPass = (string) post('new_password', '');
        if ($newPass !== '') {
            $current = (string) post('current_password', '');
            $me = User::find($uid);
            if (!$me || empty($me['password_hash']) || !password_verify($current, $me['password_hash'])) {
                flash('error', 'رمز فعلی نادرست است؛ نمایه ذخیره شد ولی رمز تغییر نکرد.');
                redirect('/buyer/profile');
            }
            if (mb_strlen($newPass) < 8) {
                flash('error', 'رمز جدید باید حداقل ۸ نویسه باشد.');
                redirect('/buyer/profile');
            }
            if ($newPass !== (string) post('new_password_confirm', '')) {
                flash('error', 'رمز جدید و تکرار آن یکسان نیستند.');
                redirect('/buyer/profile');
            }
            Database::run(
                'UPDATE users SET password_hash = ? WHERE id = ?',
                [password_hash($newPass, PASSWORD_DEFAULT), $uid]
            );
            flash('buyer_ok', 'نمایه و رمز عبور به‌روزرسانی شد.');
            redirect('/buyer/profile');
        }

        flash('buyer_ok', 'نمایه به‌روزرسانی شد.');
        redirect('/buyer/profile');
    }
}
