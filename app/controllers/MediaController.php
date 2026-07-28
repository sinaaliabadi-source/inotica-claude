<?php
/**
 * MediaController — سرو امن مدیای کامیونیتی از storage/showcases (خارج از webroot).
 * فقط تصاویر داخل storage/showcases مجاز است؛ جلوگیری کامل از path traversal.
 * مسیر: /media/{path}  →  path مثل showcases/ab/xxx.jpg
 */
final class MediaController extends Controller
{
    private const MIME = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    public function show(array $params): void
    {
        // مسیر از دو بخش shard و file ساخته می‌شود (روتر فقط یک segment می‌گیرد)
        $shard = (string) ($params['shard'] ?? '');
        $file  = (string) ($params['file'] ?? '');
        // فقط الگوهای مجاز: shard دو نویسهٔ hex، file نام hash با پسوند
        if (!preg_match('/^[0-9a-f]{2}$/', $shard) || !preg_match('/^[0-9A-Za-z_]+\.[a-z]{3,4}$/', $file)) {
            abort(404);
        }
        $rel = 'showcases/' . $shard . '/' . $file;

        if (str_contains($rel, '..') || str_contains($rel, "\0")) {
            abort(404);
        }

        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if (!isset(self::MIME[$ext])) {
            abort(404);
        }

        $root = rtrim((string) config('storage_path', BASE_PATH . '/storage'), '/\\');
        $abs  = $root . '/' . $rel;

        // تأیید نهایی مسیر واقعی داخل ریشهٔ مجاز
        $realBase = realpath($root . '/showcases');
        $realFile = realpath($abs);
        if ($realBase === false || $realFile === false || !str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        header('Content-Type: ' . self::MIME[$ext]);
        header('Content-Length: ' . filesize($realFile));
        header('Cache-Control: public, max-age=31536000, immutable');
        header('X-Content-Type-Options: nosniff');
        readfile($realFile);
        exit;
    }
}
