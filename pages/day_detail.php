<?php
/* Everything that happened on one day. ?page=day_detail&date=2026-12-02 */
defined('APP') or exit;

$date     = selected_date();
$day      = get_day_summary($date);
$closing  = get_closing($date);
$canEdit  = can_edit_day($date);
$sales    = get_sales($date);
$expenses = get_expenses($date);
$udhaar   = get_udhaar_given($date);
$payments = get_udhaar_payments($date);
$cashOuts = get_cash_outs($date);
$here     = ['date' => $date, 'from' => 'day_detail'];   // so other pages come back here

$title = date_full($date);
// Back to where this day was opened from (not to itself)
$back = ($_GET['from'] ?? '') === 'day_detail' ? url('history') : back_url('history');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main>
    <?php require __DIR__ . '/../includes/partials/date_nav.php'; ?>

    <section class="card closed-card">
        <div class="section-head"><span>Status</span><?= status_chip($day['status']) ?></div>
        <?php if ($closing): ?>
            <div class="three">
                <div><small>Expected</small><b><?= money($day['expected_cash']) ?></b></div>
                <div><small>Actual</small><b><?= money($day['actual_cash']) ?></b></div>
                <div><small>Difference</small><b class="<?= money_class($day['difference']) ?>"><?= money_signed($day['difference']) ?></b></div>
            </div>
        <?php else: ?>
            <p class="muted">Worker ke paas hona chahiye <b><?= money($day['expected_cash']) ?></b></p>
        <?php endif ?>
    </section>

    <div class="stats">
        <div class="card stat"><small>Cash sale</small><b class="income"><?= money($day['cash_sale']) ?></b></div>
        <div class="card stat"><small>Online</small><b class="income"><?= money($day['online_sale']) ?></b></div>
        <div class="card stat"><small>Kharcha</small><b class="expense"><?= money($day['expense_total']) ?></b></div>
        <div class="card stat"><small>Bachat</small><b class="<?= money_class($day['bachat']) ?>"><?= money($day['bachat']) ?></b></div>
    </div>

    <section class="card list-card">
        <div class="section-head"><h2>Sales</h2><?php if ($canEdit): ?><a class="text-link" href="<?= url('sale', $here) ?>">+ Add</a><?php endif ?></div>
        <ul class="list">
            <?php foreach ($sales as $row): ?>
                <li class="row">
                    <span class="row-text"><b>Cash <?= money($row['cash_amount']) ?> · Online <?= money($row['online_amount']) ?></b>
                        <small><?= who_and_when($row) ?></small><?php if ($row['note']): ?><small><?= e($row['note']) ?></small><?php endif ?></span>
                    <?= edit_link('sale', 'sales.php', $row, ['from' => 'day_detail']) ?>
                </li>
            <?php endforeach ?>
        </ul>
        <?php if (!$sales): ?><p class="none">Koi sale nahi hui</p><?php endif ?>
    </section>

    <section class="card list-card">
        <div class="section-head"><h2>Kharcha</h2><?php if ($canEdit): ?><a class="text-link" href="<?= url('expense', $here) ?>">+ Add</a><?php endif ?></div>
        <ul class="list">
            <?php foreach ($expenses as $row) echo expense_row($row, edit_link('expense', 'expenses.php', $row, ['from' => 'day_detail']), true); ?>
        </ul>
        <?php if (!$expenses): ?><p class="none">Koi kharcha nahi hua</p><?php endif ?>
    </section>

    <section class="card list-card">
        <div class="section-head"><h2>Udhaar diya</h2><?php if ($canEdit): ?><a class="text-link" href="<?= url('udhaar', $here) ?>">+ Add</a><?php endif ?></div>
        <ul class="list">
            <?php foreach ($udhaar as $row): ?>
                <li class="row"><span class="row-text"><b><?= e($row['customer_name']) ?></b><small><?= who_and_when($row) ?></small></span>
                    <b class="row-amount warning"><?= money($row['amount']) ?></b><?= edit_sheet('editUdhaar', 'udhaar.php', 'udhaar', $row) ?></li>
            <?php endforeach ?>
        </ul>
        <?php if (!$udhaar): ?><p class="none">Kisi ko udhaar nahi diya</p><?php endif ?>
    </section>

    <section class="card list-card">
        <h2>Udhaar wapas mila</h2>
        <ul class="list">
            <?php foreach ($payments as $row): ?>
                <li class="row"><span class="row-text"><b><?= e($row['customer_name']) ?> · <?= $row['mode'] === 'cash' ? 'Cash' : 'Paytm' ?></b><small><?= who_and_when($row) ?></small><?php if ($row['in_sale']): ?><small>Sale mein juda hua hai</small><?php endif ?></span>
                    <b class="row-amount positive"><?= money($row['amount']) ?></b><?= edit_sheet('editPayment', 'udhaar.php', 'payment', $row) ?></li>
            <?php endforeach ?>
        </ul>
        <?php if (!$payments): ?><p class="none">Koi udhaar wapas nahi aaya</p><?php endif ?>
    </section>

    <section class="card list-card">
        <div class="section-head"><h2>Cash nikala</h2><?= $canEdit ? add_cash_out_link($date) : '' ?></div>
        <ul class="list">
            <?php foreach ($cashOuts as $row): ?>
                <li class="row"><span class="row-text"><b><?= $row['type'] === 'given_to_owner' ? 'Owner ko diya' : 'Worker ne liya' ?></b><small><?= who_and_when($row) ?></small><?php if ($row['note']): ?><small><?= e($row['note']) ?></small><?php endif ?></span>
                    <b class="row-amount"><?= money($row['amount']) ?></b><?= edit_sheet('cashOutSheet', 'close_day.php', 'cash_out', $row) ?></li>
            <?php endforeach ?>
        </ul>
        <?php if (!$cashOuts): ?><p class="none">Cash nahi nikala</p><?php endif ?>
    </section>

    <section class="card list-card">
        <h2>Closing</h2>
        <?php if ($closing): ?>
            <p class="muted">Close kiya: <?= e($closing['closed_by_name']) ?>, <?= time_small($closing['closed_at']) ?></p>
            <?php if ($closing['verified_by']): ?><p class="verified-badge"><?= icon('check') ?> Verified by <?= e($closing['verified_by_name']) ?></p><?php endif ?>
            <?php if ($closing['owner_note']): ?><p class="muted">Note: <?= e($closing['owner_note']) ?></p><?php endif ?>
        <?php else: ?>
            <p class="none">Din abhi close nahi hua</p>
        <?php endif ?>
    </section>

    <!-- Buttons depend on the day status and on who is looking -->
    <?php if (!$closing): ?>
        <a class="button" href="<?= url('close_day', $here) ?>">Din close karo</a>
    <?php elseif (is_owner()): ?>
        <div class="two-buttons">
            <button type="button" class="button secondary" <?= api_attributes('close_day.php', ['action' => 'reopen', 'date' => $date], 'Din wapas khol dein? Worker phir se edit kar payega.') ?>><?= icon('refresh') ?> Reopen</button>
            <?php if (!$closing['verified_by']): ?><button type="button" class="button" data-open="verifyDay">Verify</button><?php endif ?>
        </div>
    <?php endif ?>

    <?php if (is_owner()): ?>
        <button type="button" class="button danger" data-next="<?= url('history', ['month' => substr($date, 0, 7)]) ?>"
            <?= api_attributes('close_day.php', ['action' => 'delete_day', 'date' => $date],
                date_small($date) . ' ka saara hisaab delete karna hai? Sale, kharcha, udhaar, cash nikala aur closing sab hat jayega. Is din diye udhaar ke baad mein aaye payment bhi hat jayenge.') ?>>
            <?= icon('trash') ?> Is din ka sab delete karo</button>
    <?php endif ?>
</main>

<?php if ($canEdit): ?>
    <?php modal_start('editUdhaar', 'Udhaar edit karo'); ?>
        <form data-api="udhaar.php"><input type="hidden" name="action"><input type="hidden" name="id">
            <label class="field big-amount"><span>Amount</span><?= amount_input('amount', null, 'required') ?></label>
            <label class="field"><span>Note (optional)</span><input type="text" name="note" maxlength="200"></label>
            <button class="button">Save karo</button></form>
    <?php modal_end(); ?>

    <?php modal_start('editPayment', 'Payment edit karo'); ?>
        <form data-api="udhaar.php"><input type="hidden" name="action"><input type="hidden" name="id">
            <label class="field big-amount"><span>Amount</span><?= amount_input('amount', null, 'required') ?></label>
            <div class="field"><span>Kaise mila</span><?= segmented('mode', ['cash' => 'Cash', 'online' => 'Paytm'], 'cash') ?></div>
            <?= in_sale_switch() ?>
            <button class="button">Save karo</button></form>
    <?php modal_end(); ?>

    <?php cash_out_modal(); ?>
<?php endif ?>

<?php if (is_owner() && $day['status'] === 'closed'): ?>
    <?php modal_start('verifyDay', 'Verify karo'); ?>
        <form data-api="close_day.php"><input type="hidden" name="action" value="verify"><input type="hidden" name="date" value="<?= $date ?>">
            <p class="muted">Cash difference <b class="<?= money_class($day['difference']) ?>"><?= money_signed($day['difference']) ?></b></p>
            <label class="field"><span>Note (optional)</span><input type="text" name="owner_note" maxlength="200"></label>
            <button class="button">Verify karo</button></form>
    <?php modal_end(); ?>
<?php endif ?>
