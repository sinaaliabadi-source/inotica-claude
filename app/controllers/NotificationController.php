<?php
/**
 * NotificationController — صفحهٔ اعلان‌ها و علامت‌گذاری خوانده‌شده.
 */
final class NotificationController extends CommunityBaseController
{
    public function index(): void
    {
        $this->requireLogin();
        $uid = (int) Auth::id();

        $items = Notification::listFor($uid);
        // پس از نمایش، همه را خوانده‌شده علامت بزن
        Notification::markAllRead($uid);

        $this->view('notifications/index', [
            'title'      => 'اعلان‌ها — اینوتیکا',
            'nav_active' => 'community',
            'items'      => $items,
        ]);
    }

    public function readAll(): void
    {
        $this->requirePost();
        $this->requireLogin();
        Notification::markAllRead((int) Auth::id());
        redirect('/notifications');
    }
}
