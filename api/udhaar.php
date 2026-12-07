<?php
/* Udhaar: new udhaar, new customer, payments, edit and delete */
define('APP', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/save.php';
api_start();

$action  = post_text('action');
$userId  = get_logged_in_user()['id'];
$rehdiId = start_saving();

// New udhaar, for an old customer or a new one
if ($action === 'add') {
    stop_if_saved('udhaar');
    $date   = post_date();
    $amount = post_amount('amount');

    if (post_text('customer_id') === 'new') {
        $name  = post_required('name', 'Name', 60);
        $phone = post_text('phone');
        if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
            json_response(false, 'Phone 10 number ka hona chahiye');
        }
        $customerId = db_run('INSERT INTO customers (rehdi_id, name, phone) VALUES (?, ?, ?)', [$rehdiId, $name, $phone ?: null])->insert_id;
    } else {
        $customerId = find_customer($rehdiId);
    }
    db_run('INSERT INTO udhaar (rehdi_id, customer_id, date, amount, note, created_by, client_ref) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$rehdiId, $customerId, $date, $amount, post_note(), $userId, post_client_ref()]);
    finish_saving($date);
}

// "Paisa mila"
if ($action === 'pay') {
    stop_if_saved('udhaar_payments');
    $date   = post_date();
    $amount = post_amount('amount');
    $mode   = post_choice('mode', ['cash', 'online']);
    save_payment(find_customer($rehdiId), $amount, $mode, post_in_sale(), $date, post_client_ref());
    finish_saving($date);
}

if ($action === 'edit_udhaar') {
    $udhaar = find_entry('udhaar');
    $amount = post_amount('amount');
    $paid   = paid_amount($udhaar['id']);
    if ($amount < $paid) {
        json_response(false, money($paid) . ' wapas mil chuka hai, isse kam nahi ho sakta');
    }
    db_run('UPDATE udhaar SET amount = ?, note = ?, updated_by = ? WHERE id = ?', [$amount, post_note(), $userId, $udhaar['id']]);
    finish_saving($udhaar['date']);
}

if ($action === 'edit_payment') {
    $payment = find_entry('udhaar_payments');
    $amount  = post_amount('amount');
    $mode    = post_choice('mode', ['cash', 'online']);
    $udhaar  = db_rows('SELECT amount FROM udhaar WHERE id = ?', [$payment['udhaar_id']])[0];
    $maximum = udhaar_pending($udhaar['amount'], paid_amount($payment['udhaar_id']) - $payment['amount']);
    if ($amount > $maximum) {
        json_response(false, 'Zyada se zyada ' . money($maximum) . ' ho sakta hai');
    }
    db_run('UPDATE udhaar_payments SET amount = ?, mode = ?, in_sale = ?, updated_by = ? WHERE id = ?', [$amount, $mode, post_in_sale(), $userId, $payment['id']]);
    finish_saving($payment['date']);
}

if ($action === 'delete_udhaar') {
    check_owner();
    $udhaar = find_entry('udhaar');
    if (paid_amount($udhaar['id']) > 0) {
        json_response(false, 'Iska paisa mil chuka hai. Pehle payment delete karo.');
    }
    db_run('DELETE FROM udhaar WHERE id = ?', [$udhaar['id']]);
    finish_saving($udhaar['date'], 'Delete ho gaya');
}

if ($action === 'delete_payment') {
    check_owner();
    $payment = find_entry('udhaar_payments');
    db_run('DELETE FROM udhaar_payments WHERE id = ?', [$payment['id']]);
    finish_saving($payment['date'], 'Delete ho gaya');
}

// A customer with all their udhaar and payments. Owner only.
if ($action === 'delete_customer') {
    check_owner();
    $customerId = find_customer($rehdiId);
    $firstDate  = db_rows('SELECT MIN(date) AS date FROM udhaar WHERE customer_id = ?', [$customerId])[0]['date'] ?? get_today();
    db_run('DELETE p FROM udhaar_payments p JOIN udhaar d ON d.id = p.udhaar_id WHERE d.customer_id = ?', [$customerId]);
    db_run('DELETE FROM udhaar WHERE customer_id = ?', [$customerId]);
    db_run('DELETE FROM customers WHERE id = ?', [$customerId]);
    finish_saving($firstDate, 'Customer delete ho gaya');   // payments of old days changed their hisaab
}

json_response(false, 'Galat action', [], 400);


// Id of the chosen customer. Must belong to this rehdi.
function find_customer(int $rehdiId): int
{
    $customer = db_rows('SELECT id FROM customers WHERE id = ? AND rehdi_id = ?', [post_id('customer_id'), $rehdiId])[0] ?? null;
    if (!$customer) {
        json_response(false, 'Customer chuno');
    }
    return $customer['id'];
}

// Switch "Yeh paisa sale mein juda hua hai"
function post_in_sale(): int
{
    return post_text('in_sale') === '1' ? 1 : 0;
}

// How much of one udhaar has come back
function paid_amount(int $udhaarId): int
{
    return total(db_rows('SELECT amount FROM udhaar_payments WHERE udhaar_id = ?', [$udhaarId]), 'amount');
}
