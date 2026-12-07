<?php
/* Main header: logo, title and rehdi switcher (owner) */
defined('APP') or exit;
?>
<header class="header">
    <a class="logo" href="<?= url('overview') ?>" aria-label="Home"><?= mb_substr(APP_NAME, 0, 1) ?></a>
    <div class="header-text">
        <b><?= APP_NAME ?></b>
        <small>Business overview</small>
    </div>
    <!-- Only on pages about one rehdi -->
    <?php if (is_owner() && in_array($page, ['home', 'history', 'reports'], true)): ?>
        <label class="rehdi-switch">
            <?= icon('store') ?>
            <select data-go-param="rehdi" aria-label="Rehdi chuno">
                <?php foreach (get_rehdis() as $rehdi): ?>
                    <?php if (!$rehdi['is_active'] && $rehdi['id'] !== get_current_rehdi()['id']) continue; ?>
                    <option value="<?= $rehdi['id'] ?>" <?= $rehdi['id'] === get_current_rehdi()['id'] ? 'selected' : '' ?>><?= e($rehdi['name']) ?></option>
                <?php endforeach ?>
            </select>
            <?= icon('chevron-down') ?>
        </label>
    <?php endif ?>
</header>
