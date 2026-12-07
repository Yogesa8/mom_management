<?php
/* Kharcha: add, edit, delete, and adding a new item */
define('APP', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/save.php';
api_start();

$action  = post_text('action');
$userId  = get_logged_in_user()['id'];
$rehdiId = start_saving();

if ($action === 'add' || $action === 'edit') {
    $itemId = post_id('item_id');
    $amount = post_amount('amount');
    $paidBy = post_choice('paid_by', ['worker_cash', 'owner']);
    if (!db_rows('SELECT id FROM items WHERE id = ?', [$itemId])) {
        json_response(false, 'Item chuno');
    }
}

if ($action === 'add') {
    stop_if_saved('expenses');
    $date = post_date();
    db_run('INSERT INTO expenses (rehdi_id, date, item_id, amount, paid_by, note, created_by, client_ref) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$rehdiId, $date, $itemId, $amount, $paidBy, post_note(), $userId, post_client_ref()]);
    finish_saving($date);
}

// Several items at once from the kharcha page: amounts[item id] = rupees. All are saved, or none.
if ($action === 'add_many') {
    stop_if_saved('expenses');
    $date    = post_date();
    $paidBy  = post_choice('paid_by', ['worker_cash', 'owner']);
    $note    = post_note();
    $ref     = post_client_ref();
    $amounts = $_POST['amounts'] ?? null;
    if (!is_array($amounts) || !$amounts) {
        json_response(false, 'Kam se kam ek item chuno');
    }
    $names = array_column(db_rows('SELECT id, name FROM items'), 'name', 'id');
    foreach ($amounts as $itemId => $amount) {
        $name = $names[(int) $itemId] ?? null;
        if ($name === null) {
            json_response(false, 'Item chuno');
        }
        $text = is_string($amount) ? trim($amount) : '';
        if (!preg_match('/^[0-9]{1,7}$/', $text) || (int) $text < 1) {
            json_response(false, "$name ka amount daalo");
        }
        db_run('INSERT INTO expenses (rehdi_id, date, item_id, amount, paid_by, note, created_by, client_ref) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$rehdiId, $date, (int) $itemId, (int) $text, $paidBy, $note, $userId, $ref]);
        $ref = null;   // the first row keeps the one-time code
    }
    finish_saving($date, count($amounts) === 1 ? 'Save ho gaya' : count($amounts) . ' kharche save ho gaye');
}

if ($action === 'edit') {
    $expense = find_entry('expenses');
    db_run('UPDATE expenses SET item_id = ?, amount = ?, paid_by = ?, note = ?, updated_by = ? WHERE id = ?',
        [$itemId, $amount, $paidBy, post_note(), $userId, $expense['id']]);
    finish_saving($expense['date']);
}

if ($action === 'delete') {
    check_owner();
    $expense = find_entry('expenses');
    db_run('DELETE FROM expenses WHERE id = ?', [$expense['id']]);
    finish_saving($expense['date'], 'Delete ho gaya');
}

// "+ Naya item" on the kharcha page
if ($action === 'add_item') {
    $name     = post_required('name', 'Name', 50);
    $category = post_required('category', 'Category', 50);
    $same     = db_rows('SELECT is_active FROM items WHERE name = ?', [$name])[0] ?? null;
    if ($same) {
        json_response(false, $same['is_active'] ? 'Yeh item pehle se hai' : 'Yeh item pehle se hai par band hai. Owner Settings se on kar sakta hai.');
    }
    $id = db_run('INSERT INTO items (name, category) VALUES (?, ?)', [$name, $category])->insert_id;
    finish_saving(get_today(), 'Item add ho gaya', ['id' => $id, 'name' => $name, 'category' => $category]);
}

json_response(false, 'Galat action', [], 400);
