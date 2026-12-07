<?php
/*
 * HELPERS: text, money and date formatting, links, and small pieces of HTML
 * that are used on more than one page.
 */
defined('APP') or exit;


/* ---------- Answers from /api ---------- */

// Every API file answers with {"success": true/false, "message": "...", "data": {...}}
function json_response(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => (object) $data], JSON_UNESCAPED_UNICODE);
    exit;
}


/* ---------- Escaping and links ---------- */

// Use on everything that is printed in HTML
function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// url('sale', ['date' => '2026-12-02'])  gives  ?page=sale&date=2026-12-02  (ready to print in HTML)
function url(string $page, array $params = []): string
{
    return e('?' . http_build_query(['page' => $page] + $params));
}

// Where the back arrow and "save" should go. A link can send ?from=day_detail to come back there.
function back_url(string $defaultPage): string
{
    $from = $_GET['from'] ?? '';
    if ($from === 'today') {          // opened from an alert on Home: go back to today's Home
        return url('home');
    }
    $page = in_array($from, ['home', 'history', 'day_detail'], true) ? $from : $defaultPage;
    $keepDate = in_array($page, ['home', 'day_detail'], true) && selected_date() !== get_today();
    return url($page, $keepDate ? ['date' => selected_date()] : []);
}


/* ---------- Money ---------- */

// 125000 gives ₹1,25,000  and  money(300, true) gives ₹300.00
function money(int $amount, bool $withPaise = false): string
{
    $digits = (string) abs($amount);
    $last3  = substr($digits, -3);
    $rest   = substr($digits, 0, -3);
    if ($rest !== '') {
        $rest = preg_replace('/\B(?=(\d{2})+$)/', ',', $rest) . ',';
    }
    return ($amount < 0 ? '−' : '') . '₹' . $rest . $last3 . ($withPaise ? '.00' : '');
}

// "Cash ₹300  Paytm ₹200" under a total. $cash is the cash part, the rest is Paytm.
function money_split(int $total, int $cash): string
{
    return '<span class="split"><span>Cash <b>' . money($cash) . '</b></span><span>Paytm <b>' . money($total - $cash) . '</b></span></span>';
}

// Same, but with a + in front of positive amounts
function money_signed(int $amount): string
{
    return ($amount > 0 ? '+' : '') . money($amount);
}

// CSS class: green for plus, red for minus
function money_class(int $amount): string
{
    return $amount > 0 ? 'positive' : ($amount < 0 ? 'negative' : '');
}


/* ---------- Dates ---------- */

function date_long(string $date): string   // Wednesday, 2 December
{
    return date('l, j F', strtotime($date));
}

function date_full(string $date): string   // 2 Dec 2026
{
    return date('j M Y', strtotime($date));
}

function date_row(string $date): string    // Wed, 2 Dec
{
    return date('D, j M', strtotime($date));
}

function date_small(string $date): string  // 2 Dec
{
    return date('j M', strtotime($date));
}

function time_small(string $dateTime): string  // 2:10 PM
{
    return date('g:i A', strtotime($dateTime));
}

// "Aaj" for today, "2 Dec" for other days
function day_word(string $date): string
{
    return $date === get_today() ? 'Aaj' : date_small($date);
}

function is_date(mixed $text): bool
{
    $date = is_string($text) ? DateTime::createFromFormat('!Y-m-d', $text) : false;
    return $date && $date->format('Y-m-d') === $text;
}

// Date from ?date=. Wrong or future dates become today.
function selected_date(): string
{
    $date = $_GET['date'] ?? '';
    return is_date($date) && $date <= get_today() ? $date : get_today();
}

// Date for Add sale / Expense. A closed day falls back to today for the worker.
function entry_date(): string
{
    return can_edit_day(selected_date()) ? selected_date() : get_today();
}

// Month from ?month=2026-12. Wrong or future months become the current month.
function selected_month(): string
{
    $month = $_GET['month'] ?? '';
    $now   = substr(get_today(), 0, 7);
    return is_string($month) && is_date("$month-01") && $month <= $now ? $month : $now;
}


/* ---------- Icons ---------- */

// Puts an SVG file from assets/icons inside the page, so CSS can colour it
function icon(string $name): string
{
    static $cache = [];
    return $cache[$name] ??= trim(file_get_contents(__DIR__ . "/../assets/icons/$name.svg"));
}

// Icon for an expense item, chosen by its category
function item_icon(string $category): string
{
    return icon([
        'Daily vegetables' => 'basket',
        'Raw material'     => 'bag',
        'Cooking oil'      => 'drop',
        'Gas refill'       => 'flame',
        'Bakery'           => 'burger',
        'Packing'          => 'package',
        'Kiraya'           => 'store',
    ][$category] ?? 'dots');
}


/* ---------- Small HTML pieces ---------- */

// Friendly message for an empty list
function empty_state(string $icon, string $text): string
{
    return '<div class="empty">' . icon($icon) . '<p>' . e($text) . '</p></div>';
}

// Open / Closed / Verified chip
function status_chip(string $status): string
{
    return '<span class="chip chip-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

// Two or more choices in one bar, only one can be selected
function segmented(string $name, array $options, string $selected): string
{
    $html = '<div class="segmented">';
    foreach ($options as $value => $label) {
        $checked = $value === $selected ? ' checked' : '';
        $html .= '<label><input type="radio" name="' . e($name) . '" value="' . e($value) . '"' . $checked . '>'
               . '<span>' . e($label) . '</span></label>';
    }
    return $html . '</div>';
}

// Number input with ₹ in front. $extra is for more HTML attributes, like required.
function amount_input(string $name, ?int $value = null, string $extra = ''): string
{
    return '<span class="amount-input"><span>₹</span><input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="7"'
         . ' autocomplete="off" placeholder="0" name="' . e($name) . '" value="' . e($value) . '" ' . $extra . '></span>';
}

// For udhaar money: is it already part of the sale?
function in_sale_switch(): string
{
    return '<label class="switch"><span>Yeh paisa sale mein juda hua hai</span><input type="checkbox" role="switch" name="in_sale" value="1" checked></label>';
}

// 4-digit PIN shown as 4 boxes. It is one real input, so the form sends a single "pin" value.
function pin_input(string $id, bool $isRequired = true): string
{
    return '<div class="pin"><div class="pin-field">'
         . '<input type="password" id="' . e($id) . '" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"'
         . ' autocomplete="off" title="4 number ka PIN"' . ($isRequired ? ' required' : '') . '>'
         . '<span class="pin-boxes" aria-hidden="true"><i></i><i></i><i></i><i></i></span></div>'
         . '<button type="button" class="icon-button" data-pin-toggle aria-label="PIN dikhao ya chhupao">' . icon('eye') . '</button></div>';
}

// Attributes for a button that sends something to /api when tapped
function api_attributes(string $api, array $values, string $question = ''): string
{
    return 'data-api="' . e($api) . '" data-send="' . e(json_encode($values)) . '"' . ($question ? ' data-confirm="' . e($question) . '"' : '');
}

// Delete icon, owner only. Asks before deleting.
function delete_button(string $api, string $action, int $id): string
{
    if (!is_owner()) {
        return '';
    }
    return '<button type="button" class="icon-button" aria-label="Delete karo" '
         . api_attributes($api, ['action' => $action, 'id' => $id], 'Yeh entry delete karni hai?') . '>' . icon('trash') . '</button>';
}

// Edit + delete icons where editing happens on another page. edit_link('sale', 'sales.php', $row)
function edit_link(string $page, string $api, array $row, array $params = []): string
{
    if (!can_edit_day($row['date'])) {
        return '';
    }
    $link = url($page, ['id' => $row['id'], 'date' => $row['date']] + $params);
    return '<span class="row-actions"><a class="icon-button" aria-label="Edit karo" href="' . $link . '">' . icon('edit') . '</a>'
         . delete_button($api, 'delete', $row['id']) . '</span>';
}

// Edit + delete icons where editing happens in a bottom sheet. $row fills the sheet's fields.
// $kind is udhaar, payment or cash_out: the API actions are edit_$kind and delete_$kind.
function edit_sheet(string $sheetId, string $api, string $kind, array $row): string
{
    if (!can_edit_day($row['date'])) {
        return '';
    }
    $fill = json_encode(['action' => "edit_$kind"] + $row);
    return '<span class="row-actions"><button type="button" class="icon-button" aria-label="Edit karo" data-open="' . e($sheetId) . '"'
         . ' data-fill="' . e($fill) . '">' . icon('edit') . '</button>' . delete_button($api, "delete_$kind", $row['id']) . '</span>';
}

// Shown in place of a form when the worker cannot add anything because the day is closed
function day_closed_note(string $date): string
{
    return '<div class="card day-closed">' . icon('lock') . '<span><b>' . day_word($date) . ' ka din close ho gaya hai</b>'
         . '<small>Kuch badalna ho to owner se reopen karwao.</small></span></div>';
}

// "Ramesh · 2:10 PM"
function who_and_when(array $row): string
{
    return e($row['created_by_name'] . ' · ' . time_small($row['created_at']));
}

// One kharcha row: icon, item name, category, who paid, amount.
// $showWho shows "Ramesh · 2:10 PM" in place of the category.
function expense_row(array $expense, string $actions = '', bool $showWho = false): string
{
    $tag = '<span class="tag">' . ($expense['paid_by'] === 'owner' ? 'Owner' : 'Worker') . '</span>';
    return '<li class="row"><span class="row-icon">' . item_icon($expense['category']) . '</span>'
         . '<span class="row-text"><b>' . e($expense['item_name']) . ($actions ? ' ' . $tag : '') . '</b>'
         . '<small>' . ($showWho ? who_and_when($expense) : e($expense['category'])) . '</small></span>'
         . ($actions ? '' : $tag)
         . '<b class="row-amount expense">' . money($expense['amount']) . '</b>' . $actions . '</li>';
}

// Month selector: ‹ December 2026 ›
function month_nav(string $page, string $month): string
{
    $move  = fn(string $step) => url($page, ['month' => date('Y-m', strtotime("$month-01 $step month"))]);
    $next  = $month < substr(get_today(), 0, 7)
           ? '<a class="icon-button" href="' . $move('+1') . '" aria-label="Agla mahina">' . icon('chevron-right') . '</a>'
           : '<span class="icon-button disabled">' . icon('chevron-right') . '</span>';
    return '<div class="date-nav"><a class="icon-button" href="' . $move('-1') . '" aria-label="Pichla mahina">' . icon('chevron-left') . '</a>'
         . '<span class="date-nav-middle">' . icon('calendar') . ' ' . date('F Y', strtotime("$month-01")) . '</span>' . $next . '</div>';
}

// Today is sent empty, so the server decides the date when the form is saved (the day changes at 4 AM)
function hidden_date(string $date): string
{
    return '<input type="hidden" name="date" value="' . ($date === get_today() ? '' : $date) . '">';
}

// Date on the sale / expense forms. Owner can tap to change it, worker cannot. It stays fixed while editing.
function date_chip(string $date, bool $isFixed = false): string
{
    $label = ($date === get_today() ? 'Aaj, ' : '') . date_small($date);
    if ($isFixed || !is_owner()) {
        return '<span class="date-chip">' . icon('calendar') . $label . hidden_date($date) . '</span>';
    }
    return '<label class="date-chip">' . icon('calendar') . $label . icon('chevron-down')
         . '<input type="date" name="date" data-go-param="date" value="' . $date . '" max="' . get_today() . '" aria-label="Date badlo"></label>';
}

// Date inside a bottom sheet. Owner can pick any past date, worker cannot.
function date_field(string $date): string
{
    if (!is_owner()) {
        return hidden_date($date);
    }
    return '<label class="field"><span>Date</span><input type="date" name="date" value="' . $date . '" max="' . get_today() . '" required></label>';
}
