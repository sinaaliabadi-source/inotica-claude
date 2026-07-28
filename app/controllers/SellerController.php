<?php
/**
 * SellerController — پروفایل فروشنده و صفحهٔ «فروشنده شو».
 */
final class SellerController extends Controller
{
    public function profile(array $params): void
    {
        $slug   = (string) ($params['slug'] ?? '');
        $seller = Seller::findActiveBySlug($slug);
        if (!$seller) {
            abort(404);
        }

        $sid = (int) $seller['id'];
        $this->view('seller/profile', [
            'title'      => e($seller['display_name']) . ' — اینوتیکا',
            'nav_active' => '',
            'seller'     => $seller,
            'products'   => Product::forSeller($sid),
            'reviews'    => Seller::approvedReviews($sid),
            'badges'     => $this->jsonList($seller['badges'] ?? null),
            'prodCount'  => Seller::productCount($sid),
        ]);
    }

    public function become(): void
    {
        $this->view('seller/become', [
            'title'         => 'فروشنده شو — اینوتیکا',
            'nav_active'    => 'become-seller',
            'categoryNames' => array_column(Category::allSorted(), 'title'),
        ]);
    }

    private function jsonList($val): array
    {
        if (is_array($val)) return $val;
        if (is_string($val) && $val !== '') {
            $d = json_decode($val, true);
            return is_array($d) ? $d : [];
        }
        return [];
    }
}
