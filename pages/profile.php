<?php
/* Profile: who is logged in, settings links (owner) and logout */
defined('APP') or exit;

$user = get_logged_in_user();
require __DIR__ . '/../includes/partials/header.php';
?>
<main>
    <section class="profile">
        <span class="avatar big"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
        <h1><?= e($user['name']) ?></h1>
        <p class="muted">+91 <?= e($user['mobile']) ?></p>
        <p><span class="chip chip-<?= $user['role'] === 'owner' ? 'verified' : 'closed' ?>"><?= ucfirst($user['role']) ?></span>
            <?php if (!is_owner()): ?><span class="muted"><?= e(get_current_rehdi()['name']) ?></span><?php endif ?></p>
    </section>

    <?php if (is_owner()): ?>
        <h2>Settings</h2>
        <a class="card link-card" href="<?= url('settings_users') ?>"><span class="row-icon"><?= icon('users') ?></span><span class="row-text"><b>Users</b><small>Mobile aur PIN badlo</small></span><?= icon('chevron-right') ?></a>
        <a class="card link-card" href="<?= url('settings_rehdi') ?>"><span class="row-icon"><?= icon('store') ?></span><span class="row-text"><b>Rehdi</b><small>Nayi rehdi aur uska worker</small></span><?= icon('chevron-right') ?></a>
        <a class="card link-card" href="<?= url('settings_items') ?>"><span class="row-icon"><?= icon('basket') ?></span><span class="row-text"><b>Items</b><small>Kharche ki list</small></span><?= icon('chevron-right') ?></a>
    <?php endif ?>

    <?php install_button(); ?>

    <form data-api="auth.php" data-next="<?= url('login') ?>">
        <input type="hidden" name="action" value="logout">
        <button class="button danger"><?= icon('logout') ?> Logout</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/partials/bottom_nav.php'; ?>
