<?php
/* Users: change name, mobile and PIN, unlock (owner only). New workers are added with their rehdi. */
defined('APP') or exit;

$title = 'Users';
$back  = url('profile');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main>
    <?php foreach (get_users() as $user): ?>
        <?php [$status, $class] = $user['is_locked'] ? ['Locked', 'warning'] : ($user['is_active'] ? ['Active', 'positive'] : ['Inactive', 'muted']); ?>
        <button type="button" class="card link-card" data-open="userSheet" data-title="User edit karo" data-fill="<?= e(json_encode(['change_pin' => 0] + $user)) ?>">
            <span class="avatar"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
            <span class="row-text"><b><?= e($user['name']) ?> <span class="tag"><?= ucfirst($user['role']) ?></span></b>
                <small><?= e($user['mobile']) ?> · <?= e($user['rehdi_name']) ?></small></span>
            <small class="<?= $class ?>"><?= $status ?></small>
        </button>
    <?php endforeach ?>
</main>

<?php modal_start('userSheet', 'User'); ?>
    <form data-api="settings.php">
        <input type="hidden" name="action" value="save_user">
        <input type="hidden" name="id"><input type="hidden" name="is_locked"><input type="hidden" name="change_pin"><input type="hidden" name="role">
        <div class="locked-note" data-show-if="is_locked=1">
            <span><?= icon('lock') ?> Galat PIN ki wajah se lock hai</span>
            <button type="button" class="text-link" <?= api_attributes('settings.php', ['action' => 'unlock_user']) ?>>Unlock karo</button>
        </div>
        <label class="field"><span>Name</span><input type="text" name="name" maxlength="60" required></label>
        <label class="field"><span>Mobile</span><span class="amount-input"><span>+91</span><input type="tel" inputmode="numeric" name="mobile" pattern="[0-9]{10}" maxlength="10" title="10 number ka mobile" required></span></label>
        <div class="field" data-show-if="change_pin=1"><label for="userPin">4-digit PIN</label><?= pin_input('userPin') ?></div>
        <button type="button" class="button secondary" data-show-if="change_pin=0" data-set="change_pin=1"><?= icon('lock') ?> PIN badlo</button>
        <label class="field" data-show-if="role=worker"><span>Rehdi</span>
            <select name="rehdi_id"><?php foreach (get_rehdis() as $rehdi): ?><option value="<?= $rehdi['id'] ?>"><?= e($rehdi['name']) ?></option><?php endforeach ?></select></label>
        <label class="switch"><span>Active</span><input type="checkbox" role="switch" name="is_active" value="1"></label>
        <button class="button">Save karo</button>
        <button type="button" class="button danger" data-show-if="role=worker" <?= api_attributes('settings.php', ['action' => 'delete_user'], 'Yeh worker delete karna hai?') ?>><?= icon('trash') ?> Worker delete karo</button>
    </form>
<?php modal_end(); ?>
