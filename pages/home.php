<?php
/* Home: cash balance, bachat, kharcha and quick actions for one day */
defined('APP') or exit;

$date     = selected_date();
$isToday  = $date === get_today();
$day      = get_day_summary($date);
$month    = get_month_report(substr($date, 0, 7));
$expenses = get_expenses($date);
$udhaar   = get_udhaar_total();
$unclosed = get_unclosed_days()[0] ?? null;      // oldest unclosed day, shown in the popup
$onDate   = $isToday ? [] : ['date' => $date];   // keeps the chosen date when opening other pages

require __DIR__ . '/../includes/partials/header.php';
?>
<main>
    <div class="section-head">
        <h2><?= $isToday ? "Today's overview" : 'Day overview' ?></h2>
        <span class="small-date"><?= icon('calendar') ?> <?= date_full($date) ?></span>
    </div>
    <?php require __DIR__ . '/../includes/partials/date_nav.php'; ?>

    <!-- Worker cash balance -->
    <section class="hero">
        <div class="hero-top"><h3>Worker cash balance</h3><?= icon('wallet') ?></div>
        <strong class="hero-amount <?= $day['expected_cash'] < 0 ? 'negative' : '' ?>"><?= money($day['expected_cash'], true) ?></strong>
        <p>Expected available cash</p>
        <div class="hero-bottom">
            <?php if ($day['status'] === 'open'): ?>
                <span class="day-open">Day open</span>
            <?php else: ?>
                <div><span>Actual cash</span><b><?= money($day['actual_cash']) ?></b></div>
                <div><span>Cash difference</span><b class="<?= money_class($day['difference']) ?>"><?= money_signed($day['difference']) ?></b></div>
            <?php endif ?>
        </div>
    </section>

    <!-- Monthly bachat -->
    <a class="card month-card" href="<?= url('reports', ['month' => substr($date, 0, 7)]) ?>">
        <span>
            <span class="muted"><?= substr($date, 0, 7) === substr(get_today(), 0, 7) ? 'Is mahine ki bachat' : date('F', strtotime($date)) . ' ki bachat' ?></span>
            <strong class="<?= $month['bachat'] < 0 ? 'negative' : '' ?>"><?= money($month['bachat']) ?></strong>
            <?= money_split($month['bachat'], $month['cash_profit']) ?>
            <small class="<?= money_class($day['bachat']) ?>"><?= day_word($date) ?> <?= money_signed($day['bachat']) ?></small>
        </span>
        <?= icon($day['bachat'] < 0 ? 'trend-down' : 'trend-up') ?>
    </a>

    <!-- Cash differences waiting for the owner -->
    <?php foreach (get_unverified_days() as $alert): ?>
        <a class="alert-row" href="<?= url('day_detail', ['date' => $alert['date'], 'from' => 'today']) ?>">
            <?= icon('alert') ?>
            <span><b><?= money(abs($alert['difference'])) ?> cash difference</b><small>Owner verification pending</small></span>
            <?= icon('chevron-right') ?>
        </a>
    <?php endforeach ?>

    <!-- Day numbers -->
    <div class="stats">
        <div class="card stat"><span class="stat-icon income"><?= icon('cash') ?></span><small>Cash sale</small><b class="income"><?= money($day['cash_sale']) ?></b></div>
        <div class="card stat"><span class="stat-icon income"><?= icon('phone') ?></span><small>Paytm sale</small><b class="income"><?= money($day['online_sale']) ?></b></div>
        <div class="card stat wide"><span class="stat-icon expense"><?= icon('cart') ?></span><small>Total expenses</small><b class="expense"><?= money($day['expense_total']) ?></b></div>
        <div class="card stat"><span class="stat-icon positive"><?= icon('cash') ?></span><small>Cash profit</small><b class="<?= $day['cash_profit'] < 0 ? 'negative' : 'positive' ?>"><?= money($day['cash_profit']) ?></b></div>
        <div class="card stat"><span class="stat-icon positive"><?= icon('trend-up') ?></span><small>Total profit</small><b class="<?= $day['bachat'] < 0 ? 'negative' : 'positive' ?>"><?= money($day['bachat']) ?></b></div>
    </div>

    <!-- Udhaar -->
    <a class="card link-card" href="<?= url('udhaar') ?>">
        <span class="row-icon"><?= icon('book') ?></span>
        <span class="row-text"><b>Udhaar baaki <?= money($udhaar['amount']) ?></b><small><?= $udhaar['people'] ?> log</small></span>
        <?= icon('chevron-right') ?>
    </a>

    <h2>Quick actions</h2>
    <div class="quick-actions">
        <a href="<?= url('sale', $onDate) ?>"><span><?= icon('plus') ?></span>Add sale</a>
        <a href="<?= url('expense', $onDate) ?>"><span><?= icon('receipt') ?></span>Expense</a>
        <a href="<?= url('udhaar') ?>"><span><?= icon('book') ?></span>Udhaar</a>
        <a href="<?= url('close_day', $onDate) ?>"><span><?= icon('check-double') ?></span>Close day</a>
    </div>

    <!-- Expenses -->
    <div class="section-head line-top">
        <h2><?= $isToday ? "Today's expenses" : date_small($date) . ' expenses' ?></h2>
        <a class="text-link" href="<?= url('day_detail', ['date' => $date, 'from' => 'home']) ?>">View all</a>
    </div>
    <?php if ($expenses): ?>
        <ul class="list"><?php foreach ($expenses as $expense) echo expense_row($expense); ?></ul>
        <div class="total-row"><b>Total expenses</b><b class="expense"><?= money($day['expense_total']) ?></b></div>
    <?php else: ?>
        <?= empty_state('basket', day_word($date) . ' koi kharcha nahi hua') ?>
    <?php endif ?>
    <a class="button" href="<?= url('expense', $onDate) ?>"><?= icon('plus') ?> Add new expense</a>
</main>

<?php if ($unclosed): ?>
    <!-- Unclosed day popup. Shows on every app open until the day is closed. -->
    <?php
    $allDays     = get_all_days();
    $toCount     = cash_to_count($allDays, $unclosed['date']);       // cash that should be in hand right now
    $laterChange = $toCount - $unclosed['expected_cash'];            // entries made after that day
    $isYesterday = $unclosed['date'] === date('Y-m-d', strtotime(get_today() . ' -1 day'));
    modal_start('unclosedDay', $isYesterday ? 'Kal ka din close nahi hua' : 'Purana din close nahi hua', false,
        'data-popup="' . get_today() . ' ' . $unclosed['date'] . '"');
    ?>
        <p class="sheet-date"><?= icon('calendar') ?> <?= date_long($unclosed['date']) ?></p>
        <dl class="breakdown">
            <div><dt>Cash sale</dt><dd><?= money($unclosed['cash_sale']) ?></dd></div>
            <div><dt>Kharcha</dt><dd><?= money($unclosed['expense_total']) ?></dd></div>
            <?php if ($laterChange): ?>
                <div><dt>Us din ke end mein cash</dt><dd><?= money($unclosed['expected_cash']) ?></dd></div>
                <div><dt>Uske baad ka cash</dt><dd><?= money_signed($laterChange) ?></dd></div>
            <?php endif ?>
            <div class="breakdown-total"><dt>Worker ke paas hona chahiye</dt><dd><?= money($toCount) ?></dd></div>
        </dl>
        <form data-api="close_day.php" data-expected="<?= $toCount ?>">
            <input type="hidden" name="action" value="close">
            <input type="hidden" name="date" value="<?= $unclosed['date'] ?>">
            <label class="field"><span><?= has_later_closing($allDays, $unclosed['date']) ? 'Us din ke end mein kitna cash tha?' : 'Haath mein kitna cash hai?' ?></span>
                <?= amount_input('actual_cash', max(0, $toCount), 'required') ?></label>
            <p class="difference" data-difference></p>
            <button class="button">Sab sahi hai, close karo</button>
            <a class="button secondary" href="<?= url('day_detail', ['date' => $unclosed['date'], 'from' => 'today']) ?>">Edit karna hai</a>
        </form>
    <?php modal_end(); ?>
<?php endif ?>

<?php require __DIR__ . '/../includes/partials/bottom_nav.php'; ?>
