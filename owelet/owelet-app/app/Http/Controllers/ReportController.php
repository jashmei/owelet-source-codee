<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\UtangRecord;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Reports: totals for a date range, plus where the utang stands today. */
class ReportController extends Controller
{
    public function index(Request $request, LedgerService $ledger): View
    {
        $today = today_string();
        $from  = trim((string) $request->query('from', ''));
        $to    = trim((string) $request->query('to', ''));

        $from = is_valid_date($from) ? $from : '';
        $to   = is_valid_date($to) ? $to : '';
        // If the dates were typed in the wrong order, swap them.
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $hasFilter = ($from !== '' || $to !== '');

        $periodLabel = $hasFilter
            ? ($from !== '' ? format_date($from) : 'the beginning') . ' to ' . ($to !== '' ? format_date($to) : 'today')
            : 'All time';

        /* ---------- Period figures (follow the date filter) ---------- */

        // Total utang given out: records whose "date borrowed" is inside the period.
        $utangQ = UtangRecord::query();
        // Payments collected: payments whose "payment date" is inside the period.
        $payQ = Payment::query();
        if ($from !== '') {
            $utangQ->where('date_borrowed', '>=', $from);
            $payQ->where('payment_date', '>=', $from);
        }
        if ($to !== '') {
            $utangQ->where('date_borrowed', '<=', $to);
            $payQ->where('payment_date', '<=', $to);
        }

        $utangPeriod = ['records' => (clone $utangQ)->count(), 'total' => (float) (clone $utangQ)->sum('amount')];
        $payPeriod   = ['payments' => (clone $payQ)->count(), 'total' => (float) (clone $payQ)->sum('amount_paid')];

        // Collected, split by payment method (same period), biggest first.
        $byMethod = (clone $payQ)->selectRaw('payment_method, COUNT(*) as payments, SUM(amount_paid) as total')
            ->groupBy('payment_method')->get()
            ->sortByDesc(fn ($m) => (float) $m->total)->values();
        $methodMax = (float) $byMethod->max(fn ($m) => (float) $m->total);

        /* ---------- Current snapshot (always "as of today", not affected by the filter) ---------- */

        $records = $ledger->records();
        $open    = $records->filter(fn ($r) => $r->balance > 0);
        $overdue = $open->filter(fn ($r) => substr((string) $r->due_date, 0, 10) < $today);

        $snap = [
            'outstanding'       => round((float) $open->sum(fn ($r) => $r->balance), 2),
            'overdue_amount'    => round((float) $overdue->sum(fn ($r) => $r->balance), 2),
            'overdue_customers' => $overdue->pluck('customer_id')->unique()->count(),
            'paid_records'      => $records->count() - $open->count(),
            'open_records'      => $open->count(),
        ];

        /* ---------- Customers who owe the most right now ---------- */

        $topDebtors = $open->groupBy('customer_id')
            ->map(fn ($group) => (object) [
                'id'           => $group->first()->customer_id,
                'full_name'    => $group->first()->customer->full_name,
                'balance'      => round((float) $group->sum(fn ($r) => $r->balance), 2),
                'open_records' => $group->count(),
            ])
            ->sortByDesc('balance')->take(5)->values();

        return view('reports.index', [
            'today'          => $today,
            'from'           => $from,
            'to'             => $to,
            'periodLabel'    => $periodLabel,
            'utangPeriod'    => $utangPeriod,
            'payPeriod'      => $payPeriod,
            'byMethod'       => $byMethod,
            'methodMax'      => $methodMax,
            'totalCustomers' => Customer::count(),
            'snap'           => $snap,
            'topDebtors'     => $topDebtors,
            'monthStart'     => date('Y-m-01', strtotime($today)),
            'last30'         => date_offset(-30),
        ]);
    }
}
