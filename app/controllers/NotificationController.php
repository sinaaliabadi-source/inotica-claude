<?php
/**
 * NotificationController — اعلان رویدادهای خود کاربر (هر نقشی).
 */
final class NotificationController extends Controller
{
    protected string $layout = 'public';

    public function __construct()
    {
        Auth::requireLogin();
    }

    public function index(): void
    {
        $items = Notification::forUser((int) Auth::id());
        Notification::markAllRead((int) Auth::id());

        $this->view('notification/index', [
            'title'         => 'اعلان‌ها',
            'nav_active'    => '',
            'notifications' => $items,
        ]);
    }
}
