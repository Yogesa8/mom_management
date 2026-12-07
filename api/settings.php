<?php
/* Settings: users, rehdis and items. Owner only. */
define('APP', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/save.php';
api_start('owner');

$action = post_text('action');
$id     = post_id();                                  // 0 = new
$active = post_text('is_active') === '1' ? 1 : 0;


/* ---------- Users ---------- */

if ($action === 'save_user') {
    $role    = db_rows('SELECT role FROM users WHERE id = ?', [$id])[0]['role'] ?? 'worker';   // a new user is always a worker
    $rehdiId = $role === 'worker' ? post_id('rehdi_id') : null;
    $pin     = !$id || post_text('change_pin') === '1' ? ($_POST['pin'] ?? '') : null;

    if ($role === 'worker' && !db_rows('SELECT id FROM rehdi WHERE id = ?', [$rehdiId])) {
        json_response(false, 'Rehdi chuno');
    }
    if ($id === get_logged_in_user()['id'] && !$active) {
        json_response(false, 'Apna khud ka account band nahi kar sakte');
    }
    $conn->begin_transaction();
    save_login($id, post_required('name', 'Name', 60), $pin, $rehdiId, $active);
    $conn->commit();
    json_response(true, 'Save ho gaya');
}

// Adds (id 0) or changes one person's login. $pin null = keep the old PIN.
function save_login(int $id, string $name, mixed $pin, ?int $rehdiId, int $active): void
{
    $mobile = post_text('mobile');
    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        json_response(false, 'Mobile 10 number ka hona chahiye');
    }
    if ($pin !== null && (!is_string($pin) || !preg_match('/^[0-9]{4}\z/', $pin))) {
        json_response(false, 'PIN 4 number ka hona chahiye');
    }
    if (db_rows('SELECT id FROM users WHERE mobile = ? AND id != ?', [$mobile, $id])) {
        json_response(false, 'Yeh mobile number pehle se kisi aur ka hai');
    }

    if ($id) {
        db_run('UPDATE users SET name = ?, mobile = ?, rehdi_id = ?, is_active = ? WHERE id = ?', [$name, $mobile, $rehdiId, $active, $id]);
    } else {
        $id = db_run("INSERT INTO users (name, mobile, pin_hash, role, rehdi_id, is_active) VALUES (?, ?, '', 'worker', ?, ?)",
            [$name, $mobile, $rehdiId, $active])->insert_id;
    }
    if ($pin !== null) {   // a new PIN also removes the lock
        db_run('UPDATE users SET pin_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?',
            [password_hash($pin, PASSWORD_DEFAULT), $id]);
    }
    if ($pin !== null || !$active) {   // all devices of this user are logged out
        db_run('DELETE FROM user_tokens WHERE user_id = ?', [$id]);
    }
}

// Only a worker who never saved anything. Otherwise switch them off (Active).
if ($action === 'delete_user') {
    $user = db_rows("SELECT id FROM users WHERE id = ? AND role = 'worker'", [$id])[0] ?? null;
    if (!$user) {
        json_response(false, 'Sirf worker delete ho sakta hai');
    }
    if (has_entries('created_by', $id)) {
        json_response(false, 'Is worker ki entries hain, isliye delete nahi ho sakta. Active band kar do.');
    }
    db_run('DELETE FROM users WHERE id = ?', [$id]);   // its logins go too
    json_response(true, 'Delete ho gaya');
}

// True when any entry was saved by this user (column created_by) or belongs to this rehdi (column rehdi_id)
function has_entries(string $column, int $id): bool
{
    $tables = ['sales', 'expenses', 'udhaar', 'udhaar_payments', 'cash_outs'];
    $tables = $column === 'rehdi_id' ? [...$tables, 'customers', 'day_closings'] : $tables;
    foreach ($tables as $table) {
        if (db_rows("SELECT 1 FROM $table WHERE $column = ? LIMIT 1", [$id])) {
            return true;
        }
    }
    // A user can also be the one who closed, verified or edited something
    return $column === 'created_by' && db_rows('SELECT 1 FROM day_closings WHERE closed_by = ? OR verified_by = ? LIMIT 1', [$id, $id]);
}

if ($action === 'unlock_user') {
    db_run('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$id]);
    json_response(true, 'Unlock ho gaya');
}


/* ---------- Rehdis ---------- */

if ($action === 'save_rehdi') {
    $name      = post_required('name', 'Name', 60);
    $location  = mb_substr(post_text('location'), 0, 100);
    $cash      = post_amount('opening_cash', 0);
    $startDate = post_text('start_date');
    if (!is_date($startDate)) {
        json_response(false, 'Start date sahi chuno');
    }

    $conn->begin_transaction();
    if ($id) {
        db_run('UPDATE rehdi SET name = ?, location = ?, opening_cash = ?, start_date = ?, is_active = ? WHERE id = ?',
            [$name, $location, $cash, $startDate, $active, $id]);
        refresh_closings(['id' => $id, 'opening_cash' => $cash], '2000-01-01');   // opening cash changes the first closed day
    } else {
        $id = db_run('INSERT INTO rehdi (name, location, opening_cash, start_date, is_active) VALUES (?, ?, ?, ?, ?)',
            [$name, $location, $cash, $startDate, $active])->insert_id;
    }
    // Mobile and PIN in the rehdi form: the worker of this rehdi can log in with them
    if (post_text('mobile') !== '' || post_text('pin') !== '') {
        save_login(0, $name, $_POST['pin'] ?? '', $id, 1);
    }
    $conn->commit();
    json_response(true, 'Save ho gaya');
}


// Only a rehdi without any entries. Its worker goes with it.
if ($action === 'delete_rehdi') {
    if (count(get_rehdis()) < 2) {
        json_response(false, 'Kam se kam ek rehdi rehni chahiye');
    }
    if (has_entries('rehdi_id', $id)) {
        json_response(false, 'Is rehdi ka hisaab likha hua hai, isliye delete nahi ho sakti. Active band kar do.');
    }
    $conn->begin_transaction();
    foreach (db_rows('SELECT id FROM users WHERE rehdi_id = ?', [$id]) as $worker) {
        if (has_entries('created_by', $worker['id'])) {
            json_response(false, 'Iske worker ki dusri rehdi mein entries hain. Pehle worker ki rehdi badlo.');
        }
        db_run('DELETE FROM users WHERE id = ?', [$worker['id']]);
    }
    db_run('DELETE FROM rehdi WHERE id = ?', [$id]);
    $conn->commit();
    json_response(true, 'Delete ho gaya');
}


/* ---------- Items ---------- */

if ($action === 'save_item') {
    $name     = post_required('name', 'Name', 50);
    $category = post_required('category', 'Category', 50);
    if (db_rows('SELECT id FROM items WHERE name = ? AND id != ?', [$name, $id])) {
        json_response(false, 'Yeh item pehle se hai');
    }
    if ($id) {
        db_run('UPDATE items SET name = ?, category = ? WHERE id = ?', [$name, $category, $id]);
    } else {
        db_run('INSERT INTO items (name, category) VALUES (?, ?)', [$name, $category]);
    }
    json_response(true, 'Save ho gaya');
}

// Only an item that was never used in a kharcha. Otherwise switch it off.
if ($action === 'delete_item') {
    if (db_rows('SELECT 1 FROM expenses WHERE item_id = ? LIMIT 1', [$id])) {
        json_response(false, 'Is item ka kharcha likha hua hai, isliye delete nahi ho sakta. Switch off kar do.');
    }
    db_run('DELETE FROM items WHERE id = ?', [$id]);
    json_response(true, 'Delete ho gaya');
}

if ($action === 'toggle_item') {
    db_run('UPDATE items SET is_active = ? WHERE id = ?', [$active, $id]);
    json_response(true, 'Save ho gaya');
}

json_response(false, 'Galat action', [], 400);
