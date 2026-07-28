<?php
/**
 * DownloadController — دانلود امن فایل محصول با توکن.
 * چک: توکن معتبر، سفارش پرداخت‌شده، وضعیت کلید، انقضا، سقف دفعات.
 * فایل از storage (خارج از webroot) با readfile ارسال می‌شود.
 */
final class DownloadController extends Controller
{
    public function file(array $params): void
    {
        $token = (string) ($params['token'] ?? '');
        if ($token === '') {
            abort(404);
        }

        $lk = LicenseKey::findByToken($token);
        if (!$lk) {
            abort(404);
        }

        // فقط سفارش پرداخت‌شده
        if ($lk['order_status'] !== 'paid' || $lk['status'] !== 'active') {
            abort(403, 'این لینک دانلود فعال نیست.');
        }
        // انقضا
        if (!empty($lk['expires_at']) && strtotime((string) $lk['expires_at']) < time()) {
            abort(403, 'مهلت دانلود این لینک به پایان رسیده است.');
        }
        // سقف دفعات
        if ((int) $lk['download_count'] >= (int) $lk['max_downloads']) {
            abort(403, 'تعداد مجاز دانلود این فایل به پایان رسیده است.');
        }

        $productId = (int) $lk['product_id'];
        $file = $productId ? ProductFile::activeForProduct($productId) : null;
        if (!$file) {
            abort(404, 'فایل این محصول در دسترس نیست.');
        }

        $storageRoot = rtrim((string) config('storage_path', dirname(__DIR__, 2) . '/storage'), '/\\');
        $abs = $storageRoot . '/' . ltrim((string) $file['storage_path'], '/\\');

        // جلوگیری از path traversal: مسیر واقعی باید داخل storage/products بماند
        $real = realpath($abs);
        $baseReal = realpath($storageRoot . '/products');
        if ($real === false || $baseReal === false || !str_starts_with($real, $baseReal)) {
            abort(404, 'فایل یافت نشد.');
        }

        LicenseKey::registerDownload((int) $lk['id']);

        // ارسال فایل
        $downloadName = $file['original_name'] ?: ('inotica-' . $productId . '.' . $file['ext']);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . self::asciiName($downloadName) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . (string) filesize($real));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($real);
        exit;
    }

    private static function asciiName(string $name): string
    {
        // نسخهٔ امن ASCII برای هدر filename (فارسی در filename* می‌آید)
        $ascii = preg_replace('/[^\x20-\x7E]/', '_', $name) ?? 'download';
        return str_replace(['"', '\\'], '_', $ascii);
    }
}
