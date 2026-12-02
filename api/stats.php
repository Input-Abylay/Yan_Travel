<?php
/**
 * GET api/stats.php — статистика для графиков админ-панели (только администратор).
 * Ответ: { status: "ok", summary: {...}, by_month: [...], by_type: [...], by_status: [...] }
 */
require __DIR__ . '/_init.php';

allowMethods('GET');
apiRequireAdmin();

$summary = reportRow('summary');
$byStatus = array_map(fn($row) => $row + ['label' => BOOKING_STATUSES[$row['status']]], runReport('status_distribution'));

jsonResponse([
    'status'       => 'ok',
    'generated_at' => date('c'),
    'summary'      => array_map(fn($value) => is_numeric($value) ? $value + 0 : $value, $summary),
    'by_month'     => revenueByMonthFilled(),
    'by_type'      => runReport('type_stats'),
    'by_status'    => $byStatus,
]);
