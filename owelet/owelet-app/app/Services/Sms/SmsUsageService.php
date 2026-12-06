<?php

namespace App\Services\Sms;

use App\Models\SmsLoadEntry;
use App\Models\SmsLog;

class SmsUsageService
{
    public function between(string $from, string $to): array
    {
        $logs = SmsLog::query()->where('status', SmsLog::SENT);
        $when = 'DATE(COALESCE(sent_at, created_at))';
        if ($from !== '') {
            $logs->whereRaw("$when >= ?", [$from]);
        }
        if ($to !== '') {
            $logs->whereRaw("$when <= ?", [$to]);
        }
        $sent = $logs->get(['id', 'method', 'segments', 'unit_cost']);

        $failed = SmsLog::query()->where('status', SmsLog::FAILED)
            ->when($from !== '', fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('created_at', '<=', $to))->count();

        $topups = SmsLoadEntry::query()->where('kind', SmsLoadEntry::TOPUP)
            ->when($from !== '', fn ($q) => $q->whereDate('entry_date', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('entry_date', '<=', $to));

        return [
            'sent'        => $sent->count(),
            'manual'      => $sent->where('method', SmsLog::METHOD_MANUAL)->count(),
            'gateway'     => $sent->where('method', SmsLog::METHOD_GATEWAY)->count(),
            'texts'       => (int) $sent->sum('segments'),
            'cost'        => round((float) $sent->sum(fn (SmsLog $l) => $l->estimatedCost() ?? 0), 2),
            'unrated'     => $sent->filter(fn (SmsLog $l) => $l->unit_cost === null)->count(),
            'failed'      => $failed,
            'topups'      => round((float) (clone $topups)->sum('amount'), 2),
            'topup_count' => (clone $topups)->count(),
        ];
    }
}
