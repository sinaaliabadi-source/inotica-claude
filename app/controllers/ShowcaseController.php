<?php
/**
 * ShowcaseController — ثبت «شوکیس» توسط کاربران لاگین‌شده.
 * شوکیس بلافاصله پس از ثبت منتشر می‌شود؛ نیازی به تأیید ادمین نیست.
 */
final class ShowcaseController extends Controller
{
    protected string $layout = 'public';

    public function __construct()
    {
        Auth::requireLogin();
    }

    /** فهرست شوکیس‌های خود کاربر */
    public function index(): void
    {
        $this->view('showcase/index', [
            'title'      => 'شوکیس‌های من',
            'nav_active' => '',
            'showcases'  => Showcase::forUser((int) Auth::id()),
        ]);
    }

    public function create(): void
    {
        $this->view('showcase/form', [
            'title'      => 'ثبت شوکیس جدید',
            'nav_active' => '',
            'showcase'   => null,
        ]);
    }

    public function edit(array $params): void
    {
        $showcase = $this->ownedOr404((int) ($params['id'] ?? 0));
        $this->view('showcase/form', [
            'title'      => 'ویرایش شوکیس',
            'nav_active' => '',
            'showcase'   => $showcase,
        ]);
    }

    public function store(): void
    {
        $this->requirePost();

        if (!RateLimiter::attempt('showcase_submit')) {
            flash('error', 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
            redirect('/s/create');
        }

        $data = $this->collect('/s/create');
        $data['screenshot'] = $this->uploadScreenshot('/s/create');

        Showcase::createForUser(array_merge($data, ['user_id' => (int) Auth::id()]));

        clear_old();
        flash('showcase_ok', 'شوکیس شما ثبت و منتشر شد.');
        redirect('/s');
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $showcase = $this->ownedOr404((int) ($params['id'] ?? 0));

        $data = $this->collect('/s/' . $showcase['id'] . '/edit');
        // اسکرین‌شات فعلی را نگه دار مگر تصویر جدیدی آپلود شده باشد
        $data['screenshot'] = $this->uploadScreenshot('/s/' . $showcase['id'] . '/edit') ?? $showcase['screenshot'];

        Showcase::updateForUser((int) $showcase['id'], (int) Auth::id(), $data);

        clear_old();
        flash('showcase_ok', 'شوکیس به‌روزرسانی شد.');
        redirect('/s');
    }

    /** شوکیس متعلق به کاربر جاری یا 404 */
    private function ownedOr404(int $id): array
    {
        $showcase = Showcase::findByIdForUser($id, (int) Auth::id());
        if (!$showcase) {
            abort(404);
        }
        return $showcase;
    }

    private function collect(string $errorRedirect): array
    {
        $title = trim((string) post('title', ''));
        if (mb_strlen($title) < 3) {
            flash('error', 'عنوان شوکیس باید حداقل ۳ نویسه باشد.');
            set_old([
                'title'       => $title,
                'tagline'     => (string) post('tagline', ''),
                'description' => (string) post('description', ''),
                'demo_url'    => (string) post('demo_url', ''),
            ]);
            redirect($errorRedirect);
        }

        return [
            'title'       => $title,
            'tagline'     => trim((string) post('tagline', '')) ?: null,
            'description' => trim((string) post('description', '')) ?: null,
            'demo_url'    => safe_http_url((string) post('demo_url', '')),
        ];
    }

    /** آپلود اسکرین‌شات در صورت ارسال؛ اختیاری است */
    private function uploadScreenshot(string $errorRedirect): ?string
    {
        if (empty($_FILES['screenshot']['name'])) {
            return null;
        }
        try {
            return Uploader::saveShowcaseScreenshot('screenshot');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect($errorRedirect);
        }
    }
}
