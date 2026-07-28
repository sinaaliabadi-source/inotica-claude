<?php
/**
 * Markdown — تبدیل markdownِ سبک به HTML امن (فاز ۱ کامیونیتی).
 * فقط زیرمجموعه‌ای از markdown پشتیبانی می‌شود: عنوان (##, ###)، لیست،
 * نقل‌قول، کد بلوکی/درون‌خطی، پررنگ/کج، لینک. خروجی نهایی از Html::clean
 * عبور می‌کند تا هیچ XSS ممکن نباشد.
 */
final class Markdown
{
    /** رشتهٔ markdown خام → HTML امن آمادهٔ چاپ مستقیم در ویو */
    public static function render(string $md): string
    {
        $md = str_replace(["\r\n", "\r"], "\n", $md);
        $lines = explode("\n", $md);
        $html   = '';
        $inList = false;
        $inCode = false;
        $inQuote = false;
        $para   = [];

        $flushPara = function () use (&$para, &$html) {
            if ($para !== []) {
                $html .= '<p>' . self::inline(implode(' ', $para)) . "</p>\n";
                $para = [];
            }
        };
        $closeList = function () use (&$inList, &$html) {
            if ($inList) { $html .= "</ul>\n"; $inList = false; }
        };
        $closeQuote = function () use (&$inQuote, &$html) {
            if ($inQuote) { $html .= "</blockquote>\n"; $inQuote = false; }
        };

        foreach ($lines as $line) {
            // بلوک کد ```
            if (preg_match('/^```/', $line)) {
                if ($inCode) {
                    $html .= "</code></pre>\n";
                    $inCode = false;
                } else {
                    $flushPara(); $closeList(); $closeQuote();
                    $html .= '<pre><code>';
                    $inCode = true;
                }
                continue;
            }
            if ($inCode) {
                $html .= e($line) . "\n";
                continue;
            }

            $trim = trim($line);

            if ($trim === '') {
                $flushPara(); $closeList(); $closeQuote();
                continue;
            }

            // عنوان‌ها
            if (preg_match('/^(#{2,4})\s+(.*)$/', $trim, $m)) {
                $flushPara(); $closeList(); $closeQuote();
                $level = strlen($m[1]);              // ## → h2 ... #### → h4
                $html .= "<h{$level}>" . self::inline($m[2]) . "</h{$level}>\n";
                continue;
            }

            // نقل‌قول
            if (preg_match('/^>\s?(.*)$/', $trim, $m)) {
                $flushPara(); $closeList();
                if (!$inQuote) { $html .= "<blockquote>\n"; $inQuote = true; }
                $html .= '<p>' . self::inline($m[1]) . "</p>\n";
                continue;
            }
            $closeQuote();

            // آیتم لیست (- یا * یا +)
            if (preg_match('/^[\-\*\+]\s+(.*)$/', $trim, $m)) {
                $flushPara();
                if (!$inList) { $html .= "<ul>\n"; $inList = true; }
                $html .= '<li>' . self::inline($m[1]) . "</li>\n";
                continue;
            }
            $closeList();

            // خط افقی
            if (preg_match('/^(-{3,}|\*{3,})$/', $trim)) {
                $flushPara();
                $html .= "<hr>\n";
                continue;
            }

            // پاراگراف
            $para[] = $trim;
        }

        if ($inCode) { $html .= "</code></pre>\n"; }
        $flushPara(); $closeList(); $closeQuote();

        // پاک‌سازی نهایی با allowlist موجود پروژه
        return Html::clean($html);
    }

    /** فرمت‌های درون‌خطی: کد `x`، پررنگ **x**، کج *x*، لینک [t](url) */
    private static function inline(string $text): string
    {
        // کد درون‌خطی را جدا نگه می‌داریم تا escape شود و فرمت نگیرد
        $codes = [];
        $text = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
            $key = "\x00CODE" . count($codes) . "\x00";
            $codes[$key] = '<code>' . e($m[1]) . '</code>';
            return $key;
        }, $text);

        // بقیهٔ متن escape می‌شود
        $text = e($text);

        // لینک [متن](https://...)
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
            $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            $safe = safe_http_url($url);
            if ($safe === null) {
                return $m[1];
            }
            return '<a href="' . e($safe) . '" rel="noopener nofollow">' . $m[1] . '</a>';
        }, $text);

        // پررنگ و کج
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text);

        // بازگرداندن کدهای درون‌خطی
        return strtr($text, $codes);
    }
}
