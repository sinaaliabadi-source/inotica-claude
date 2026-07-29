<?php
/**
 * CommunityController — فهرست عمومی شوکیس‌های ثبت‌شده توسط کاربران.
 */
final class CommunityController extends Controller
{
    protected string $layout = 'public';

    public function index(): void
    {
        $this->view('community/index', [
            'title'      => 'کامیونیتی — اینوتیکا',
            'nav_active' => 'community',
            'showcases'  => Showcase::communityListing(),
        ]);
    }
}
