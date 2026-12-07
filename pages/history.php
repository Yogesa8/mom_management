<?php
/* History: one row per day of the month */
defined('APP') or exit;

$month  = selected_month();
$days   = get_month_days($month);
$report = get_month_report($month);

require __DIR__ . '/../includes/partials/header.php';
?>
<main>
    <?= month_nav('history', $month) ?>

    <section class="card strip">
        <div><small>Cash</small><b class="income"><?= money($report['cash_sale']) ?></b></div>
        <div><small>Online</small><b class="income"><?= money($report['online_sale']) ?></b></div>
        <div><small>Kharcha</small><b class="expense"><?= money($report['expense_total']) ?></b></div>
        <div><small>Bachat</small><b class="<?= money_class($report['bachat']) ?>"><?= money($report['bachat']) ?></b></div>
    </section>

    <?php if ($days): ?>
        <ul class="day-list">
            <?php foreach ($days as $day): ?>
                <li><a class="card day-row" href="<?= url('day_detail', ['date' => $day['date']]) ?>">
                    <span class="day-top">
                        <b><?= date_row($day['date']) ?></b>
                        <?= status_chip($day['status']) ?>
                        <?php if ($day['needs_verify']): ?><span class="orange-dot" title="Difference verify nahi hua" aria-label="Difference verify nahi hua"></span><?php endif ?>
                        <b class="day-bachat <?= money_class($day['bachat']) ?>"><?= money_signed($day['bachat']) ?></b>
                    </span>
                    <small>Cash <?= money($day['cash_sale']) ?> · Online <?= money($day['online_sale']) ?> · Kharcha <?= money($day['expense_total']) ?>
                        <?php if ($day['actual_cash'] !== null): ?><br>Actual cash <?= money($day['actual_cash']) ?><?php endif ?></small>
                </a></li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <?= empty_state('history', 'Is mahine ka koi hisaab nahi hai') ?>
    <?php endif ?>
</main>
<?php require __DIR__ . '/../includes/partials/bottom_nav.php'; ?>
