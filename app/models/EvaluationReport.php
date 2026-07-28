<?php
/**
 * EvaluationReport — گزارش ارزیابی فنی محصول
 */
final class EvaluationReport extends Model
{
    protected static string $table = 'evaluation_reports';

    public const STATUS_LABELS = [
        'pending' => 'در انتظار بررسی',
        'passed'  => 'تأیید شده',
        'failed'  => 'رد شده',
    ];

    public static function forProduct(int $productId): ?array
    {
        return Database::fetch('SELECT * FROM evaluation_reports WHERE product_id = ? LIMIT 1', [$productId]);
    }

    public static function statusLabel(?string $s): string
    {
        return self::STATUS_LABELS[$s ?? 'pending'] ?? 'در انتظار بررسی';
    }

    /** درج یا به‌روزرسانی گزارش ارزیابی محصول */
    public static function upsert(int $productId, array $d, ?int $evaluatorId = null): void
    {
        $exists = Database::fetch('SELECT id FROM evaluation_reports WHERE product_id = ? LIMIT 1', [$productId]);
        if ($exists) {
            Database::run(
                'UPDATE evaluation_reports SET
                    security_status=?, security_note=?, install_status=?, install_note=?,
                    db_status=?, db_note=?, docs_status=?, docs_note=?,
                    overall_level=?, evaluator_id=?, evaluated_at=CURRENT_TIMESTAMP
                 WHERE product_id=?',
                [
                    $d['security_status'], $d['security_note'], $d['install_status'], $d['install_note'],
                    $d['db_status'], $d['db_note'], $d['docs_status'], $d['docs_note'],
                    $d['overall_level'], $evaluatorId, $productId,
                ]
            );
        } else {
            Database::run(
                'INSERT INTO evaluation_reports
                    (product_id, security_status, security_note, install_status, install_note,
                     db_status, db_note, docs_status, docs_note, overall_level, evaluator_id, evaluated_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)',
                [
                    $productId, $d['security_status'], $d['security_note'], $d['install_status'], $d['install_note'],
                    $d['db_status'], $d['db_note'], $d['docs_status'], $d['docs_note'], $d['overall_level'], $evaluatorId,
                ]
            );
        }
    }
}
