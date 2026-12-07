<?php
/* Kharche ke items: add, rename, on/off (owner only) */
defined('APP') or exit;

$title = 'Items';
$back  = url('profile');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main class="has-sticky-button">
    <ul class="list">
        <?php foreach (get_items() as $item): ?>
            <li class="row">
                <button type="button" class="row-button" data-open="itemSheet" data-title="Item edit karo" data-fill="<?= e(json_encode($item)) ?>">
                    <span class="row-icon"><?= item_icon($item['category']) ?></span>
                    <span class="row-text"><b><?= e($item['name']) ?></b><small><?= e($item['category']) ?></small></span>
                </button>
                <label class="switch"><input type="checkbox" role="switch" name="is_active" <?= api_attributes('settings.php', ['action' => 'toggle_item', 'id' => $item['id']]) ?> aria-label="<?= e($item['name']) ?> active" <?= $item['is_active'] ? 'checked' : '' ?>></label>
                <?= delete_button('settings.php', 'delete_item', $item['id']) ?>
            </li>
        <?php endforeach ?>
    </ul>
    <div class="sticky-button"><button type="button" class="button" data-open="itemSheet" data-title="Naya item" data-fill="<?= e(json_encode(['id' => '', 'name' => '', 'category' => ''])) ?>"><?= icon('plus') ?> Naya item</button></div>
</main>

<?php modal_start('itemSheet', 'Item'); ?>
    <form data-api="settings.php">
        <input type="hidden" name="action" value="save_item">
        <input type="hidden" name="id">
        <label class="field"><span>Name</span><input type="text" name="name" maxlength="50" required></label>
        <label class="field"><span>Category</span><input type="text" name="category" maxlength="50" required></label>
        <button class="button">Save karo</button>
    </form>
<?php modal_end(); ?>
