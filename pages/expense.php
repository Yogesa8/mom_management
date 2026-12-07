<?php
/* Add or edit kharcha. Edit: ?page=expense&id=35 */
defined('APP') or exit;

$date     = entry_date();
$expenses = get_expenses($date);
$edit     = get_expense((int) ($_GET['id'] ?? 0), $date);
$items    = array_filter(get_items(), fn($item) => $item['is_active'] || $item['id'] === ($edit['item_id'] ?? 0));

$title = $edit ? 'Kharcha edit karo' : 'Kharcha add karo';
$back  = back_url('home');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main>
    <?php if (!can_edit_day($date)): ?>
        <?= day_closed_note($date) ?>
    <?php else: ?>
    <form data-api="expenses.php" data-next="<?= $back ?>">
        <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add_many' ?>">
        <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
        <?= date_chip($date, (bool) $edit) ?>

        <!-- Item picker. Edit: one item. Add: tap several, each gets its own amount below. -->
        <label class="search"><?= icon('search') ?><input type="search" placeholder="Item dhoondo" data-filter="#itemGrid" aria-label="Item dhoondo"></label>
        <div class="item-grid" id="itemGrid">
            <?php foreach ($items as $item): ?>
                <label class="item-chip" data-name="<?= e($item['name'] . ' ' . $item['category']) ?>">
                    <?php if ($edit): ?>
                        <input type="radio" name="item_id" value="<?= $item['id'] ?>" required <?= $edit['item_id'] === $item['id'] ? 'checked' : '' ?>>
                    <?php else: ?>
                        <input type="checkbox" value="<?= $item['id'] ?>" data-pick>
                    <?php endif ?>
                    <?= item_icon($item['category']) ?><b><?= e($item['name']) ?></b><small><?= e($item['category']) ?></small>
                </label>
            <?php endforeach ?>
            <button type="button" class="item-chip new" data-open="newItem"><?= icon('plus') ?><b>Naya item</b></button>
        </div>

        <?php if ($edit): ?>
            <label class="field big-amount"><span>Amount</span><?= amount_input('amount', $edit['amount'], 'required') ?></label>
        <?php else: ?>
            <div class="field picked" data-picked>
                <span>Chune hue item</span>
                <p class="muted" data-picked-empty>Upar se item chuno. Ek se zyada bhi chun sakte ho.</p>
                <ul class="list" data-picked-list></ul>
                <div class="total-row" data-picked-total hidden><b>Total</b><b data-total>₹0</b></div>
            </div>
            <template data-picked-row>
                <li class="picked-row">
                    <b></b><?= amount_input('', null, 'required') ?>
                    <button type="button" class="icon-button" data-unpick><?= icon('close') ?></button>
                </li>
            </template>
        <?php endif ?>
        <div class="field"><span>Kisne diya</span>
            <?= segmented('paid_by', ['worker_cash' => 'Worker ne cash se', 'owner' => 'Owner ne diya'], $edit['paid_by'] ?? 'worker_cash') ?></div>
        <label class="field"><span>Note (optional)</span><input type="text" name="note" maxlength="200" value="<?= e($edit['note'] ?? '') ?>"></label>
        <button class="button"><span>Save karo<span data-save-count></span></span></button>
    </form>
    <?php endif ?>

    <h2 class="line-top"><?= day_word($date) ?> ka kharcha</h2>
    <?php if ($expenses): ?>
        <ul class="list"><?php foreach ($expenses as $expense) echo expense_row($expense, edit_link('expense', 'expenses.php', $expense)); ?></ul>
        <div class="total-row"><b>Total expenses</b><b><?= money(total($expenses, 'amount')) ?></b></div>
    <?php else: ?>
        <?= empty_state('basket', day_word($date) . ' koi kharcha nahi hua') ?>
    <?php endif ?>
</main>

<?php modal_start('newItem', 'Naya item'); ?>
    <form data-api="expenses.php" data-new-item>
        <input type="hidden" name="action" value="add_item">
        <label class="field"><span>Name</span><input type="text" name="name" maxlength="50" required></label>
        <label class="field"><span>Category</span><input type="text" name="category" maxlength="50" placeholder="Jaise: Raw material" required></label>
        <button class="button">Add karo</button>
    </form>
<?php modal_end(); ?>
