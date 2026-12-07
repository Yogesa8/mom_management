<?php
/* Bottom navigation. $page comes from index.php and decides the highlighted tab. */
defined('APP') or exit;
$tabs = [
    'overview' => ['Home', 'home'],
    'history'  => ['History', 'history'],
    'reports'  => ['Reports', 'chart'],
    'profile'  => ['Profile', 'user'],
];
$active = $page === 'home' ? 'overview' : $page;   // one rehdi's Home is under the Home tab too
?>
<nav class="bottom-nav" aria-label="Main menu">
    <?php foreach ($tabs as $name => [$label, $icon]): ?>
        <a href="<?= url($name) ?>" <?= $name === $active ? 'class="active" aria-current="page"' : '' ?>><?= icon($icon) ?><?= $label ?></a>
    <?php endforeach ?>
</nav>
