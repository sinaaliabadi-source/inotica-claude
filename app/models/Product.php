<?php
/**
 * Product — محصولات (فقط منتشرشده در نمای عمومی)
 * همهٔ فیلترها با Prepared Statement و ستون‌های مرتب‌سازی از whitelist.
 */
final class Product extends Model
{
    protected static string $table = 'products';

    public const EVAL_LABELS = [
        'unverified' => 'تأییدنشده',
        'tested'     => 'تست‌شده',
        'audited'    => 'ارزیابی کامل',
    ];
    public const HOSTING_LABELS = [
        'cloud'       => 'ابری',
        'self_hosted' => 'Self-hosted',
    ];
    private const SORTS = [
        'popular'   => 'p.sales_count DESC, p.reviews_count DESC',
        'cheap'     => 'p.price_file ASC',
        'expensive' => 'p.price_file DESC',
        'rating'    => 'p.rating DESC',
        'newest'    => 'p.published_at DESC, p.id DESC',
    ];

    /** محصولات منتخب برای صفحهٔ اصلی */
    public static function featured(int $limit = 6): array
    {
        $limit = max(1, min(24, $limit));
        return Database::fetchAll(
            "SELECT p.*, c.title AS category_title, c.slug AS category_slug, s.display_name AS seller_name, s.slug AS seller_slug
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN sellers s ON s.id = p.seller_id
             WHERE p.status = 'published'
             ORDER BY p.rating DESC, p.sales_count DESC
             LIMIT $limit",
            []
        );
    }

    /**
     * فیلتر و صفحه‌بندی لیست محصولات.
     * @param array $f  category, q, max_price, eval[], license[], hosting[], no_install, min_rating, sort, page
     * @return array{items:array, total:int, pages:int, page:int}
     */
    public static function filter(array $f): array
    {
        $where  = ["p.status = 'published'"];
        $params = [];

        if (!empty($f['category'])) {
            $where[]  = 'c.slug = ?';
            $params[] = (string) $f['category'];
        }
        if (!empty($f['q'])) {
            $where[]  = '(p.title LIKE ? OR p.tagline LIKE ?)';
            $like     = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $f['q']) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if (isset($f['max_price']) && $f['max_price'] !== '' && $f['max_price'] !== null) {
            $where[]  = 'p.price_file <= ?';
            $params[] = (int) $f['max_price'];
        }
        if (!empty($f['eval']) && is_array($f['eval'])) {
            $valid = array_values(array_intersect($f['eval'], array_keys(self::EVAL_LABELS)));
            if ($valid) {
                $where[] = 'p.eval_level IN (' . implode(',', array_fill(0, count($valid), '?')) . ')';
                array_push($params, ...$valid);
            }
        }
        if (!empty($f['hosting']) && is_array($f['hosting'])) {
            $valid = array_values(array_intersect($f['hosting'], array_keys(self::HOSTING_LABELS)));
            if ($valid) {
                $where[] = 'p.hosting IN (' . implode(',', array_fill(0, count($valid), '?')) . ')';
                array_push($params, ...$valid);
            }
        }
        if (!empty($f['no_install'])) {
            $where[] = 'p.install_required = 0';
        }
        if (isset($f['min_rating']) && $f['min_rating'] !== '' && (float) $f['min_rating'] > 0) {
            $where[]  = 'p.rating >= ?';
            $params[] = (float) $f['min_rating'];
        }

        // لایسنس => join روی pivot با DISTINCT
        $join = '';
        if (!empty($f['license']) && is_array($f['license'])) {
            $valid = array_values(array_intersect($f['license'], ['personal', 'commercial', 'agency']));
            if ($valid) {
                $join    = 'JOIN product_licenses pl ON pl.product_id = p.id
                            JOIN licenses lic ON lic.id = pl.license_id AND lic.code IN ('
                            . implode(',', array_fill(0, count($valid), '?')) . ')';
                // پارامترهای join باید قبل از where بیایند
                $params = array_merge($valid, $params);
            }
        }

        $whereSql = implode(' AND ', $where);
        $sort     = self::SORTS[$f['sort'] ?? 'popular'] ?? self::SORTS['popular'];

        // شمارش کل
        $total = (int) Database::column(
            "SELECT COUNT(DISTINCT p.id)
             FROM products p
             JOIN categories c ON c.id = p.category_id
             $join
             WHERE $whereSql",
            $params
        );

        // صفحه‌بندی
        $perPage = 9;
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = max(1, min($pages, (int) ($f['page'] ?? 1)));
        $offset  = ($page - 1) * $perPage;

        $items = Database::fetchAll(
            "SELECT DISTINCT p.*, c.title AS category_title, c.slug AS category_slug,
                    s.display_name AS seller_name, s.slug AS seller_slug
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN sellers s ON s.id = p.seller_id
             $join
             WHERE $whereSql
             ORDER BY $sort
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::fetch(
            "SELECT p.*, c.title AS category_title, c.slug AS category_slug,
                    s.id AS seller_id, s.display_name AS seller_name, s.slug AS seller_slug,
                    s.avg_response_hours, s.member_since_year
             FROM products p
             JOIN categories c ON c.id = p.category_id
             JOIN sellers s ON s.id = p.seller_id
             WHERE p.slug = ? AND p.status = 'published'
             LIMIT 1",
            [$slug]
        );
    }

    public static function forSeller(int $sellerId): array
    {
        return Database::fetchAll(
            "SELECT p.*, c.title AS category_title, c.slug AS category_slug
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.seller_id = ? AND p.status = 'published'
             ORDER BY p.rating DESC, p.id DESC",
            [$sellerId]
        );
    }

    /* ---------------- پنل فروشنده (پرامپت #۲) ---------------- */

    /** همهٔ محصولات یک فروشنده (هر وضعیتی) با فیلتر اختیاری وضعیت */
    public static function sellerListing(int $sellerId, array $f = []): array
    {
        $where  = ['p.seller_id = ?'];
        $params = [$sellerId];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[]  = 'p.status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT p.*, c.title AS category_title
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE $whereSql ORDER BY p.id DESC LIMIT 300",
            $params
        );
    }

    /** یک محصول فقط اگر متعلق به همین فروشنده باشد (وگرنه null) */
    public static function findByIdForSeller(int $id, int $sellerId): ?array
    {
        return Database::fetch(
            "SELECT p.*, c.title AS category_title
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.seller_id = ? LIMIT 1",
            [$id, $sellerId]
        );
    }

    public static function countForSeller(int $sellerId): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM products WHERE seller_id = ?', [$sellerId]);
    }

    /* ---------------- نمای ادمین / CRUD ---------------- */

    public const STATUS_LABELS = [
        'draft'     => 'پیش‌نویس',
        'pending'   => 'در انتظار انتشار',
        'published' => 'منتشرشده',
        'rejected'  => 'ردشده',
    ];

    public static function adminListing(array $f = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[] = 'p.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['q'])) {
            $where[] = 'p.title LIKE ?';
            $params[] = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $f['q']) . '%';
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT p.*, c.title AS category_title, s.display_name AS seller_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             JOIN sellers s ON s.id = p.seller_id
             WHERE $whereSql ORDER BY p.id DESC LIMIT 300",
            $params
        );
    }

    public static function findByIdFull(int $id): ?array
    {
        return Database::fetch(
            "SELECT p.*, c.title AS category_title, s.display_name AS seller_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             JOIN sellers s ON s.id = p.seller_id
             WHERE p.id = ? LIMIT 1",
            [$id]
        );
    }

    public static function slugExists(string $slug, int $exceptId = 0): bool
    {
        return (int) Database::column('SELECT COUNT(*) FROM products WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    public static function insertProduct(array $d): int
    {
        return Database::insert(
            'INSERT INTO products
                (seller_id, category_id, title, slug, tagline, description,
                 price_file, price_install, price_custom, eval_level, hosting, install_required,
                 demo_url, tech_stack, tech_db, tech_server, tech_requirements, features, status, published_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $d['seller_id'], $d['category_id'], $d['title'], $d['slug'], $d['tagline'], $d['description'],
                $d['price_file'], $d['price_install'], $d['price_custom'], $d['eval_level'], $d['hosting'], $d['install_required'],
                $d['demo_url'], $d['tech_stack'], $d['tech_db'], $d['tech_server'],
                $d['tech_requirements'], $d['features'], $d['status'], $d['published_at'],
            ]
        );
    }

    public static function updateProduct(int $id, array $d): void
    {
        Database::run(
            'UPDATE products SET
                seller_id=?, category_id=?, title=?, slug=?, tagline=?, description=?,
                price_file=?, price_install=?, price_custom=?, eval_level=?, hosting=?, install_required=?,
                demo_url=?, tech_stack=?, tech_db=?, tech_server=?, tech_requirements=?, features=?,
                status=?, published_at=?
             WHERE id=?',
            [
                $d['seller_id'], $d['category_id'], $d['title'], $d['slug'], $d['tagline'], $d['description'],
                $d['price_file'], $d['price_install'], $d['price_custom'], $d['eval_level'], $d['hosting'], $d['install_required'],
                $d['demo_url'], $d['tech_stack'], $d['tech_db'], $d['tech_server'],
                $d['tech_requirements'], $d['features'], $d['status'], $d['published_at'], $id,
            ]
        );
    }

    public static function syncLicenses(int $productId, array $licenseIds): void
    {
        Database::run('DELETE FROM product_licenses WHERE product_id = ?', [$productId]);
        foreach ($licenseIds as $lid) {
            Database::run('INSERT INTO product_licenses (product_id, license_id) VALUES (?, ?)', [$productId, (int) $lid]);
        }
    }

    public static function licenseIds(int $productId): array
    {
        return array_map('intval', array_column(
            Database::fetchAll('SELECT license_id FROM product_licenses WHERE product_id = ?', [$productId]),
            'license_id'
        ));
    }

    public static function recomputeRating(int $productId): void
    {
        $row = Database::fetch(
            "SELECT COUNT(*) AS c, COALESCE(AVG(rating),0) AS a
             FROM reviews WHERE product_id = ? AND status = 'approved'",
            [$productId]
        );
        Database::run(
            'UPDATE products SET reviews_count = ?, rating = ? WHERE id = ?',
            [(int) $row['c'], round((float) $row['a'], 1), $productId]
        );
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    /**
     * تغییر وضعیت محصول. هنگام انتشار، اگر published_at خالی باشد ست می‌شود
     * تا مرتب‌سازی «تازه‌ترین» درست کار کند.
     */
    public static function setStatus(int $id, string $status): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        if ($status === 'published') {
            Database::run(
                "UPDATE products SET status = 'published',
                        published_at = COALESCE(published_at, NOW())
                 WHERE id = ?",
                [$id]
            );
        } else {
            Database::run('UPDATE products SET status = ? WHERE id = ?', [$status, $id]);
        }
    }

    /** برچسب فارسی سطح ارزیابی */
    public static function evalLabel(string $level): string
    {
        return self::EVAL_LABELS[$level] ?? $level;
    }
    public static function hostingLabel(string $hosting): string
    {
        return self::HOSTING_LABELS[$hosting] ?? $hosting;
    }
}
