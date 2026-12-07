<?php
/*
 * Modals. They open from the bottom on a phone (bottom sheet).
 *
 *   modal_start('newItem', 'Naya item');   ...your form...   modal_end();
 *   <button data-open="newItem">           opens it
 */
defined('APP') or exit;

// $canClose = false hides the X: the person must pick a button
function modal_start(string $id, string $title, bool $canClose = true, string $extra = ''): void
{
    echo '<dialog class="sheet" id="' . e($id) . '" aria-labelledby="' . e($id) . 'Title" ' . ($canClose ? '' : 'data-locked ') . $extra . '>';
    // The title gets the focus, so the phone keyboard does not open until a field is tapped
    echo '<div class="sheet-head"><h2 tabindex="-1" autofocus id="' . e($id) . 'Title">' . e($title) . '</h2>';
    if ($canClose) {
        echo '<button type="button" class="icon-button" data-close aria-label="Band karo">' . icon('close') . '</button>';
    }
    echo '</div>';
}

function modal_end(): void
{
    echo '</dialog>';
}

// One shared confirm box. Any button with data-confirm="question" uses it.
function confirm_modal(): void
{
    modal_start('confirmBox', 'Confirm karo', false);
    echo '<p class="confirm-text" id="confirmText"></p>'
       . '<div class="two-buttons"><button type="button" class="button secondary" data-close>Nahi</button>'
       . '<button type="button" class="button" id="confirmYes">Haan</button></div>';
    modal_end();
}

// "Cash nikala" sheet, used on Close day and Day detail. Adds or edits, depending on data-fill.
function cash_out_modal(): void
{
    modal_start('cashOutSheet', 'Cash nikala');
    echo '<form data-api="close_day.php"><input type="hidden" name="action"><input type="hidden" name="id"><input type="hidden" name="date">'
       . '<label class="field big-amount"><span>Amount</span>' . amount_input('amount', null, 'required') . '</label>'
       . '<div class="field"><span>Kisne liya</span>' . segmented('type', ['given_to_owner' => 'Owner ko diya', 'taken_by_worker' => 'Worker ne liya'], 'given_to_owner') . '</div>'
       . '<label class="field"><span>Note (optional)</span><input type="text" name="note" maxlength="200"></label>'
       . '<button class="button">Save karo</button></form>';
    modal_end();
}

// "+ Add" link that opens the sheet above, empty
function add_cash_out_link(string $date): string
{
    $fill = json_encode(['action' => 'add_cash_out', 'id' => '', 'date' => $date]);
    return '<button type="button" class="text-link" data-open="cashOutSheet" data-fill="' . e($fill) . '">+ Add</button>';
}

// "Phone mein app add karo": puts the app's icon on the phone
function install_button(): void
{
    echo '<button type="button" class="button secondary install" data-install>' . icon('phone') . ' Phone mein app add karo</button>';
}

// Its sheet, also shown as a popup. One button when the browser can add the app itself, otherwise the steps.
function install_modal(): void
{
    modal_start('installSheet', 'Phone mein app add karo');
    echo '<p class="muted">Phone par icon aa jayega. Phir app seedha wahin se khulega.</p>'
       . '<button type="button" class="button" data-install hidden>Add karo</button>'
       . '<ul class="steps"><li class="android">Chrome mein upar ⋮ dabao, phir <b>Add to Home screen</b> chuno.</li>'
       . '<li class="iphone">Safari mein Share dabao, phir <b>Add to Home Screen</b> chuno.</li>'
       . '<li>Link WhatsApp ke andar khula hai? Pehle use <span class="android">Chrome</span><span class="iphone">Safari</span> mein kholo.</li></ul>';
    modal_end();
}
