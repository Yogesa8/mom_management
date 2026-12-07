<?php
/* Date navigator: ‹ Wednesday, 2 December ›  Reloads the same page with ?date= */
defined('APP') or exit;
$navDate  = selected_date();
$navLink  = fn(string $days) => url($page, ['date' => date('Y-m-d', strtotime("$navDate $days day"))]
                                + (isset($_GET['from']) && is_string($_GET['from']) ? ['from' => $_GET['from']] : []));
?>
<div class="date-nav">
    <a class="icon-button" href="<?= $navLink('-1') ?>" aria-label="Pichla din"><?= icon('chevron-left') ?></a>
    <label class="date-nav-middle">
        <?= icon('calendar') ?> <?= date_long($navDate) ?>
        <input type="date" data-go-param="date" value="<?= $navDate ?>" max="<?= get_today() ?>" aria-label="Date chuno">
    </label>
    <?php if ($navDate < get_today()): ?>
        <a class="icon-button" href="<?= $navLink('+1') ?>" aria-label="Agla din"><?= icon('chevron-right') ?></a>
    <?php else: ?>
        <span class="icon-button disabled"><?= icon('chevron-right') ?></span>
    <?php endif ?>
</div>
