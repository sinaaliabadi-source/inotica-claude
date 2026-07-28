<?php
/**
 * MediaUploader — آپلود امن مدیای شوکیس در storage/showcases/ (خارج از webroot).
 * بررسی MIME واقعی (getimagesize)، محدودیت حجم، تغییر نام با hash، shard پوشه،
 * و تولید thumbnail خودکار با GD. سرو تصویر از طریق MediaController انجام می‌شود
 * (چون فایل‌ها خارج از webroot هستند) تا CSP img-src 'self' رعایت شود.
 */
final class MediaUploader
{
    public const COVER_MAX_BYTES  = 2 * 1024 * 1024;   // ۲ مگابایت
    public const SCREEN_MAX_BYTES = 5 * 1024 * 1024;   // ۵ مگابایت
    private const THUMB_WIDTH      = 480;

    /** map از IMAGETYPE به پسوند مجاز */
    private const EXT_MAP = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /**
     * ذخیرهٔ یک تصویر از یک ورودی $_FILES نرمال‌شده.
     * @param array $f یک ورودی فایل: ['name','type','tmp_name','error','size']
     * @return array{path:string,thumb_path:?string}  مسیرهای نسبی (زیر storage/)
     * @throws RuntimeException
     */
    public static function saveImage(array $f, int $maxBytes, bool $withThumb = false): array
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('خطا در آپلود تصویر (کد ' . (int) ($f['error'] ?? -1) . ').');
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            throw new RuntimeException('فایل نامعتبر است.');
        }
        if ((int) $f['size'] > $maxBytes) {
            throw new RuntimeException('حجم تصویر بیش از حد مجاز است (سقف ' . self::mb($maxBytes) . ' مگابایت).');
        }

        // نوع واقعی تصویر — نه از نام فایل
        $info = @getimagesize($f['tmp_name']);
        if ($info === false || !isset(self::EXT_MAP[$info[2]])) {
            throw new RuntimeException('فقط تصویر JPG، PNG یا WebP مجاز است.');
        }
        $ext  = self::EXT_MAP[$info[2]];
        $type = $info[2];

        $shard = substr(bin2hex(random_bytes(1)), 0, 2);
        $dir   = self::root() . '/' . $shard;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('عدم دسترسی به مسیر ذخیرهٔ تصویر.');
        }

        $hash   = bin2hex(random_bytes(16));
        $stored = $hash . '.' . $ext;
        $abs    = $dir . '/' . $stored;
        if (!move_uploaded_file($f['tmp_name'], $abs)) {
            throw new RuntimeException('انتقال تصویر ناموفق بود.');
        }
        @chmod($abs, 0644);

        $relPath   = 'showcases/' . $shard . '/' . $stored;
        $thumbPath = null;
        if ($withThumb) {
            $thumbPath = self::makeThumb($abs, $dir, $hash, $ext, $type);
        }

        return ['path' => $relPath, 'thumb_path' => $thumbPath];
    }

    /**
     * پردازش گالری اسکرین‌شات‌ها از یک فیلد آرایه‌ای مثل screenshots[].
     * @return array<int,array{path:string,thumb_path:?string}>
     */
    public static function saveGallery(string $field, int $limit = 5): array
    {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
            return [];
        }
        $names = $_FILES[$field]['name'];
        $out   = [];
        $count = min(count($names), $limit);
        for ($i = 0; $i < $count; $i++) {
            if (($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $entry = [
                'name'     => $_FILES[$field]['name'][$i],
                'type'     => $_FILES[$field]['type'][$i],
                'tmp_name' => $_FILES[$field]['tmp_name'][$i],
                'error'    => $_FILES[$field]['error'][$i],
                'size'     => $_FILES[$field]['size'][$i],
            ];
            $out[] = self::saveImage($entry, self::SCREEN_MAX_BYTES, false);
        }
        return $out;
    }

    /** حذف امن یک فایل ذخیره‌شده با مسیر نسبی (زیر storage/) */
    public static function delete(?string $relPath): void
    {
        if (!$relPath) {
            return;
        }
        // فقط داخل storage/showcases/ مجاز است
        if (str_contains($relPath, '..') || !str_starts_with($relPath, 'showcases/')) {
            return;
        }
        $abs = rtrim((string) config('storage_path', dirname(__DIR__, 2) . '/storage'), '/\\') . '/' . $relPath;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }

    /** تولید thumbnail با GD؛ در صورت نبود GD، بی‌صدا null برمی‌گرداند */
    private static function makeThumb(string $srcAbs, string $dir, string $hash, string $ext, int $type): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }
        $src = self::load($srcAbs, $type);
        if ($src === null) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return null;
        }
        $tw = min(self::THUMB_WIDTH, $w);
        $th = (int) round($h * ($tw / $w));

        $dst = imagecreatetruecolor($tw, $th);
        // حفظ شفافیت برای PNG/WebP
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);

        $thumbName = $hash . '_thumb.' . $ext;
        $thumbAbs  = $dir . '/' . $thumbName;
        $ok = self::save($dst, $thumbAbs, $type);
        imagedestroy($src);
        imagedestroy($dst);

        if (!$ok) {
            return null;
        }
        @chmod($thumbAbs, 0644);
        return 'showcases/' . basename($dir) . '/' . $thumbName;
    }

    private static function load(string $abs, int $type)
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($abs) ?: null,
            IMAGETYPE_PNG  => @imagecreatefrompng($abs) ?: null,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? (@imagecreatefromwebp($abs) ?: null) : null,
            default        => null,
        };
    }

    private static function save($img, string $abs, int $type): bool
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagejpeg($img, $abs, 82),
            IMAGETYPE_PNG  => @imagepng($img, $abs, 6),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? @imagewebp($img, $abs, 82) : false,
            default        => false,
        };
    }

    private static function root(): string
    {
        return rtrim((string) config('storage_path', dirname(__DIR__, 2) . '/storage'), '/\\') . '/showcases';
    }

    private static function mb(int $bytes): string
    {
        return fa_digits((string) (int) round($bytes / (1024 * 1024)));
    }
}
