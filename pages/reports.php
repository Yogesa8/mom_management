<?php
/* Reports: one month, or a custom range with ?from_date= and ?to_date= */
defined('APP') or exit;

$isCustom = ($_GET['range'] ?? '') === 'custom';
$month    = selected_month();
$from     = is_date($_GET['from_date'] ?? '') ? $_GET['from_date'] : "$month-01";
$to       = is_date($_GET['to_date'] ?? '') ? $_GET['to_date'] : get_today();
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
if (!$isCustom) {
    [$from, $to] = ["$month-01", date('Y-m-t', strtotime("$month-01"))];
}
$report  = get_range_report($from, $to);
$udhaar  = get_udhaar_total();
$allTime = get_all_time_bachat();

$totals = [
    'Cash sale'         => $report['cash_sale'],
    'Online sale'       => $report['online_sale'],
    'Udhaar (sale se alag)' => $report['udhaar_received'],
    'Bachat'            => $report['bachat'],
    'Kharcha (worker)'  => $report['expense_worker'],
    'Kharcha (owner)'   => $report['expense_owner'],
    'Owner ko cash diya' => $report['given_to_owner'],
    'Worker ne liya'    => $report['taken_by_worker'],
];

// Colour of each number: income blue, expense red
$colors = ['Cash sale' => 'income', 'Online sale' => 'income', 'Udhaar (sale se alag)' => 'income',
           'Kharcha (worker)' => 'expense', 'Kharcha (owner)' => 'expense', 'Bachat' => money_class($report['bachat'])];

// Longest bar = 100%
$maxItem = max([1, ...array_column($report['items'], 'amount')]);
$maxWeek = max([1, ...array_map(fn($week) => abs($week['bachat'] ?? 0), $report['weeks'])]);

require __DIR__ . '/../includes/partials/header.php';
?>
<main>
    <nav class="segmented" aria-label="Report ka samay">
        <a href="<?= url('reports') ?>" <?= $isCustom ? '' : 'class="active" aria-current="true"' ?>>Mahina</a>
        <a href="<?= url('reports', ['range' => 'custom']) ?>" <?= $isCustom ? 'class="active" aria-current="true"' : '' ?>>Custom</a>
    </nav>

    <?php if ($isCustom): ?>
        <form class="range" method="get">
            <input type="hidden" name="page" value="reports"><input type="hidden" name="range" value="custom">
            <label class="field"><span>Kab se</span><input type="date" name="from_date" value="<?= $from ?>" max="<?= get_today() ?>" required data-submit></label>
            <label class="field"><span>Kab tak</span><input type="date" name="to_date" value="<?= $to ?>" max="<?= get_today() ?>" required data-submit></label>
        </form>
    <?php else: ?>
        <?= month_nav('reports', $month) ?>
    <?php endif ?>

    <div class="stats">
        <?php foreach ($totals as $label => $amount): ?>
            <div class="card stat"><small><?= $label ?></small><b class="<?= $colors[$label] ?? '' ?>"><?= money($amount) ?></b></div>
        <?php endforeach ?>
        <div class="card stat wide"><small>Cash difference total</small><b class="<?= money_class($report['difference']) ?>"><?= money_signed($report['difference']) ?></b></div>
    </div>

    <section class="card">
        <h2>Item-wise kharcha</h2>
        <?php if ($report['items']): ?>
            <ul class="bars">
                <?php foreach ($report['items'] as $item): ?>
                    <li><span><?= e($item['name']) ?></span><b><?= money($item['amount']) ?></b>
                        <i style="width: <?= round($item['amount'] / $maxItem * 100, 1) ?>%"></i></li>
                <?php endforeach ?>
            </ul>
        <?php else: ?>
            <?= empty_state('basket', 'Koi kharcha nahi hua') ?>
        <?php endif ?>
    </section>

    <?php if ($report['weeks']): ?>
    <section class="card">
        <h2>Hafte ki bachat</h2>
        <ul class="weeks">
            <?php foreach ($report['weeks'] as $week): ?>
                <li class="<?= $week['bachat'] < 0 ? 'loss' : '' ?>">
                    <b><?= $week['bachat'] === null ? '–' : money($week['bachat']) ?></b>
                    <i style="height: <?= round(abs($week['bachat'] ?? 0) / $maxWeek * 100) ?>px"></i>
                    <small><?= $week['label'] ?></small>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
    <?php endif ?>

    <section class="card month-card"><span><span class="muted">Shuru se ab tak ki bachat</span><strong class="<?= $allTime < 0 ? 'negative' : '' ?>"><?= money($allTime) ?></strong></span><?= icon('trend-up') ?></section>

    <a class="card link-card" href="<?= url('udhaar') ?>">
        <span class="row-icon"><?= icon('book') ?></span>
        <span class="row-text"><b>Udhaar baaki <?= money($udhaar['amount']) ?></b><small><?= $udhaar['people'] ?> log</small></span>
        <?= icon('chevron-right') ?>
    </a>

    <form class="downloads" method="post" action="api/reports.php">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="page_rehdi" value="<?= get_current_rehdi()['id'] ?>">
        <input type="hidden" name="from_date" value="<?= $from ?>">
        <input type="hidden" name="to_date" value="<?= $to ?>">
        <button class="button secondary" name="type" value="daily"><?= icon('download') ?> Daily CSV download</button>
        <button class="button secondary" name="type" value="items"><?= icon('download') ?> Item-wise CSV download</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/partials/bottom_nav.php'; ?>
