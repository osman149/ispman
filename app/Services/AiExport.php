<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Auth;

/**
 * Phase 4 — AI Report Export (Excel/CSV)
 *
 * Exports AI-generated data: usage logs, predictions, health scores,
 * automation rules, approval requests, anomalies, churn, forecasts.
 */
final class AiExport
{
    public const FORMAT_CSV = 'csv';
    public const FORMAT_XLSX = 'xlsx';

    /** Export AI usage logs. */
    public static function exportUsageLogs(string $format = self::FORMAT_CSV, array $filters = []): void
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['provider'])) {
            $where[] = 'provider = ?';
            $params[] = $filters['provider'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(created_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(created_at) <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'user_id = ?';
            $params[] = (int) $filters['user_id'];
        }

        $sql = 'SELECT l.*, u.name AS user_name
                FROM ai_usage_logs l
                LEFT JOIN users u ON u.id = l.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY l.created_at DESC';

        $rows = Database::all($sql, $params);
        $headers = [
            'id', 'created_at', 'user_name', 'provider', 'model', 'endpoint',
            'prompt_tokens', 'completion_tokens', 'total_tokens', 'cost_usd',
            'latency_ms', 'status', 'error_message', 'request_snippet', 'response_snippet'
        ];
        $filename = 'ai_usage_logs_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export AI predictions. */
    public static function exportPredictions(string $format = self::FORMAT_CSV, array $filters = []): void
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = 'category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(created_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(created_at) <= ?';
            $params[] = $filters['date_to'];
        }

        $sql = 'SELECT * FROM ai_predictions
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY created_at DESC';

        $rows = Database::all($sql, $params);
        $headers = [
            'id', 'category', 'target_type', 'target_id', 'prediction_value',
            'confidence', 'horizon_days', 'model_used', 'created_at',
            'evaluated_at', 'actual_value', 'accuracy'
        ];
        $filename = 'ai_predictions_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export router health scores. */
    public static function exportRouterHealth(string $format = self::FORMAT_CSV): void
    {
        $analysis = \App\Services\AiPredictiveMaintenance::analyze();
        $rows = [];
        foreach ($analysis['router_health'] as $r) {
            $rows[] = array_merge([
                'router_id' => $r['router_id'],
                'router_name' => $r['router_name'],
                'health_score' => $r['health_score'],
                'health_label' => $r['health_label'],
                'last_checked' => $r['last_checked'],
            ], $r['factors']);
        }

        $headers = array_keys($rows[0] ?? []);
        $filename = 'router_health_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export business health scores. */
    public static function exportBusinessHealth(string $format = self::FORMAT_CSV): void
    {
        $analysis = \App\Services\AiPredictiveMaintenance::analyze();
        $bh = $analysis['business_health'];
        $rows = [];
        foreach ($bh['factors'] as $k => $f) {
            $rows[] = [
                'factor' => $k,
                'score' => $f['score'],
                'detail' => $f['detail'],
            ];
        }
        $rows[] = ['factor' => 'OVERALL', 'score' => $bh['score'], 'detail' => $bh['label']];

        $headers = ['factor', 'score', 'detail'];
        $filename = 'business_health_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export automation rules. */
    public static function exportAutomationRules(string $format = self::FORMAT_CSV): void
    {
        $rows = Database::all(
            'SELECT r.*, u.name AS created_by_name, u2.name AS updated_by_name
             FROM ai_automation_rules r
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN users u2 ON u2.id = r.updated_by
             ORDER BY r.category, r.name'
        );
        $headers = [
            'id', 'name', 'description', 'category', 'is_enabled', 'requires_approval',
            'cron_expression', 'conditions', 'actions', 'created_by_name', 'updated_by_name',
            'last_run_at', 'created_at', 'updated_at'
        ];
        $filename = 'ai_automation_rules_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export approval requests. */
    public static function exportApprovals(string $format = self::FORMAT_CSV, array $filters = []): void
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(requested_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(requested_at) <= ?';
            $params[] = $filters['date_to'];
        }

        $sql = 'SELECT ar.*, r.name AS rule_name, u.name AS requested_by_name, a.name AS decided_by_name
                FROM ai_approval_requests ar
                LEFT JOIN ai_automation_rules r ON r.id = ar.rule_id
                LEFT JOIN users u ON u.id = ar.requested_by
                LEFT JOIN users a ON a.id = ar.approved_by
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY ar.requested_at DESC';

        $rows = Database::all($sql, $params);
        $headers = [
            'id', 'rule_id', 'rule_name', 'action_type', 'target_type', 'target_id',
            'payload', 'requested_by_name', 'approved_by_name', 'status', 'reason',
            'requested_at', 'decided_at'
        ];
        $filename = 'ai_approvals_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export anomalies. */
    public static function exportAnomalies(string $format = self::FORMAT_CSV): void
    {
        $anomalies = \App\Services\AiService::anomalies();
        $rows = [];
        foreach ($anomalies as $a) {
            $rows[] = [
                'router' => $a['router'] ?? '',
                'type' => $a['type'] ?? '',
                'severity' => $a['severity'] ?? '',
                'detail' => $a['detail'] ?? '',
                'when' => $a['when'] ?? '',
            ];
        }
        $headers = ['router', 'type', 'severity', 'detail', 'when'];
        $filename = 'ai_anomalies_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export churn risk customers. */
    public static function exportChurn(string $format = self::FORMAT_CSV): void
    {
        $churn = \App\Services\AiService::churn();
        $rows = [];
        foreach ($churn['customers'] ?? [] as $c) {
            $rows[] = [
                'customer_id' => $c['id'] ?? '',
                'customer' => $c['name'] ?? '',
                'phone' => $c['phone'] ?? '',
                'status' => $c['status'] ?? '',
                'outstanding' => $c['outstanding'] ?? 0,
                'overdue_days' => $c['overdue_days'] ?? 0,
                'last_payment' => $c['last_payment'] ?? '',
                'risk_level' => $c['risk_level'] ?? '',
                'reasons' => $c['reasons'] ?? '',
            ];
        }
        $headers = array_keys($rows[0] ?? []);
        $filename = 'ai_churn_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Export revenue forecast. */
    public static function exportForecast(string $format = self::FORMAT_CSV): void
    {
        $forecast = \App\Services\AiService::forecast();
        $rows = [];
        foreach ($forecast['projections'] ?? [] as $p) {
            $rows[] = [
                'month' => $p['month'] ?? '',
                'projected_bdt' => $p['projected'] ?? 0,
                'actual_bdt' => $p['actual'] ?? 0,
            ];
        }
        $headers = ['month', 'projected_bdt', 'actual_bdt'];
        $filename = 'ai_forecast_' . date('Ymd_His');

        self::output($rows, $headers, $format, $filename);
    }

    /** Generic output handler. */
    private static function output(array $rows, array $headers, string $format, string $filename): void
    {
        if ($format === self::FORMAT_XLSX && class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            self::outputXlsx($rows, $headers, $filename);
        } else {
            self::outputCsv($rows, $headers, $filename);
        }
    }

    private static function outputCsv(array $rows, array $headers, string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel compatibility
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, $headers);

        foreach ($rows as $row) {
            $line = [];
            foreach ($headers as $h) {
                $val = $row[$h] ?? '';
                if (is_array($val) || is_object($val)) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                }
                $line[] = $val;
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    private static function outputXlsx(array $rows, array $headers, string $filename): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        foreach ($headers as $i => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col . '1', $h);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
        }

        // Data
        foreach ($rows as $rowIdx => $row) {
            foreach ($headers as $colIdx => $h) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $val = $row[$h] ?? '';
                if (is_array($val) || is_object($val)) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                }
                $sheet->setCellValue($col . ($rowIdx + 2), $val);
            }
        }

        // Auto-size columns
        foreach ($headers as $i => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}