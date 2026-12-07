<?php
/* Sales: add, edit, delete */
define('APP', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/save.php';
api_start();

$action  = post_text('action');
$userId  = get_logged_in_user()['id'];
$rehdiId = start_saving();

if ($action === 'add' || $action === 'edit') {
    $cash   = post_amount('cash_amount', 0);
    $online = post_amount('online_amount', 0);
    if ($cash + $online === 0) {
        json_response(false, 'Cash ya online amount daalo');
    }
}

if ($action === 'add') {
    stop_if_saved('sales');
    $date = post_date();
    db_run('INSERT INTO sales (rehdi_id, date, cash_amount, online_amount, note, created_by, client_ref) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$rehdiId, $date, $cash, $online, post_note(), $userId, post_client_ref()]);

    // Udhaar that came back inside this sale: the sale stays the same, only the udhaar goes down
    $left = ['cash' => $cash, 'online' => $online];
    foreach (get_customers() as $customer) {
        $id = $customer['id'];
        if (post_text("udhaar_$id") !== '1') {
            continue;
        }
        $amount = post_amount("paid_$id");
        $mode   = post_choice("mode_$id", ['cash', 'online']);
        $left[$mode] -= $amount;
        if ($left[$mode] < 0) {
            json_response(false, 'Udhaar ka paisa ' . ($mode === 'cash' ? 'Cash' : 'Online') . ' sale se zyada hai. Sale mein udhaar bhi jod kar likho.');
        }
        save_payment($id, $amount, $mode, 1, $date);
    }
    finish_saving($date);
}

if ($action === 'edit') {
    $sale = find_entry('sales');
    db_run('UPDATE sales SET cash_amount = ?, online_amount = ?, note = ?, updated_by = ? WHERE id = ?',
        [$cash, $online, post_note(), $userId, $sale['id']]);
    finish_saving($sale['date']);
}

if ($action === 'delete') {
    check_owner();
    $sale = find_entry('sales');
    db_run('DELETE FROM sales WHERE id = ?', [$sale['id']]);
    finish_saving($sale['date'], 'Delete ho gaya');
}

json_response(false, 'Galat action', [], 400);
