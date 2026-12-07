<?php
/* Close day: cash nikala, close, verify, reopen */
define('APP', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/save.php';
api_start();

$action  = post_text('action');
$userId  = get_logged_in_user()['id'];
$rehdiId = start_saving();


/* ---------- Cash nikala ---------- */

if ($action === 'add_cash_out' || $action === 'edit_cash_out') {
    $amount = post_amount('amount');
    $type   = post_choice('type', ['given_to_owner', 'taken_by_worker']);
}

if ($action === 'add_cash_out') {
    stop_if_saved('cash_outs');
    $date = post_date();
    db_run('INSERT INTO cash_outs (rehdi_id, date, amount, type, note, created_by, client_ref) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$rehdiId, $date, $amount, $type, post_note(), $userId, post_client_ref()]);
    finish_saving($date);
}

if ($action === 'edit_cash_out') {
    $cashOut = find_entry('cash_outs');
    db_run('UPDATE cash_outs SET amount = ?, type = ?, note = ?, updated_by = ? WHERE id = ?',
        [$amount, $type, post_note(), $userId, $cashOut['id']]);
    finish_saving($cashOut['date']);
}

if ($action === 'delete_cash_out') {
    check_owner();
    $cashOut = find_entry('cash_outs');
    db_run('DELETE FROM cash_outs WHERE id = ?', [$cashOut['id']]);
    finish_saving($cashOut['date'], 'Delete ho gaya');
}


/* ---------- Delete a whole day (owner) ---------- */

// Everything of one date: sales, kharcha, udhaar given (with its later payments), payments, cash nikala, closing
if ($action === 'delete_day') {
    check_owner();
    $date = post_text('date');
    if (!is_date($date)) {
        json_response(false, 'Date sahi chuno');
    }
    db_run('DELETE p FROM udhaar_payments p JOIN udhaar d ON d.id = p.udhaar_id
            WHERE p.rehdi_id = ? AND (p.date = ? OR d.date = ?)', [$rehdiId, $date, $date]);
    foreach (['udhaar', 'sales', 'expenses', 'cash_outs', 'day_closings'] as $table) {
        db_run("DELETE FROM $table WHERE rehdi_id = ? AND date = ?", [$rehdiId, $date]);
    }
    finish_saving($date, date_small($date) . ' ka sab delete ho gaya');
}


/* ---------- Close, verify, reopen ---------- */

if ($action === 'close') {
    $date = post_text('date');
    if (is_date($date) && get_closing($date)) {
        json_response(false, 'Yeh din pehle se close hai');
    }
    // Worker closes unclosed days one by one, oldest first
    $oldest = get_unclosed_days()[0]['date'] ?? null;
    if (!is_owner() && $oldest && $oldest < $date) {
        json_response(false, 'Pehle ' . date_small($oldest) . ' ka din close karo');
    }
    $date = post_date();
    if (post_text('actual_cash') === '') {
        json_response(false, 'Haath mein kitna cash hai, woh daalo');
    }
    $result = closing_result(get_all_days($date), $date, post_amount('actual_cash', 0));
    db_run('INSERT INTO day_closings (rehdi_id, date, expected_cash, actual_cash, difference, closed_by) VALUES (?, ?, ?, ?, ?, ?)',
        [$rehdiId, $date, $result['expected_cash'], $result['actual_cash'], $result['difference'], $userId]);
    finish_saving($date, 'Din close ho gaya');
}

if ($action === 'verify' || $action === 'reopen') {
    check_owner();
    $date = post_text('date');
    if (!is_date($date) || !get_closing($date)) {
        json_response(false, 'Yeh din close nahi hai');
    }
}

if ($action === 'verify') {
    db_run('UPDATE day_closings SET verified_by = ?, verified_at = NOW(), owner_note = ? WHERE rehdi_id = ? AND date = ?',
        [$userId, post_note('owner_note'), $rehdiId, $date]);
    finish_saving($date, 'Verify ho gaya');
}

if ($action === 'reopen') {
    db_run('DELETE FROM day_closings WHERE rehdi_id = ? AND date = ?', [$rehdiId, $date]);
    finish_saving($date, 'Din reopen ho gaya');
}

json_response(false, 'Galat action', [], 400);
