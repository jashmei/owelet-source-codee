<?php

namespace App\Services;

use App\Models\SmsLog;
use App\Models\UtangRecord;
use App\Services\Sms\PhoneNumber;
use Illuminate\Support\Collection;

/**
 * SMS Phase 2 - "Who needs a text today?"
 *
 * A customer needs a text today when they are ACTIVE and have at least one utang that is
 * overdue or due today and still has a balance. Fully paid utang never appears (it is not "open"),
 * inactive customers are left out (but counted, so the owner knows), and upcoming utang is not
 * included: that stays on the Reminders page.
 *
 * "Already handled today" means a reminder row (prepared or sent, not failed) was saved today for
 * that customer. Those customers stay in the list but no longer count toward the menu badge.
 * Nothing here sends or saves anything.
 */
class NeedsTextService
{
    public function __construct(private LedgerService $ledger) {}

    /** Loads the open utang itself. */
    public function today(): array
    {
        return $this->build($this->ledger->open());
    }

    public function build(Collection $open, ?string $today = null): array
    {
        $today ??= today_string();

        $due = $open->filter(fn (UtangRecord $r) => $r->customer !== null
            && substr((string) $r->due_date, 0, 10) <= $today);

        $inactive = $due->filter(fn (UtangRecord $r) => !$r->customer->isActive())
            ->pluck('customer_id')->unique()->count();

        $active = $due->filter(fn (UtangRecord $r) => $r->customer->isActive());

        $handled = $active->isEmpty() ? collect() : SmsLog::query()
            ->whereIn('customer_id', $active->pluck('customer_id')->unique()->all())
            ->whereIn('status', [SmsLog::PREPARED, SmsLog::OPENED, SmsLog::SENT])
            ->where('created_at', '>=', $today . ' 00:00:00')
            ->where('created_at', '<', date_offset(1, $today) . ' 00:00:00')
            ->pluck('customer_id')->unique()->flip();

        $rows = $active->groupBy('customer_id')->map(function (Collection $records) use ($today, $handled) {
            $customer  = $records->first()->customer;
            $oldestDue = $records->map(fn ($r) => substr((string) $r->due_date, 0, 10))->min();

            return [
                'customer'      => $customer,
                'phone_ok'      => PhoneNumber::normalize($customer->phone) !== null,
                'balance'       => round($records->sum(fn ($r) => $r->balance), 2),
                'records'       => $records->count(),
                'oldest_due'    => $oldestDue,
                'group'         => $oldestDue < $today ? 'overdue' : 'due_today',
                'days_late'     => $oldestDue < $today ? days_between($oldestDue, $today) : 0,
                'handled_today' => $handled->has($customer->id),
            ];
        })->sortBy([['oldest_due', 'asc'], ['customer.full_name', 'asc']])->values();

        return [
            'rows'     => $rows,
            'pending'  => $rows->where('handled_today', false)->count(),
            'total'    => $rows->count(),
            'amount'   => round($rows->sum('balance'), 2),
            'inactive' => $inactive,
        ];
    }
}
