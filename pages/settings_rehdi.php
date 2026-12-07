<?php
/* Rehdis: add and edit (owner only) */
defined('APP') or exit;

$title = 'Rehdi';
$back  = url('profile');
require __DIR__ . '/../includes/partials/page_header.php';

// rehdi id => its worker
$workers  = array_column(array_filter(get_users(), fn($user) => $user['role'] === 'worker' && $user['is_active']), null, 'rehdi_id');
$newRehdi = ['id' => '', 'has_worker' => 0, 'can_delete' => 0, 'name' => '', 'location' => '', 'opening_cash' => 0, 'start_date' => get_today(), 'is_active' => 1];
?>
<main class="has-sticky-button">
    <?php foreach (get_rehdis() as $rehdi): ?>
        <button type="button" class="card link-card" data-open="rehdiSheet" data-title="Rehdi edit karo" data-fill="<?= e(json_encode($rehdi + ['has_worker' => (int) isset($workers[$rehdi['id']]), 'can_delete' => 1])) ?>">
            <span class="row-icon"><?= icon('store') ?></span>
            <span class="row-text"><b><?= e($rehdi['name']) ?></b><small><?= e($rehdi['location']) ?></small>
                <small>Worker: <?= isset($workers[$rehdi['id']]) ? e($workers[$rehdi['id']]['mobile']) : 'nahi hai' ?></small>
                <small>Opening cash <?= money($rehdi['opening_cash']) ?>, <?= date_full($rehdi['start_date']) ?> se</small></span>
            <small class="<?= $rehdi['is_active'] ? 'positive' : 'muted' ?>"><?= $rehdi['is_active'] ? 'Active' : 'Inactive' ?></small>
        </button>
    <?php endforeach ?>
    <div class="sticky-button"><button type="button" class="button" data-open="rehdiSheet" data-title="Nayi rehdi" data-fill="<?= e(json_encode($newRehdi)) ?>"><?= icon('plus') ?> Nayi rehdi</button></div>
</main>

<?php modal_start('rehdiSheet', 'Rehdi'); ?>
    <form data-api="settings.php">
        <input type="hidden" name="action" value="save_rehdi">
        <input type="hidden" name="id"><input type="hidden" name="has_worker"><input type="hidden" name="can_delete">
        <label class="field"><span>Name</span><input type="text" name="name" maxlength="60" required></label>
        <label class="field"><span>Location</span><input type="text" name="location" maxlength="100"></label>
        <label class="field"><span>Opening cash</span><?= amount_input('opening_cash', null, 'required') ?></label>
        <label class="field"><span>Start date</span><input type="date" name="start_date" required></label>
        <!-- Worker's login. Once made, it is changed in Users. -->
        <div class="worker-login" data-show-if="has_worker=0">
            <label class="field"><span>Worker ka mobile (agar worker bhi app chalayega)</span><span class="amount-input"><span>+91</span><input type="tel" inputmode="numeric" name="mobile" pattern="[0-9]{10}" maxlength="10" title="10 number ka mobile"></span></label>
            <div class="field"><label for="workerPin">Worker ka 4-digit PIN</label><?= pin_input('workerPin', false) ?></div>
        </div>
        <a class="text-link" data-show-if="has_worker=1" href="<?= url('settings_users') ?>">Worker ka mobile ya PIN badlo</a>
        <label class="switch"><span>Active</span><input type="checkbox" role="switch" name="is_active" value="1"></label>
        <button class="button">Save karo</button>
        <button type="button" class="button danger" data-show-if="can_delete=1" <?= api_attributes('settings.php', ['action' => 'delete_rehdi'], 'Yeh rehdi delete karni hai? Iska worker bhi hat jayega.') ?>><?= icon('trash') ?> Rehdi delete karo</button>
    </form>
<?php modal_end(); ?>
