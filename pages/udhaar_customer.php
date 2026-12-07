<?php
/* One customer: all udhaar and payments. ?page=udhaar_customer&id=2 */
defined('APP') or exit;

$customer = get_customer((int) ($_GET['id'] ?? 0));
$date     = entry_date();
$title    = $customer['name'] ?? 'Customer';
$back     = back_url('udhaar');
require __DIR__ . '/../includes/partials/page_header.php';

if (!$customer) {
    echo empty_state('user', 'Yeh customer nahi mila');
    return;
}
?>
<main>
    <?php if ($customer['phone']): ?>
        <a class="phone-link" href="tel:+91<?= e($customer['phone']) ?>"><?= icon('call') ?> <?= e($customer['phone']) ?></a>
    <?php endif ?>

    <section class="card udhaar-total">
        <span class="muted">Baaki</span>
        <strong class="<?= $customer['pending'] ? 'warning' : 'positive' ?>"><?= money($customer['pending']) ?></strong>
        <small><?= $customer['pending'] ? ($customer['days'] ? $customer['days'] . ' din se' : 'Aaj se') : 'Sab chukta hai' ?></small>
    </section>

    <?php if (!can_edit_day($date)): ?>
        <?= day_closed_note($date) ?>
    <?php else: ?>
    <div class="two-buttons">
        <button type="button" class="button secondary" data-open="moreUdhaar"><?= icon('plus') ?> Aur udhaar</button>
        <button type="button" class="button" data-open="payment" <?= $customer['pending'] ? '' : 'disabled' ?>>Paisa mila</button>
    </div>
    <?php endif ?>

    <h2>Hisaab</h2>
    <ol class="timeline">
        <?php foreach (get_customer_timeline($customer['id']) as $row): ?>
            <li class="<?= $row['type'] ?>">
                <span class="row-text">
                    <?php if ($row['type'] === 'udhaar'): ?>
                        <b>Udhaar diya <?= money($row['amount']) ?></b>
                        <small><?= date_small($row['date']) ?><?= $row['note'] ? ' · ' . e($row['note']) : '' ?></small>
                    <?php else: ?>
                        <b>Paisa mila <?= money($row['amount']) ?></b>
                        <small><?= $row['mode'] === 'cash' ? 'Cash' : 'Paytm' ?>, <?= date_small($row['date']) ?></small>
                    <?php endif ?>
                </span>
                <small><?= e($row['created_by_name']) ?></small>
            </li>
        <?php endforeach ?>
    </ol>
    <?php if (is_owner()): ?>
        <button type="button" class="button danger" data-next="<?= url('udhaar') ?>"
            <?= api_attributes('udhaar.php', ['action' => 'delete_customer', 'customer_id' => $customer['id']],
                $customer['name'] . ' aur uska saara udhaar hisaab delete karna hai? Purane din ka hisaab bhi badal jayega.') ?>>
            <?= icon('trash') ?> Customer delete karo</button>
    <?php endif ?>
</main>

<?php modal_start('payment', 'Paisa mila'); ?>
    <form data-api="udhaar.php">
        <input type="hidden" name="action" value="pay">
        <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
        <label class="field big-amount"><span>Amount</span><?= amount_input('amount', $customer['pending'], 'required data-max="' . $customer['pending'] . '"') ?></label>
        <div class="field"><span>Kaise mila</span><?= segmented('mode', ['cash' => 'Cash', 'online' => 'Paytm'], 'cash') ?></div>
        <?= in_sale_switch() ?>
        <?= date_field($date) ?>
        <button class="button">Save karo</button>
    </form>
<?php modal_end(); ?>

<?php modal_start('moreUdhaar', 'Aur udhaar'); ?>
    <form data-api="udhaar.php">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
        <label class="field big-amount"><span>Amount</span><?= amount_input('amount', null, 'required') ?></label>
        <?= date_field($date) ?>
        <label class="field"><span>Note (optional)</span><input type="text" name="note" maxlength="200"></label>
        <button class="button">Save karo</button>
    </form>
<?php modal_end(); ?>
