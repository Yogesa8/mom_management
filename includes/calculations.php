<?php
/*
 * ALL money and business-date rules are in this one file.
 * No database code here: numbers come in, results go out.
 */
defined('APP') or exit;


/* ---------- Business date ---------- */

// Before 4 AM it is still "yesterday"
function business_date(?DateTimeInterface $time = null): string
{
    $time ??= new DateTimeImmutable('now');
    return DateTimeImmutable::createFromInterface($time)
        ->setTimezone(new DateTimeZone(TIMEZONE))
        ->modify('-' . DAY_START_HOUR . ' hours')
        ->format('Y-m-d');
}


/* ---------- One day ---------- */

// Bachat (profit) = all money received − all kharcha.
// Udhaar counts only when the money comes back. udhaar_cash and udhaar_online are only
// the money that is not already part of the sale, so nothing is counted twice.
function day_bachat(array $day): int
{
    return $day['cash_sale'] + $day['online_sale'] + $day['udhaar_cash'] + $day['udhaar_online']
         - $day['expense_worker'] - $day['expense_owner'];
}

// Same, but without online money: cash received − all kharcha
function day_cash_profit(array $day): int
{
    return day_bachat($day) - $day['online_sale'] - $day['udhaar_online'];
}

// Bachat of a month, a week or all time = the bachat of its days added up
function total_bachat(array $days): int
{
    return array_sum(array_column($days, 'bachat'));
}

// How much the worker's cash changed in the day.
// Online money and owner-paid kharcha never touch the worker's cash.
function day_net_cash(array $day): int
{
    return $day['cash_sale'] + $day['udhaar_cash'] - $day['expense_worker'] - $day['given_to_owner'] - $day['taken_by_worker'];
}


/* ---------- All days together ---------- */

/*
 * Works out the running cash balance, day by day.
 *   $totals    date => that day's totals (missing ones count as 0)
 *   $closings  date => closing row (actual_cash, verified_by)
 *
 * Next day starts with the counted cash if the day was closed,
 * otherwise with the expected cash. So nothing breaks when a day is not closed.
 */
function calculate_days(int $openingCash, array $totals, array $closings): array
{
    $zero = array_fill_keys(['cash_sale', 'online_sale', 'udhaar_given', 'udhaar_cash', 'udhaar_online',
                             'expense_worker', 'expense_owner', 'given_to_owner', 'taken_by_worker'], 0);
    $dates = array_keys($totals + $closings);
    sort($dates);

    $days = [];
    $cash = $openingCash;
    foreach ($dates as $date) {
        $day     = ($totals[$date] ?? []) + $zero;
        $closing = $closings[$date] ?? null;

        $day['date']          = $date;
        $day['expense_total'] = $day['expense_worker'] + $day['expense_owner'];
        $day['cash_out']      = $day['given_to_owner'] + $day['taken_by_worker'];
        $day['bachat']        = day_bachat($day);
        $day['cash_profit']   = day_cash_profit($day);
        $day['starting_cash'] = $cash;
        $day['expected_cash'] = $cash + day_net_cash($day);
        $day['actual_cash']   = $closing['actual_cash'] ?? null;
        $day['difference']    = $closing ? $closing['actual_cash'] - $day['expected_cash'] : null;
        $day['status']        = !$closing ? 'open' : ($closing['verified_by'] ? 'verified' : 'closed');
        $day['needs_verify']  = $day['status'] === 'closed' && $day['difference'] !== 0;

        $days[$date] = $day;
        $cash = $day['actual_cash'] ?? $day['expected_cash'];
    }
    return $days;
}


/* ---------- Closing a day ---------- */

// True when a day after $date is already closed (an old day was reopened or filled in late)
function has_later_closing(array $days, string $date): bool
{
    return (bool) array_filter($days, fn($day) => $day['date'] > $date && $day['status'] !== 'open');
}

// Cash change of all days after $date. If one of those days is already closed, its cash was counted
// separately: then nothing is added, and the typed cash is the cash at the end of $date.
function later_cash_change(array $days, string $date): int
{
    if (has_later_closing($days, $date)) {
        return 0;
    }
    $later = array_filter($days, fn($day) => $day['date'] > $date);
    return array_sum(array_map('day_net_cash', $later));
}

// Cash that should be in hand when $date is being closed now
function cash_to_count(array $days, string $date): int
{
    return $days[$date]['expected_cash'] + later_cash_change($days, $date);
}

// $counted is the cash in hand NOW. Money from later days is taken out to get that day's own cash.
function closing_result(array $days, string $date, int $counted): array
{
    $expected = $days[$date]['expected_cash'];
    $actual   = $counted - later_cash_change($days, $date);
    return ['expected_cash' => $expected, 'actual_cash' => $actual, 'difference' => $actual - $expected];
}


/* ---------- Udhaar ---------- */

// What is still to come back
function udhaar_pending(int $amount, int $paid): int
{
    return $amount - $paid;
}

// Splits a payment over unpaid udhaar, oldest first. $unpaid rows need id and pending.
function split_payment(int $amount, array $unpaid): array
{
    $parts = [];
    foreach ($unpaid as $udhaar) {
        $part = min($amount, $udhaar['pending']);
        if ($part > 0) {
            $parts[$udhaar['id']] = $part;
            $amount -= $part;
        }
    }
    return $parts;
}
