<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\UtangRecord;
use DateTime;

/** Late interest on utang (simple interest, nothing is stored until the utang is paid). */
class InterestCalculator
{
    /** Settings turned into clean numbers, ready for calculations. */
    public function config(): array
    {
        $s = Setting::allWithDefaults();

        return [
            'enabled'     => $s['interest_enabled'] === '1',
            'rate'        => max(0.0, min(100.0, (float) $s['interest_rate'])),
            'period_days' => max(1, min(365, (int) $s['interest_period_days'])),
            'grace_days'  => max(0, min(365, (int) $s['interest_grace_days'])),
            'count_mode'  => $s['interest_count_mode'] === 'started' ? 'started' : 'completed',
            'cap_percent' => max(0.0, min(1000.0, (float) $s['interest_cap_percent'])),
        ];
    }

    public function defaultDueDays(): int
    {
        return max(0, min(365, (int) Setting::allWithDefaults()['default_due_days']));
    }

    public function forRecord(UtangRecord $record, ?string $asOf = null): float
    {
        return $this->calc([
            'amount'               => $record->amount,
            'due_date'             => $record->due_date,
            'interest_mode'        => $record->interest_mode,
            'interest_rate'        => $record->interest_rate,
            'interest_period_days' => $record->interest_period_days,
            'interest_frozen'      => $record->interest_frozen,
        ], $asOf);
    }

    public function calc(array $rec, ?string $asOf = null): float
    {
        if (isset($rec['interest_frozen']) && $rec['interest_frozen'] !== '') {
            return round((float) $rec['interest_frozen'], 2);
        }

        $c      = $this->config();
        $asOf   = $asOf ?? today_string();
        $mode   = $rec['interest_mode'] ?? 'default';
        $amount = (float) $rec['amount'];

        if (!$c['enabled'] || $mode === 'none') {
            return 0.0;
        }

        if ($mode === 'custom') {
            $rate   = (float) ($rec['interest_rate'] ?? 0);
            $period = (int) ($rec['interest_period_days'] ?? 0);
            $period = $period > 0 ? $period : $c['period_days'];
        } else {
            $rate   = $c['rate'];
            $period = $c['period_days'];
        }
        $period = max(1, $period);

        $late = $this->daysBetweenSigned((string) $rec['due_date'], $asOf) - $c['grace_days'];
        if ($late <= 0 || $rate <= 0) {
            return 0.0;
        }

        $periods  = $c['count_mode'] === 'started' ? (int) ceil($late / $period) : (int) floor($late / $period);
        $interest = $amount * $rate / 100 * $periods;

        if ($c['cap_percent'] > 0) {
            $interest = min($interest, $amount * $c['cap_percent'] / 100);
        }
        return round($interest, 2);
    }

    /** Days from $from to $to; negative when $to is earlier. */
    public function daysBetweenSigned(string $from, string $to): int
    {
        $d = (new DateTime($from))->diff(new DateTime($to));
        return $d->invert ? -(int) $d->days : (int) $d->days;
    }

    /** Short plain-words description of the rule that applies to one record. */
    public function ruleText(UtangRecord|array $rec): string
    {
        $get  = fn (string $k) => is_array($rec) ? ($rec[$k] ?? null) : $rec->{$k};
        $c    = $this->config();
        $mode = $get('interest_mode') ?? 'default';

        if ($mode === 'none') {
            return 'No interest on this utang';
        }
        if (!$c['enabled']) {
            return 'Interest is switched off in Settings';
        }
        if ($mode === 'custom') {
            $rate   = (float) ($get('interest_rate') ?? 0);
            $period = (int) ($get('interest_period_days') ?? 0) ?: $c['period_days'];
        } else {
            $rate   = $c['rate'];
            $period = $c['period_days'];
        }
        $every = $period === 7 ? 'week' : ($period === 1 ? 'day' : "$period days");

        return rtrim(rtrim(number_format($rate, 2), '0'), '.') . '% per ' . $every
            . ($mode === 'custom' ? ' (custom)' : '');
    }
}
