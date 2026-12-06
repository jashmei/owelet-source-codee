<?php

namespace App\Services\Sms;

use App\Models\SmsLoadEntry;
use App\Models\SmsLog;
use App\Models\SmsProfile;

/**
 * SMS Phase 5 - how much load is probably left on a SIM.
 *
 * A website cannot read a SIM balance, so this is always an ESTIMATE built only from what the owner typed in:
 *
 *   estimate = the owner's latest balance check (what the phone said)
 *            + top-ups the owner entered AFTER that check
 *            - the cost of texts confirmed as sent from this SIM AFTER that check
 *
 * With no balance check yet, it starts from zero and uses every top-up and every text. Texts sent through an
 * SMS service (Semaphore / IPROG) do not use the SIM's load, so they are not counted here.
 * The cost of each text is the rate COPIED onto that message when it was made (texts x cost per text).
 */
class LoadService
{
    public function estimate(SmsProfile $profile): array
    {
        $check = SmsLoadEntry::query()->where('sms_profile_id', $profile->id)->where('kind', SmsLoadEntry::BALANCE_CHECK)
            ->orderByDesc('entry_date')->orderByDesc('id')->first();

        $topups = SmsLoadEntry::query()->where('sms_profile_id', $profile->id)->where('kind', SmsLoadEntry::TOPUP)
            ->when($check, fn ($q) => $q->where(function ($q) use ($check) {
                // dated after the check, or the same day but typed in after it (whereDate: same on MySQL and SQLite)
                $q->whereDate('entry_date', '>', $check->entry_date->toDateString())
                  ->orWhere(fn ($q) => $q->whereDate('entry_date', $check->entry_date->toDateString())->where('id', '>', $check->id));
            }))
            ->get(['amount']);

        $sent = SmsLog::query()->where('sms_profile_id', $profile->id)->where('status', SmsLog::SENT)
            ->where('method', SmsLog::METHOD_MANUAL)
            ->when($check, fn ($q) => $q->where('sent_at', '>', $check->appliesFrom()->format('Y-m-d H:i:s')))
            ->get(['segments', 'unit_cost']);

        $start   = $check ? (float) $check->amount : 0.0;
        $added   = round((float) $topups->sum('amount'), 2);
        $spent   = round((float) $sent->sum(fn (SmsLog $l) => $l->estimatedCost() ?? 0), 2);
        $raw     = round($start + $added - $spent, 2);
        $alert   = $profile->low_load_alert !== null ? (float) $profile->low_load_alert : null;
        $prepaid = $profile->plan_type !== 'postpaid';

        $hasData = $check !== null || $topups->isNotEmpty();

        return [
            'basis'       => $check ? 'check' : ($hasData ? 'topups' : 'none'),
            'check'       => $check,
            'start'       => $start,
            'topups'      => $added,
            'topup_count' => $topups->count(),
            'texts'       => (int) $sent->sum('segments'),
            'messages'    => $sent->count(),
            'spent'       => $spent,
            'unrated'     => $sent->filter(fn (SmsLog $l) => $l->unit_cost === null)->count(),
            'balance'     => max(0.0, $raw),
            'below_zero'  => $raw < 0,
            'alert'       => $alert,
            'low'         => $prepaid && $hasData && $raw > 0 && $alert !== null && $raw < $alert,
            'out'         => $prepaid && $hasData && $raw <= 0,
            'prepaid'     => $prepaid,
        ];
    }

    /**
     * The warning shown at the top of every page: out of load, or running low. Null when all is fine, when no SIM
     * is saved, when it is postpaid, or when no load has been written down yet (nothing to judge from).
     *
     * @return array{level: string, balance: float, alert: ?float, profile: SmsProfile}|null
     */
    public function notice(): ?array
    {
        $profile = SmsProfile::current();
        if (!$profile) {
            return null;
        }

        $e = $this->estimate($profile);
        if ($e['out']) {
            return ['level' => 'out', 'balance' => $e['balance'], 'alert' => $e['alert'], 'profile' => $profile];
        }
        if ($e['low']) {
            return ['level' => 'low', 'balance' => $e['balance'], 'alert' => $e['alert'], 'profile' => $profile];
        }

        return null;
    }

    public function forToday(int $textsToSend): ?array
    {
        $profile = SmsProfile::current();
        if (!$profile || $profile->plan_type === 'postpaid') {
            return null;
        }

        $e = $this->estimate($profile);
        if ($e['basis'] === 'none') {
            return null;
        }

        $rate = $profile->sms_rate !== null ? (float) $profile->sms_rate : null;
        $need = ($rate !== null && $textsToSend > 0) ? round($rate * $textsToSend, 2) : 0.0;

        if (!$e['low'] && !$e['out'] && !($need > 0 && $e['balance'] < $need)) {
            return null;
        }

        return ['profile' => $profile, 'balance' => $e['balance'], 'need' => $need, 'texts' => $textsToSend, 'short' => $need > 0 && $e['balance'] < $need, 'low' => $e['low']];
    }
}
