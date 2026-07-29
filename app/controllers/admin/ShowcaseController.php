<?php
/**
 * ShowcaseController (admin) — فهرست شوکیس‌های ثبت‌شده توسط کاربران (فقط نمایش؛ بدون نیاز به تأیید).
 */
final class AdminShowcaseController extends AdminBaseController
{
    public function index(): void
    {
        $this->admin('showcases/index', [
            'title'        => 'شوکیس‌ها',
            'admin_active' => 'showcases',
            'showcases'    => Showcase::adminListing(),
        ]);
    }
}
