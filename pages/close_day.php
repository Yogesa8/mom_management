<?php
/* Close day: count the cash and lock the day. A closed day is shown read-only. */
defined('APP') or exit;

$date     = selected_date();
$allDays  = get_all_days($date);
$day      = $allDays[$date];
$closing  = get_closing($date);
$canEdit  = can_edit_day($date);
$cashOuts = get_cash_outs($date);
$oldest   = get_unclosed_days()[0]['date'] ?? null;

$title = 'Din close karo';
$back  = back_url('home');
require __DIR__ . '/../includes/partials/page_header.php';
?>
<main>
    <p class="sheet-date"><?= icon('calendar') ?> <?= date_long($date) ?></p>

    <dl class="card breakdown">
        <div><dt>Starting cash</dt><dd><?= money($day['starting_cash']) ?></dd></div>
        <div><dt>+ Cash sale</dt><dd><?= money($day['cash_sale']) ?></dd></div>
        <div><dt>+ Udhaar cash (sale se alag)</dt><dd><?= money($day['udhaar_cash']) ?></dd></div>
        <div><dt>− Worker kharcha</dt><dd><?= money($day['expense_worker']) ?></dd></div>
        <div><dt>− Cash nikala</dt><dd><?= money($day['cash_out']) ?></dd></div>
        <div class="breakdown-total"><dt>Expected cash</dt><dd><?= money($day['expected_cash']) ?></dd></div>
    </dl>

<?php if ($closing): ?>

    <!-- Day is closed: read-only -->
    <section class="card closed-card">
        <div class="three">
            <div><small>Expected</small><b><?= money($day['expected_cash']) ?></b></div>
            <div><small>Actual</small><b><?= money($day['actual_cash']) ?></b></div>
            <div><small>Difference</small><b class="<?= money_class($day['difference']) ?>"><?= money_signed($day['difference']) ?></b></div>
        </div>
        <p class="muted">Close kiya: <?= e($closing['closed_by_name']) ?>, <?= time_small($closing['closed_at']) ?></p>
        <?php if ($closing['verified_by']): ?>
            <p class="verified-badge"><?= icon('check') ?> Verified by <?= e($closing['verified_by_name']) ?></p>
            <?php if ($closing['owner_note']): ?><p class="muted">Note: <?= e($closing['owner_note']) ?></p><?php endif ?>
        <?php endif ?>
    </section>

    <?php if (is_owner()): ?>
        <?php if (!$closing['verified_by']): ?>
            <form data-api="close_day.php" data-next="<?= $back ?>">
                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="date" value="<?= $date ?>">
                <label class="field"><span>Note (optional)</span><input type="text" name="owner_note" maxlength="200"></label>
                <button class="button">Verify karo</button>
            </form>
        <?php endif ?>
        <button type="button" class="button secondary" <?= api_attributes('close_day.php', ['action' => 'reopen', 'date' => $date], 'Din wapas khol dein? Worker phir se edit kar payega.') ?>><?= icon('refresh') ?> Reopen karo</button>
    <?php endif ?>

<?php elseif (!is_owner() && $oldest && $oldest < $date): ?>

    <!-- Worker closes old days first -->
    <a class="card link-card" href="<?= url('close_day', ['date' => $oldest]) ?>">
        <span class="row-icon warning"><?= icon('alert') ?></span>
        <span class="row-text"><b>Pehle <?= date_small($oldest) ?> ka din close karo</b><small>Uske baad yeh din close hoga</small></span>
        <?= icon('chevron-right') ?>
    </a>

<?php elseif ($canEdit): ?>

    <!-- Cash nikala: saved at once, so nothing is lost if the day is not closed -->
    <section class="card list-card">
        <div class="section-head"><h2><?= day_word($date) ?> cash nikala?</h2><?= add_cash_out_link($date) ?></div>
        <ul class="list">
            <?php foreach ($cashOuts as $row): ?>
                <li class="row"><span class="row-text"><b><?= $row['type'] === 'given_to_owner' ? 'Owner ko diya' : 'Worker ne liya' ?></b><?php if ($row['note']): ?><small><?= e($row['note']) ?></small><?php endif ?></span>
                    <b class="row-amount"><?= money($row['amount']) ?></b><?= edit_sheet('cashOutSheet', 'close_day.php', 'cash_out', $row) ?></li>
            <?php endforeach ?>
        </ul>
        <?php if (!$cashOuts): ?><p class="none">Cash nahi nikala</p><?php endif ?>
    </section>

    <?php $toCount = cash_to_count($allDays, $date); ?>
    <?php if ($toCount !== $day['expected_cash']): ?>
        <p class="muted">Is din ke baad cash <?= money_signed($toCount - $day['expected_cash']) ?> badla hai. Abhi haath mein <b><?= money($toCount) ?></b> hona chahiye.</p>
    <?php endif ?>

    <form data-api="close_day.php" data-next="<?= $back ?>" data-expected="<?= $toCount ?>"
          data-confirm="Close ke baad worker edit nahi kar payega. Pakka?">
        <input type="hidden" name="action" value="close">
        <input type="hidden" name="date" value="<?= $date ?>">
        <label class="field big-amount">
            <span><?= has_later_closing($allDays, $date) ? 'Us din ke end mein kitna cash tha?' : 'Haath mein kitna cash hai?' ?></span>
            <?= amount_input('actual_cash', null, 'required') ?>
        </label>
        <p class="difference" data-difference></p>
        <button class="button">Din close karo</button>
    </form>

<?php else: ?>
    <p class="muted">Yeh din sirf owner close kar sakta hai.</p>
<?php endif ?>
</main>
<?php cash_out_modal(); ?>
