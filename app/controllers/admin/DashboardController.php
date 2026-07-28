<?php
/**
 * DashboardController (admin) — شمارنده‌های اصلی.
 */
final class AdminDashboardController extends AdminBaseController
{
    public function index(): void
    {
        $stats = [
            'orders_paid'     => Order::countByStatus('paid') + Order::countByStatus('delivered'),
            'orders_pending'  => Order::countByStatus('pending'),
            'leads_new'       => Lead::countNew(),
            'needs_open'      => Need::count("status = 'open'"),
            'products_pending'=> Product::count("status IN ('pending','draft')"),
            'reviews_pending' => Review::countPending(),
        ];
        $this->admin('dashboard', [
            'title'        => 'داشبورد مدیریت',
            'admin_active' => '',
            'stats'        => $stats,
            'latestLeads'  => array_slice(Lead::listing(), 0, 6),
            'latestNeeds'  => array_slice(Need::adminListing(), 0, 6),
        ]);
    }
}
