<?php
/**
 * Html — پاک‌سازی HTML ورودی ادمین با allowlist تگ/ویژگی (ضد XSS) — پرامپت‌های #۴ و #۱۲.
 * فقط تگ‌های امن و ویژگی‌های محدود مجاز است؛ رویدادهای on*، اسکریپت، iframe، style و
 * طرح‌های خطرناک (javascript:, data:) حذف می‌شوند. خروجی برای درج مستقیم در صفحه امن است.
 */
final class Html
{
    /** تگ‌های خطرناک که خود و کل محتوای‌شان حذف می‌شود (نه unwrap) */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select'];

    /** تگ‌های مجاز → ویژگی‌های مجاز هر تگ */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'span' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'code' => [], 'pre' => [],
        'a'   => ['href'],
        'img' => ['src', 'alt'],
    ];

    /** پاک‌سازی و بازگرداندن HTML امن (اگر dom در دسترس نبود، به متن ساده برمی‌گردد) */
    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        if (!class_exists('DOMDocument')) {
            // fallback امن: حذف کامل تگ‌ها
            return e(strip_tags($html));
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        // پیچیدن در ریشه + اعلان UTF-8 تا کاراکترهای فارسی درست بمانند
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $root = $dom->getElementById('__root');
        if (!$root) {
            return '';
        }
        self::sanitizeNode($root, $dom);

        // سریال‌سازی محتوای داخل ریشه
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }
        return trim($out);
    }

    /** پیمایش بازگشتی: گره‌های غیرمجاز حذف، ویژگی‌های غیرمجاز پاک می‌شوند */
    private static function sanitizeNode(DOMNode $node, DOMDocument $dom): void
    {
        // کپی آرایه چون هنگام حذف، childNodes زنده تغییر می‌کند
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->nodeName);
                if (in_array($tag, self::DROP, true)) {
                    // تگ خطرناک: خود و کل محتوایش حذف می‌شود
                    $node->removeChild($child);
                    continue;
                }
                if (!isset(self::ALLOWED[$tag])) {
                    // تگ غیرمجاز دیگر: خودش حذف، ولی متن/فرزندان امنش حفظ می‌شوند
                    self::sanitizeNode($child, $dom);
                    self::unwrap($child);
                    continue;
                }
                self::cleanAttributes($child, self::ALLOWED[$tag]);
                self::sanitizeNode($child, $dom);
            } elseif ($child instanceof DOMText || $child instanceof DOMDocumentType) {
                // متن مجاز است
                continue;
            } else {
                // کامنت، CDATA، PI و ... حذف
                $node->removeChild($child);
            }
        }
    }

    /** حذف همهٔ ویژگی‌های غیرمجاز؛ اعتبارسنجی href/src */
    private static function cleanAttributes(DOMElement $el, array $allowedAttrs): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            if (!in_array($name, $allowedAttrs, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }
            if ($name === 'href' || $name === 'src') {
                if (!self::safeUrl($attr->nodeValue)) {
                    $el->removeAttribute($attr->nodeName);
                }
            }
        }
        // لینک‌ها با rel امن باز شوند
        if (strtolower($el->nodeName) === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener nofollow');
        }
    }

    /** فقط http/https، mailto، یا مسیر نسبی داخلی (/...) مجاز است */
    private static function safeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;   // مسیر نسبی داخلی
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    /** جایگزینی یک عنصر با فرزندانش (حذف خود تگ، حفظ محتوا) */
    private static function unwrap(DOMElement $el): void
    {
        $parent = $el->parentNode;
        if (!$parent) {
            return;
        }
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }
}
