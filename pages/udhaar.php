<?php
/* Udhaar khata: who owes how much */
defined('APP') or exit;

$date      = entry_date();   // today, or the day this page was opened from
$onDate    = $date === get_today() ? [] : ['date' => $date];
$customers = get_customers();
$total     = get_udhaar_total();

$title = 'Udhaar khata';
$back  = back_url('home');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main class="has-sticky-button">
    <section class="card udhaar-total">
        <span class="muted">Kul udhaar baaki</span>
        <strong class="warning"><?= money($total['amount']) ?></strong>
        <small><?= $total['people'] ?> log</small>
    </section>

    <?php if ($customers): ?>
        <label class="search"><?= icon('search') ?><input type="search" placeholder="Naam ya phone dhoondo" data-filter="#customerList" aria-label="Customer dhoondo"></label>
        <ul class="list" id="customerList">
            <?php foreach ($customers as $customer): ?>
                <li data-name="<?= e($customer['name'] . ' ' . $customer['phone']) ?>">
                    <a class="row" href="<?= url('udhaar_customer', ['id' => $customer['id']] + $onDate) ?>">
                        <span class="avatar"><?= e(mb_substr($customer['name'], 0, 1)) ?></span>
                        <span class="row-text"><b><?= e($customer['name']) ?></b><?php if ($customer['phone']): ?><small><?= e($customer['phone']) ?></small><?php endif ?></span>
                        <?php if ($customer['pending']): ?>
                            <span class="row-end"><b class="warning"><?= money($customer['pending']) ?></b><small><?= $customer['days'] ? $customer['days'] . ' din se' : 'Aaj se' ?></small></span>
                        <?php else: ?>
                            <span class="chip chip-verified">Chukta</span>
                        <?php endif ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <?= empty_state('book', 'Kisi ka udhaar nahi hai') ?>
    <?php endif ?>

    <?php if (can_edit_day($date)): ?>
        <div class="sticky-button"><button type="button" class="button" data-open="newUdhaar"><?= icon('plus') ?> Naya udhaar</button></div>
    <?php else: ?>
        <?= day_closed_note($date) ?>
    <?php endif ?>
</main>

<?php modal_start('newUdhaar', 'Naya udhaar'); ?>
    <form data-api="udhaar.php">
        <input type="hidden" name="action" value="add">
        <label class="search"><?= icon('search') ?><input type="search" placeholder="Customer dhoondo" data-filter="#customerPicker" aria-label="Customer dhoondo"></label>
        <div class="picker" id="customerPicker">
            <?php foreach ($customers as $customer): ?>
                <label data-name="<?= e($customer['name'] . ' ' . $customer['phone']) ?>">
                    <input type="radio" name="customer_id" value="<?= $customer['id'] ?>" required><span><?= e($customer['name']) ?></span></label>
            <?php endforeach ?>
            <label><input type="radio" name="customer_id" value="new" required><span>+ Naya customer</span></label>
        </div>
        <div class="new-customer" data-show-if="customer_id=new">
            <label class="field"><span>Name</span><input type="text" name="name" maxlength="60" required></label>
            <label class="field"><span>Phone (optional)</span><input type="tel" inputmode="numeric" name="phone" pattern="[0-9]{10}" maxlength="10" title="10 number ka mobile"></label>
        </div>
        <label class="field"><span>Amount</span><?= amount_input('amount', null, 'required') ?></label>
        <?= date_field($date) ?>
        <label class="field"><span>Note (optional)</span><input type="text" name="note" maxlength="200"></label>
        <button class="button">Save karo</button>
    </form>
<?php modal_end(); ?>
