<?php
/**
 * Need — بورد سیستم‌یاب
 */
final class Need extends Model
{
    protected static string $table = 'needs';

    public const STATUS_LABELS = [
        'pending'   => 'در انتظار تأیید',
        'open'      => 'منتشرشده',
        'reviewing' => 'در حال بررسی',
        'building'  => 'در حال ساخت',
        'closed'    => 'بسته',
        'rejected'  => 'ردشده',
    ];

    /** وضعیت‌هایی که روی برد عمومی سیستم‌یاب نمایش داده می‌شوند (pending/rejected هرگز عمومی نمی‌شوند) */
    public const PUBLIC_STATUSES = ['open', 'reviewing', 'building'];

    /**
     * فیلتر بورد نیازها.
     * @param array $f  category, max_budget, status[]
     */
    public static function filter(array $f): array
    {
        // فقط نیازهای تأییدشده (open/reviewing/building) روی برد عمومی دیده می‌شوند — پرامپت #۹
        $where  = ["status IN ('open','reviewing','building')"];
        $params = [];

        if (!empty($f['category'])) {
            $where[]  = 'need_category = ?';
            $params[] = (string) $f['category'];
        }
        if (isset($f['max_budget']) && $f['max_budget'] !== '' && $f['max_budget'] !== null) {
            $where[]  = 'budget_min <= ?';
            $params[] = (int) $f['max_budget'];
        }
        if (!empty($f['status']) && is_array($f['status'])) {
            $valid = array_values(array_intersect($f['status'], ['open', 'reviewing', 'building']));
            if ($valid) {
                $where[] = 'status IN (' . implode(',', array_fill(0, count($valid), '?')) . ')';
                array_push($params, ...$valid);
            }
        }

        $whereSql = implode(' AND ', $where);
        // مرتب‌سازی وضعیت با CASE (سازگار MySQL و SQLite)
        return Database::fetchAll(
            "SELECT * FROM needs WHERE $whereSql ORDER BY
                CASE status WHEN 'open' THEN 1 WHEN 'reviewing' THEN 2 WHEN 'building' THEN 3 ELSE 4 END ASC,
                created_at DESC",
            $params
        );
    }

    public static function distinctCategories(): array
    {
        return array_column(
            Database::fetchAll("SELECT DISTINCT need_category FROM needs WHERE need_category IS NOT NULL AND status <> 'closed' ORDER BY need_category"),
            'need_category'
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM needs WHERE slug = ? LIMIT 1', [$slug]);
    }

    public static function incrementProposals(int $needId): void
    {
        Database::run('UPDATE needs SET proposals_count = proposals_count + 1 WHERE id = ?', [$needId]);
    }

    public static function adminListing(array $f = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && isset(self::STATUS_LABELS[$f['status']])) {
            $where[] = 'status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        return Database::fetchAll("SELECT * FROM needs WHERE $whereSql ORDER BY id DESC LIMIT 300", $params);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM needs WHERE id = ? LIMIT 1', [$id]);
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!isset(self::STATUS_LABELS[$status])) {
            return;
        }
        Database::run('UPDATE needs SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** تأیید نیاز: از pending به open (فقط اگر واقعاً در انتظار تأیید باشد) — پرامپت #۹ */
    public static function approve(int $id): void
    {
        Database::run("UPDATE needs SET status = 'open' WHERE id = ? AND status = 'pending'", [$id]);
    }

    /** رد نیاز: به rejected */
    public static function reject(int $id): void
    {
        Database::run("UPDATE needs SET status = 'rejected' WHERE id = ? AND status = 'pending'", [$id]);
    }

    public static function statusLabel(string $s): string
    {
        return self::STATUS_LABELS[$s] ?? $s;
    }

    /* ---------------- پنل خریدار (پرامپت #۱۰) ---------------- */

    /** نیازهای یک کاربر */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll('SELECT * FROM needs WHERE user_id = ? ORDER BY id DESC', [$userId]);
    }

    public static function countForUser(int $userId): int
    {
        return (int) Database::column('SELECT COUNT(*) FROM needs WHERE user_id = ?', [$userId]);
    }

    /**
     * ثبت نیاز جدید از پنل خریدار. وضعیت اولیه همیشه pending (در انتظار تأیید ادمین).
     * @return int  شناسهٔ نیاز جدید
     */
    public static function createForBuyer(array $d): int
    {
        [$bMin, $bMax] = self::parseBudget((string) ($d['budget'] ?? ''));

        return Database::insert(
            'INSERT INTO needs (user_id, title, slug, biz_type, need_category, oneliner, problem_desc,
                                budget_min, budget_max, timeline, contact_name, contact_mobile, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")',
            [
                (int) $d['user_id'],
                $d['title'],
                self::uniqueSlug((string) $d['title']),
                $d['biz_type'] ?? null,
                null,
                $d['oneliner'] ?? null,
                $d['problem_desc'] ?? null,
                $bMin,
                $bMax,
                $d['timeline'] ?? null,
                $d['contact_name'] ?? null,
                $d['contact_mobile'] ?? null,
            ]
        );
    }

    /** تبدیل انتخاب بازهٔ بودجه به min/max (میلیون تومان) */
    public static function parseBudget(string $b): array
    {
        return match ($b) {
            '۵ تا ۱۰ میلیون'   => [5, 10],
            '۱۰ تا ۲۰ میلیون'  => [10, 20],
            '۲۰ تا ۳۵ میلیون'  => [20, 35],
            'بالای ۳۵ میلیون'  => [35, null],
            default             => [null, null],
        };
    }

    /** ساخت اسلاگ یکتا (حروف فارسی حفظ می‌شود) */
    public static function uniqueSlug(string $title): string
    {
        $base = slugify($title);
        if ($base === '') {
            $base = 'need';
        }
        $slug = $base;
        $i = 1;
        while (self::findBySlug($slug) !== null) {
            $slug = $base . '-' . (++$i);
        }
        return $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    }
}
