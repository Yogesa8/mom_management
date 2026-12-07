<?php
/* CSV download: daily summary or item-wise kharcha. Opens in Excel. */
define('APP', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/save.php';
api_start();

$from = post_text('from_date');
$to   = post_text('to_date');
if (!is_date($from) || !is_date($to)) {
    json_response(false, 'Date sahi chuno');
}
$type = post_choice('type', ['daily', 'items']);

if ($type === 'items') {
    $rows = [['Item', 'Kharcha']];
    foreach (get_range_report($from, $to)['items'] as $item) {
        $rows[] = [$item['name'], $item['amount']];
    }
} else {
    $columns = [
        'date'            => 'Date',
        'cash_sale'       => 'Cash sale',
        'online_sale'     => 'Online sale',
        'udhaar_cash'     => 'Udhaar cash (sale se alag)',
        'udhaar_online'   => 'Udhaar online (sale se alag)',
        'expense_worker'  => 'Kharcha (worker)',
        'expense_owner'   => 'Kharcha (owner)',
        'bachat'          => 'Bachat',
        'given_to_owner'  => 'Owner ko cash diya',
        'taken_by_worker' => 'Worker ne liya',
        'expected_cash'   => 'Expected cash',
        'actual_cash'     => 'Actual cash',
        'difference'      => 'Difference',
        'status'          => 'Status',
    ];
    $rows = [array_values($columns)];
    foreach (array_reverse(get_days($from, $to)) as $day) {
        $rows[] = array_map(fn($key) => $day[$key], array_keys($columns));
    }
}

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"momos-$type-$from-$to.csv\"");
$file = fopen('php://output', 'w');
fwrite($file, "\xEF\xBB\xBF");   // BOM, so Excel reads Hindi names and ₹ correctly
foreach ($rows as $row) {
    // A name starting with = + - @ would run as a formula in Excel, so it gets a ' in front
    $row = array_map(fn($value) => is_string($value) && preg_match('/^[=+\-@]/', $value) ? "'$value" : $value, $row);
    fputcsv($file, $row, ',', '"', '');
}
