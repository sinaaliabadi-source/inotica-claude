<?php
/**
 * HomeController — صفحهٔ اصلی کامل با داده واقعی.
 * محتوای ثابت برند (مانیفست، پایپ‌لاین، قصه‌های تبدیل) در ویو است.
 */
final class HomeController extends Controller
{
    public function index(): void
    {
        $this->view('home/index', [
            'title'      => 'اینوتیکا — بازار سیستم‌های آمادهٔ کسب‌وکار',
            'nav_active' => 'home',
            'categories' => Category::allSorted(),
            'featured'   => Product::featured(6),
            'bizOptions' => ['فروشگاه', 'شرکت خدماتی', 'تولیدی', 'کلینیک یا مطب', 'سایر'],
        ]);
    }
}
