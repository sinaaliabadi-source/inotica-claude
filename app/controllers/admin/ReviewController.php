<?php
/**
 * ReviewController (admin) — تأیید/رد نظرات؛ پس از تغییر، امتیاز محصول بازمحاسبه می‌شود.
 */
final class AdminReviewController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', '')];
        $this->admin('reviews/index', [
            'title'        => 'مدیریت نظرات',
            'admin_active' => 'reviews',
            'reviews'      => Review::listing($f),
            'filters'      => $f,
        ]);
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        $review = Review::findById($id);
        if (!$review) {
            abort(404);
        }
        $status = (string) post('status', '');
        Review::setStatus($id, $status);
        Product::recomputeRating((int) $review['product_id']);
        flash('admin_ok', 'نظر ' . Review::statusLabel($status) . '.');
        redirect('/admin/reviews');
    }
}
