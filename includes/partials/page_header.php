<?php
/* Inner page header. Set $title and $back (a link) before including this file. */
defined('APP') or exit;
?>
<header class="page-header">
    <a class="icon-button" href="<?= $back ?>" aria-label="Wapas jao"><?= icon('arrow-left') ?></a>
    <h1><?= e($title) ?></h1>
</header>
