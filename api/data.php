<?php
/*
 * READS everything from the database. Pages only call these functions.
 * Saving is done by the other files in this folder.
 * This file only has functions, so opening it in the browser does nothing.
 */
defined('APP') or exit;


/* ---------- Running a query ---------- */

// Values always go through bind_param, never inside the SQL text
function db_run(string $sql, array $values = []): mysqli_stmt
{
    global $conn;
    $statement = $conn->prepare($sql);
    if ($values) {
        $types = implode('', array_map(fn($value) => is_int($value) ? 'i' : 's', $values));
        $statement->bind_param($types, ...$values);
    }
    $statement->execute();
    return $statement;
}

// All rows of a SELECT
function db_rows(string $sql, array $values = []): array
{
    return db_run($sql, $values)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Adds up one column of a list
function total(array $rows, string $column): int
{
    return (int) array_sum(array_column($rows, $column));
}


/* ---------- Users, rehdis, items ---------- */

// Current business date
function get_today(): string
{
    return business_date();
}

function get_active_user(int $id): ?array
{
    return db_rows('SELECT id, name, mobile, role, rehdi_id, pin_hash FROM users WHERE id = ? AND is_active = 1', [$id])[0] ?? null;
}

// User of a device that is still logged in (30 days), or null
function get_user_by_token(string $token): ?array
{
    return db_rows('SELECT u.id, u.pin_hash FROM user_tokens t JOIN users u ON u.id = t.user_id
                    WHERE t.token_hash = ? AND t.expires_at > NOW() AND u.is_active = 1', [hash('sha256', $token)])[0] ?? null;
}

function get_users(): array
{
    return db_rows("SELECT u.id, u.name, u.mobile, u.role, u.rehdi_id, u.is_active,
                           COALESCE(u.locked_until > NOW(), 0) AS is_locked, COALESCE(r.name, 'Sab rehdi') AS rehdi_name
                    FROM users u LEFT JOIN rehdi r ON r.id = u.rehdi_id
                    ORDER BY u.role, u.name");
}

function get_rehdis(): array
{
    static $rehdis = null;
    return $rehdis ??= db_rows('SELECT id, name, location, opening_cash, start_date, is_active FROM rehdi ORDER BY id');
}

function get_items(): array
{
    return db_rows('SELECT id, name, category, is_active FROM items ORDER BY id');
}


/* ---------- Entries of one day ---------- */

function get_sales(string $date): array
{
    return db_rows('SELECT s.id, s.date, s.cash_amount, s.online_amount, s.note, s.created_at, u.name AS created_by_name
                    FROM sales s JOIN users u ON u.id = s.created_by
                    WHERE s.rehdi_id = ? AND s.date = ? ORDER BY s.id', [get_current_rehdi()['id'], $date]);
}

function get_expenses(string $date): array
{
    return db_rows('SELECT e.id, e.date, e.item_id, e.amount, e.paid_by, e.note, e.created_at,
                           i.name AS item_name, i.category, u.name AS created_by_name
                    FROM expenses e JOIN items i ON i.id = e.item_id JOIN users u ON u.id = e.created_by
                    WHERE e.rehdi_id = ? AND e.date = ? ORDER BY e.id', [get_current_rehdi()['id'], $date]);
}

function get_udhaar_given(string $date): array
{
    return db_rows('SELECT d.id, d.date, d.customer_id, d.amount, d.note, d.created_at,
                           c.name AS customer_name, u.name AS created_by_name
                    FROM udhaar d JOIN customers c ON c.id = d.customer_id JOIN users u ON u.id = d.created_by
                    WHERE d.rehdi_id = ? AND d.date = ? ORDER BY d.id', [get_current_rehdi()['id'], $date]);
}

function get_udhaar_payments(string $date): array
{
    return db_rows('SELECT p.id, p.date, p.amount, p.mode, p.in_sale, p.created_at, d.customer_id,
                           c.name AS customer_name, u.name AS created_by_name
                    FROM udhaar_payments p JOIN udhaar d ON d.id = p.udhaar_id
                         JOIN customers c ON c.id = d.customer_id JOIN users u ON u.id = p.created_by
                    WHERE p.rehdi_id = ? AND p.date = ? ORDER BY p.id', [get_current_rehdi()['id'], $date]);
}

function get_cash_outs(string $date): array
{
    return db_rows('SELECT o.id, o.date, o.amount, o.type, o.note, o.created_at, u.name AS created_by_name
                    FROM cash_outs o JOIN users u ON u.id = o.created_by
                    WHERE o.rehdi_id = ? AND o.date = ? ORDER BY o.id', [get_current_rehdi()['id'], $date]);
}

// One sale or expense for the edit form (null when it does not exist)
function get_sale(int $id, string $date): ?array
{
    return array_column(get_sales($date), null, 'id')[$id] ?? null;
}

function get_expense(int $id, string $date): ?array
{
    return array_column(get_expenses($date), null, 'id')[$id] ?? null;
}


/* ---------- Day totals (the hisaab itself is in includes/calculations.php) ---------- */

// date => totals of that day. $fresh reads again after something was saved.
function get_totals_by_date(int $rehdiId, bool $fresh = false): array
{
    static $saved = [];
    if (isset($saved[$rehdiId]) && !$fresh) {
        return $saved[$rehdiId];
    }
    $queries = [
        "SELECT date, SUM(cash_amount) AS cash_sale, SUM(online_amount) AS online_sale
         FROM sales WHERE rehdi_id = ? GROUP BY date",
        "SELECT date, SUM(IF(paid_by = 'worker_cash', amount, 0)) AS expense_worker, SUM(IF(paid_by = 'owner', amount, 0)) AS expense_owner
         FROM expenses WHERE rehdi_id = ? GROUP BY date",
        "SELECT date, SUM(amount) AS udhaar_given
         FROM udhaar WHERE rehdi_id = ? GROUP BY date",
        "SELECT date, SUM(IF(mode = 'cash', amount, 0)) AS udhaar_cash, SUM(IF(mode = 'online', amount, 0)) AS udhaar_online
         FROM udhaar_payments WHERE rehdi_id = ? AND in_sale = 0 GROUP BY date",   // in_sale = 1 is already in the sale
        "SELECT date, SUM(IF(type = 'given_to_owner', amount, 0)) AS given_to_owner, SUM(IF(type = 'taken_by_worker', amount, 0)) AS taken_by_worker
         FROM cash_outs WHERE rehdi_id = ? GROUP BY date",
    ];
    $totals = [];
    foreach ($queries as $sql) {
        foreach (db_rows($sql, [$rehdiId]) as $row) {
            $date = $row['date'];
            unset($row['date']);
            $totals[$date] = ($totals[$date] ?? []) + array_map('intval', $row);
        }
    }
    return $saved[$rehdiId] = $totals;
}

// date => closing row
function get_closings(int $rehdiId, bool $fresh = false): array
{
    static $saved = [];
    if (isset($saved[$rehdiId]) && !$fresh) {
        return $saved[$rehdiId];
    }
    return $saved[$rehdiId] = array_column(db_rows(
        'SELECT c.date, c.actual_cash, c.closed_at, c.verified_by, c.owner_note, u.name AS closed_by_name, v.name AS verified_by_name
         FROM day_closings c JOIN users u ON u.id = c.closed_by LEFT JOIN users v ON v.id = c.verified_by
         WHERE c.rehdi_id = ?', [$rehdiId]), null, 'date');
}

// Closing of a day, or null when the day is still open
function get_closing(string $date): ?array
{
    return get_closings(get_current_rehdi()['id'])[$date] ?? null;
}

// date => day summary, oldest first. $alwaysInclude adds a date even when it has no entries.
function get_all_days(?string $alwaysInclude = null): array
{
    $rehdi  = get_current_rehdi();
    $totals = get_totals_by_date($rehdi['id']) + ($alwaysInclude ? [$alwaysInclude => []] : []);
    return calculate_days($rehdi['opening_cash'], $totals, get_closings($rehdi['id']));
}

// Everything Home, Close day, History and Day detail need for one day
function get_day_summary(string $date): array
{
    return get_all_days($date)[$date];
}

// Day summaries between two dates, newest first. Days without any entry are left out.
function get_days(string $from, string $to): array
{
    return array_reverse(array_values(array_filter(get_all_days(), fn($day) => $day['date'] >= $from && $day['date'] <= $to)));
}

// $month looks like "2026-12"
function get_month_days(string $month): array
{
    return get_days("$month-01", "$month-31");
}

// Past days that were never closed, oldest first
function get_unclosed_days(): array
{
    $days = array_reverse(get_days('2000-01-01', get_today()));
    return array_values(array_filter($days, fn($day) => $day['status'] === 'open' && $day['date'] < get_today()));
}

// Closed days with a cash difference the owner has not verified yet, oldest first
function get_unverified_days(): array
{
    $days = array_reverse(get_days('2000-01-01', get_today()));
    return array_values(array_filter($days, fn($day) => $day['needs_verify']));
}


// Owner's first page: bachat of this month and today for every rehdi, and what needs attention
function get_rehdi_cards(): array
{
    $today = get_today();
    $cards = [];
    foreach (get_rehdis() as $rehdi) {
        $days  = calculate_days($rehdi['opening_cash'], get_totals_by_date($rehdi['id']), get_closings($rehdi['id']));
        $month = array_filter($days, fn($day) => substr($day['date'], 0, 7) === substr($today, 0, 7));
        if (!$rehdi['is_active'] && !$month) {
            continue;
        }
        $cards[] = [
            'id'         => $rehdi['id'],
            'name'       => $rehdi['name'],
            'month'      => total_bachat($month),
            'month_cash' => total($month, 'cash_profit'),
            'today'      => $days[$today]['bachat'] ?? 0,
            'unclosed'   => count(array_filter($days, fn($day) => $day['status'] === 'open' && $day['date'] < $today)),
            'unverified' => count(array_filter($days, fn($day) => $day['needs_verify'])),
        ];
    }
    return $cards;
}


/* ---------- Reports ---------- */

function get_month_report(string $month): array
{
    return get_range_report("$month-01", date('Y-m-t', strtotime("$month-01")));
}

// Totals, item-wise kharcha and week-wise bachat between two dates
function get_range_report(string $from, string $to): array
{
    $days   = get_days($from, $to);
    $report = [];
    foreach (['cash_sale', 'online_sale', 'udhaar_cash', 'udhaar_online', 'expense_worker', 'expense_owner',
              'expense_total', 'given_to_owner', 'taken_by_worker', 'difference', 'cash_profit'] as $key) {
        $report[$key] = total($days, $key);
    }
    $report['bachat']          = total_bachat($days);
    $report['udhaar_received'] = $report['udhaar_cash'] + $report['udhaar_online'];

    // Item-wise kharcha, biggest first
    $report['items'] = db_rows('SELECT i.name, CAST(SUM(e.amount) AS SIGNED) AS amount
                                FROM expenses e JOIN items i ON i.id = e.item_id
                                WHERE e.rehdi_id = ? AND e.date BETWEEN ? AND ?
                                GROUP BY i.id, i.name ORDER BY amount DESC, i.name', [get_current_rehdi()['id'], $from, $to]);

    // Week 1 = first 7 days of the range, and so on. Weeks that have not started stay null.
    // Ranges longer than 10 weeks have no week chart.
    $report['weeks'] = [];
    $start = strtotime($to) - strtotime($from) < 70 * 86400 ? $from : '9999-12-31';
    while ($start <= $to) {
        $next     = date('Y-m-d', strtotime("$start +7 days"));
        $weekDays = array_filter($days, fn($day) => $day['date'] >= $start && $day['date'] < $next);
        $report['weeks'][] = [
            'label'  => 'Week ' . (count($report['weeks']) + 1),
            'bachat' => $start > get_today() ? null : total_bachat($weekDays),
        ];
        $start = $next;
    }
    return $report;
}

function get_all_time_bachat(): int
{
    return total_bachat(get_days('2000-01-01', get_today()));
}


/* ---------- Udhaar ---------- */

// Udhaar that is not fully paid yet, oldest first
function get_unpaid_udhaar(): array
{
    $rows = db_rows('SELECT d.id, d.customer_id, d.date, d.amount, CAST(COALESCE(SUM(p.amount), 0) AS SIGNED) AS paid
                     FROM udhaar d LEFT JOIN udhaar_payments p ON p.udhaar_id = d.id
                     WHERE d.rehdi_id = ?
                     GROUP BY d.id, d.customer_id, d.date, d.amount
                     ORDER BY d.date, d.id', [get_current_rehdi()['id']]);
    $rows = array_map(fn($row) => $row + ['pending' => udhaar_pending($row['amount'], $row['paid'])], $rows);
    return array_filter($rows, fn($row) => $row['pending'] > 0);
}

// Customers with pending amount. Oldest pending udhaar first, fully paid customers last.
function get_customers(): array
{
    $rehdiId   = get_current_rehdi()['id'];
    $customers = array_column(db_rows('SELECT id, name, phone FROM customers WHERE rehdi_id = ? ORDER BY name', [$rehdiId]), null, 'id');
    foreach ($customers as &$customer) {
        $customer += ['pending' => 0, 'oldest_date' => null, 'days' => 0];
    }
    unset($customer);

    foreach (get_unpaid_udhaar() as $udhaar) {
        $customer = &$customers[$udhaar['customer_id']];
        $customer['pending']     += $udhaar['pending'];
        $customer['oldest_date'] ??= $udhaar['date'];
        $customer['days']         = intdiv(strtotime(get_today()) - strtotime($customer['oldest_date']), 86400);
        unset($customer);
    }
    usort($customers, fn($a, $b) => ($a['oldest_date'] ?? '9999') <=> ($b['oldest_date'] ?? '9999'));
    return $customers;
}

function get_customer(int $id): ?array
{
    return array_column(get_customers(), null, 'id')[$id] ?? null;
}

// Udhaar and payments of one customer, newest first. type is udhaar or payment.
function get_customer_timeline(int $customerId): array
{
    $rehdiId = get_current_rehdi()['id'];
    $udhaar  = db_rows("SELECT 'udhaar' AS type, d.date, d.amount, d.note, d.created_at, u.name AS created_by_name
                        FROM udhaar d JOIN users u ON u.id = d.created_by
                        WHERE d.rehdi_id = ? AND d.customer_id = ?", [$rehdiId, $customerId]);
    $payments = db_rows("SELECT 'payment' AS type, p.date, p.amount, p.mode, p.created_at, u.name AS created_by_name
                         FROM udhaar_payments p JOIN udhaar d ON d.id = p.udhaar_id JOIN users u ON u.id = p.created_by
                         WHERE p.rehdi_id = ? AND d.customer_id = ?", [$rehdiId, $customerId]);
    $timeline = array_merge($udhaar, $payments);
    usort($timeline, fn($a, $b) => [$b['date'], $b['created_at']] <=> [$a['date'], $a['created_at']]);
    return $timeline;
}

// Total pending udhaar and how many people owe it
function get_udhaar_total(): array
{
    $pending = array_filter(array_column(get_customers(), 'pending'));
    return ['amount' => array_sum($pending), 'people' => count($pending)];
}
