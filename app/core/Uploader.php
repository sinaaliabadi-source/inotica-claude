<?php
/**
 * Uploader — آپلود امن فایل محصول به storage (خارج از webroot).
 * whitelist پسوند، محدودیت حجم، تغییر نام تصادفی، shard پوشه.
 */
final class Uploader
{
    /**
     * @return array{original_name:string,stored_name:string,storage_path:string,ext:string,mime:string,size_bytes:int,checksum:string,abs_path:string}
     * @throws RuntimeException در صورت خطای اعتبارسنجی
     */
    public static function saveProductFile(string $field): array
    {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
            throw new RuntimeException('فایلی انتخاب نشده است.');
        }
        $f = $_FILES[$field];

        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('خطا در آپلود فایل (کد ' . (int) ($f['error'] ?? -1) . ').');
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            throw new RuntimeException('فایل نامعتبر است.');
        }

        $maxBytes = (int) config('upload.max_bytes', 200 * 1024 * 1024);
        if ((int) $f['size'] > $maxBytes) {
            throw new RuntimeException('حجم فایل بیش از حد مجاز است.');
        }

        $allowed = array_map('strtolower', (array) config('upload.allowed_ext', ['zip']));
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowed, true)) {
            throw new RuntimeException('پسوند فایل مجاز نیست. مجاز: ' . implode(', ', $allowed));
        }

        $storageRoot = rtrim((string) config('storage_path', dirname(__DIR__, 2) . '/storage'), '/\\');
        $shard = substr(bin2hex(random_bytes(1)), 0, 2);
        $dir   = $storageRoot . '/products/' . $shard;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('عدم دسترسی به مسیر ذخیره‌سازی.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $abs        = $dir . '/' . $storedName;
        if (!move_uploaded_file($f['tmp_name'], $abs)) {
            throw new RuntimeException('انتقال فایل ناموفق بود.');
        }
        @chmod($abs, 0644);

        return [
            'original_name' => self::sanitizeName((string) $f['name']),
            'stored_name'   => $storedName,
            'storage_path'  => 'products/' . $shard . '/' . $storedName,
            'ext'           => $ext,
            'mime'          => self::detectMime($abs),
            'size_bytes'    => (int) filesize($abs),
            'checksum'      => hash_file('sha256', $abs),
            'abs_path'      => $abs,
        ];
    }

    /**
     * آپلود آواتار فروشنده به داخل webroot (public/assets/img/avatars) تا با CSP (img-src 'self') نمایش داده شود.
     * فقط تصویر واقعی (getimagesize) با پسوند jpg/jpeg/png/webp؛ نام تصادفی؛ بدون امکان اجرا.
     * @return string مسیر نسبی برای asset()، مثل img/avatars/ab/xyz.png
     * @throws RuntimeException در صورت خطای اعتبارسنجی
     */
    public static function saveAvatar(string $field): string
    {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('تصویری انتخاب نشده است.');
        }
        $f = $_FILES[$field];
        if (!is_uploaded_file($f['tmp_name'])) {
            throw new RuntimeException('فایل نامعتبر است.');
        }
        if ((int) $f['size'] > 3 * 1024 * 1024) {   // سقف ۳ مگابایت برای آواتار
            throw new RuntimeException('حجم تصویر نباید بیش از ۳ مگابایت باشد.');
        }

        // تأیید اینکه واقعاً تصویر است و تعیین پسوند از نوع واقعی (نه از نام فایل)
        $info = @getimagesize($f['tmp_name']);
        $map  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if ($info === false || !isset($map[$info[2]])) {
            throw new RuntimeException('فقط تصویر JPG، PNG یا WebP مجاز است.');
        }
        $ext = $map[$info[2]];

        $webRoot = dirname(__DIR__, 2) . '/public';
        $shard   = substr(bin2hex(random_bytes(1)), 0, 2);
        $dir     = $webRoot . '/assets/img/avatars/' . $shard;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('عدم دسترسی به مسیر ذخیرهٔ تصویر.');
        }

        $stored = bin2hex(random_bytes(12)) . '.' . $ext;
        $abs    = $dir . '/' . $stored;
        if (!move_uploaded_file($f['tmp_name'], $abs)) {
            throw new RuntimeException('انتقال تصویر ناموفق بود.');
        }
        @chmod($abs, 0644);

        return 'img/avatars/' . $shard . '/' . $stored;   // نسبی به assets/ برای asset()
    }

    /**
     * آپلود اسکرین‌شات شوکیس به داخل webroot (public_html/assets/img/showcases) تا با CSP نمایش داده شود.
     * فقط تصویر واقعی (getimagesize) با پسوند jpg/jpeg/png/webp؛ نام تصادفی.
     * @return string مسیر نسبی برای asset()، مثل img/showcases/ab/xyz.png
     * @throws RuntimeException در صورت خطای اعتبارسنجی
     */
    public static function saveShowcaseScreenshot(string $field): string
    {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('تصویری انتخاب نشده است.');
        }
        $f = $_FILES[$field];
        if (!is_uploaded_file($f['tmp_name'])) {
            throw new RuntimeException('فایل نامعتبر است.');
        }
        if ((int) $f['size'] > 5 * 1024 * 1024) {   // سقف ۵ مگابایت برای اسکرین‌شات
            throw new RuntimeException('حجم تصویر نباید بیش از ۵ مگابایت باشد.');
        }

        $info = @getimagesize($f['tmp_name']);
        $map  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if ($info === false || !isset($map[$info[2]])) {
            throw new RuntimeException('فقط تصویر JPG، PNG یا WebP مجاز است.');
        }
        $ext = $map[$info[2]];

        $webRoot = dirname(__DIR__, 2) . '/public_html';
        $shard   = substr(bin2hex(random_bytes(1)), 0, 2);
        $dir     = $webRoot . '/assets/img/showcases/' . $shard;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('عدم دسترسی به مسیر ذخیرهٔ تصویر.');
        }

        $stored = bin2hex(random_bytes(12)) . '.' . $ext;
        $abs    = $dir . '/' . $stored;
        if (!move_uploaded_file($f['tmp_name'], $abs)) {
            throw new RuntimeException('انتقال تصویر ناموفق بود.');
        }
        @chmod($abs, 0644);

        return 'img/showcases/' . $shard . '/' . $stored;   // نسبی به assets/ برای asset()
    }

    private static function sanitizeName(string $name): string
    {
        $name = basename($name);
        $name = preg_replace('/[^\p{L}\p{N}\.\-_ ]+/u', '', $name) ?? 'file';
        return mb_substr($name, 0, 200);
    }

    private static function detectMime(string $path): string
    {
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            $m  = finfo_file($fi, $path);
            finfo_close($fi);
            if ($m) {
                return $m;
            }
        }
        return 'application/octet-stream';
    }
}
