<?php
/* Owner's first page: bachat of all rehdis together, then one card per rehdi. Workers get home.php instead. */
defined('APP') or exit;

$rehdis = get_rehdi_cards();
require __DIR__ . '/../includes/partials/header.php';
?>
<main>
    <section class="hero">
        <div class="hero-top"><h3>Sab rehdi ki bachat</h3><?= icon('wallet') ?></div>
        <strong class="hero-amount <?= total($rehdis, 'month') < 0 ? 'negative' : 'positive' ?>"><?= money(total($rehdis, 'month')) ?></strong>
        <?= money_split(total($rehdis, 'month'), total($rehdis, 'month_cash')) ?>
        <p>Is mahine ka total</p>
        <div class="hero-bottom"><div><span>Aaj ki bachat</span><b><?= money_signed(total($rehdis, 'today')) ?></b></div></div>
    </section>

    <h2>Rehdi</h2>
    <?php foreach ($rehdis as $rehdi): ?>
        <a class="card month-card rehdi-card" href="<?= url('home', ['rehdi' => $rehdi['id']]) ?>">
            <span>
                <b><?= e($rehdi['name']) ?></b>
                <strong class="<?= $rehdi['month'] < 0 ? 'negative' : '' ?>"><?= money($rehdi['month']) ?></strong>
                <small class="<?= money_class($rehdi['today']) ?>">Aaj <?= money_signed($rehdi['today']) ?></small>
                <?php if ($rehdi['unclosed']): ?><small class="warning"><?= $rehdi['unclosed'] ?> din close nahi hua</small><?php endif ?>
                <?php if ($rehdi['unverified']): ?><small class="warning"><?= $rehdi['unverified'] ?> cash difference verify karna hai</small><?php endif ?>
            </span>
            <?= icon('chevron-right') ?>
        </a>
    <?php endforeach ?>
</main>
<?php require __DIR__ . '/../includes/partials/bottom_nav.php'; ?>
