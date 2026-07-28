<?php
/**
 * Controller — کلاس پایهٔ کنترلرها
 * render(view, data)  با هدر/فوتر مشترک، و ابزارهای پاسخ.
 */
abstract class Controller
{
    protected string $layout = 'public';   // public | admin | seller | buyer | none

    /** رندر یک ویو با دادهٔ escapeنشده (ویو خودش با e() چاپ می‌کند) */
    protected function view(string $template, array $data = [], ?string $layout = null): void
    {
        $layout = $layout ?? $this->layout;
        $viewFile = dirname(__DIR__) . '/views/' . $template . '.php';
        if (!is_file($viewFile)) {
            abort(500, 'View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        // نگاشت نام layout به فایل هدر/فوتر: public → header/footer، بقیه → {layout}_header/_footer
        $headerName = ($layout === 'public') ? 'header' : $layout . '_header';
        $footerName = ($layout === 'public') ? 'footer' : $layout . '_footer';
        $header = dirname(__DIR__) . '/views/layouts/' . $headerName . '.php';
        $footer = dirname(__DIR__) . '/views/layouts/' . $footerName . '.php';

        require $header;
        echo $content;
        require $footer;
    }

    protected function json($data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** فقط POST مجاز + بررسی CSRF */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            abort(405);
        }
        Csrf::verify();
    }
}
