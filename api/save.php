<?php
/*
 * Shared by every file in this folder that saves something.
 * This file only has functions, so opening it in the browser does nothing.
 */
defined('APP') or exit;


/* ---------- Reading the form. Wrong values stop with a message. ---------- */

function post_id(string $name = 'id'): int
{
    return (int) post_text($name);
}

// Whole rupees, only digits. Empty counts as 0.
function post_amount(string $name, int $minimum = 1): int
{
    $value = $_POST[$name] ?? '';
    $text = is_string($value) ? trim($value) : null;
    if ($text === '') {
        $text = '0';
    }
    if ($text === null || !preg_match('/^[0-9]{1,7}$/', $text) || (int) $text < $minimum) {
        json_response(false, 'Amount sahi daalo');
    }
    return (int) $text;
}

// Required text, like a name
function post_required(string $name, string $label, int $maxLength): string
{
    $text = post_text($name);
    if ($text === '' || mb_strlen($text) > $maxLength) {
        json_response(false, "$label sahi daalo");
    }
    return $text;
}

function post_note(string $name = 'note'): string
{
    return mb_substr(post_text($name), 0, 200);
}

// One value out of a fixed list
function post_choice(string $name, array $allowed): string
{
    $value = post_text($name);
    if (!in_array($value, $allowed, true)) {
        json_response(false, 'Sahi option chuno');
    }
    return $value;
}

// Date of a new entry, empty = today. Only days this person may edit, never a future date.
function post_date(): string
{
    $date = post_text('date') ?: get_today();
    if (!is_date($date) || $date > get_today()) {
        json_response(false, 'Date sahi chuno');
    }
    check_day($date);
    return $date;
}


// One-time code the form sends with a new entry
function post_client_ref(): ?string
{
    $ref = post_text('client_ref');
    return preg_match('/^[0-9a-f]{32}$/', $ref) ? $ref : null;
}

// On a bad network the same entry can arrive twice. The second one is not saved again.
// $table always comes from our own code, never from the form.
function stop_if_saved(string $table): void
{
    $ref = post_client_ref();
    if ($ref && db_rows("SELECT id FROM $table WHERE client_ref = ?", [$ref])) {
        json_response(true, 'Save ho gaya', ['already_saved' => true]);
    }
}


/* ---------- Permission checks ---------- */

function check_day(string $date): void
{
    if (!can_edit_day($date)) {
        json_response(false, date_small($date) . ' ab edit nahi ho sakta. Owner se baat karo.', [], 403);
    }
}

function check_owner(): void
{
    if (!is_owner()) {
        json_response(false, 'Yeh sirf owner kar sakta hai', [], 403);
    }
}

// The entry being edited or deleted. It must belong to this rehdi and to a day this person may edit.
// $table always comes from our own code, never from the form.
function find_entry(string $table): array
{
    $row = db_rows("SELECT * FROM $table WHERE id = ? AND rehdi_id = ?", [post_id(), get_current_rehdi()['id']])[0] ?? null;
    if (!$row) {
        json_response(false, 'Yeh entry nahi mili', [], 404);
    }
    check_day($row['date']);
    return $row;
}


/* ---------- Udhaar that came back ---------- */

// Pays off the customer's oldest udhaar first.
// $inSale 1 = the money is already counted in the sale, so only the udhaar goes down.
function save_payment(int $customerId, int $amount, string $mode, int $inSale, string $date, ?string $ref = null): void
{
    $unpaid  = array_filter(get_unpaid_udhaar(), fn($udhaar) => $udhaar['customer_id'] === $customerId && $udhaar['date'] <= $date);
    $pending = total($unpaid, 'pending');
    if ($amount > $pending) {
        json_response(false, date_small($date) . ' tak sirf ' . money($pending) . ' baaki hai');
    }
    foreach (split_payment($amount, $unpaid) as $udhaarId => $part) {
        db_run('INSERT INTO udhaar_payments (udhaar_id, rehdi_id, date, amount, mode, in_sale, created_by, client_ref) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$udhaarId, get_current_rehdi()['id'], $date, $part, $mode, $inSale, get_logged_in_user()['id'], $ref]);
        $ref = null;   // one payment can be several rows, the first one keeps the code
    }
}


/* ---------- Saving ---------- */

// Call before checking and saving. Two people saving for the same rehdi at the same moment wait for each other.
// If anything stops before finish_saving(), nothing is saved.
function start_saving(): int
{
    global $conn;
    $rehdiId = get_current_rehdi()['id'];
    $conn->begin_transaction();
    db_rows('SELECT id FROM rehdi WHERE id = ? FOR UPDATE', [$rehdiId]);
    return $rehdiId;
}

// Saves everything and answers. $date is the day that changed.
function finish_saving(string $date, string $message = 'Save ho gaya', array $data = []): never
{
    global $conn;
    refresh_closings(get_current_rehdi(), $date);
    $conn->commit();
    json_response(true, $message, $data);
}

// When a closed day changes, its expected cash and difference are worked out again
function refresh_closings(array $rehdi, string $fromDate): void
{
    $days = calculate_days($rehdi['opening_cash'], get_totals_by_date($rehdi['id'], true), get_closings($rehdi['id'], true));
    foreach ($days as $day) {
        if ($day['date'] >= $fromDate && $day['status'] !== 'open') {
            db_run('UPDATE day_closings SET expected_cash = ?, difference = ? WHERE rehdi_id = ? AND date = ?',
                [$day['expected_cash'], $day['difference'], $rehdi['id'], $day['date']]);
        }
    }
}
