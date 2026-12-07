<?php
/* Add or edit a sale. Edit: ?page=sale&id=11 */
defined('APP') or exit;

$date  = entry_date();
$sales = get_sales($date);
$edit  = get_sale((int) ($_GET['id'] ?? 0), $date);
$owing = $edit ? [] : array_filter(get_customers(), fn($customer) => $customer['pending'] > 0);

$title = $edit ? 'Sale edit karo' : 'Sale add karo';
$back  = back_url('home');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main>
    <?php if (!can_edit_day($date)): ?>
        <?= day_closed_note($date) ?>
    <?php else: ?>
    <form data-api="sales.php" data-next="<?= $back ?>">
        <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
        <?= date_chip($date, (bool) $edit) ?>
        <label class="field big-amount"><span>Cash sale</span><?= amount_input('cash_amount', $edit['cash_amount'] ?? null) ?></label>
        <label class="field"><span>Online / Paytm</span><?= amount_input('online_amount', $edit['online_amount'] ?? null) ?></label>
        <?php if ($owing): ?>
            <!-- Tick who paid back. The sale above stays the same, only the udhaar goes down. -->
            <details class="card paid-back">
                <summary>Isme kisi ka udhaar bhi aaya?<?= icon('chevron-down') ?></summary>
                <?php foreach ($owing as $customer): $id = $customer['id']; ?>
                    <label class="switch"><span><?= e($customer['name']) ?> <small class="warning"><?= money($customer['pending']) ?> baaki</small></span><input type="checkbox" role="switch" name="udhaar_<?= $id ?>" value="1"></label>
                    <div class="paid-part" data-show-if="udhaar_<?= $id ?>=1">
                        <?= amount_input("paid_$id", $customer['pending'], 'data-max="' . $customer['pending'] . '" aria-label="Kitna aaya"') ?>
                        <?= segmented("mode_$id", ['cash' => 'Cash', 'online' => 'Paytm'], 'cash') ?>
                    </div>
                <?php endforeach ?>
            </details>
        <?php endif ?>
        <label class="field"><span>Note (optional)</span><input type="text" name="note" maxlength="200" value="<?= e($edit['note'] ?? '') ?>"></label>
        <p class="live-total">Total sale <b data-sale-total>₹0</b></p>
        <button class="button">Save karo</button>
    </form>
    <?php endif ?>

    <h2 class="line-top"><?= day_word($date) ?> ki sale entries</h2>
    <?php if ($sales): ?>
        <ul class="list">
            <?php foreach ($sales as $sale): ?>
                <li class="row">
                    <span class="row-text">
                        <b>Cash <?= money($sale['cash_amount']) ?> · Online <?= money($sale['online_amount']) ?></b>
                        <small><?= who_and_when($sale) ?></small>
                    </span>
                    <?= edit_link('sale', 'sales.php', $sale) ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <?= empty_state('cash', day_word($date) . ' koi sale entry nahi hai') ?>
    <?php endif ?>
</main>
