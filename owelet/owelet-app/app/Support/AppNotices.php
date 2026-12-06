<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\UtangRecord;
use App\Services\LedgerService;
use App\Services\NeedsTextService;
use App\Services\Sms\LoadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Everything the top-bar bell shows, in three groups:
 *   warnings  - overdue utang, low load, failed texts
 *   reminders - due today, still to text, due this week
 *   updates   - payments received today, and (admin only) new accounts
 *
 * Built once per request. A problem in any one part never breaks the page: that part is just left out.
 * Each item: ['text', 'sub', 'url' (or null), 'tone' (danger|warning|success|info), 'badge' (counts toward the red number), 'n'].
 */
class AppNotices
{
    /** @return array{count:int, groups:array<string,array<int,array>>} */
    public static function for(Request $request): array
    {
        if ($cached = $request->attributes->get('app_notices')) {
            return $cached;
        }

        $groups = ['warnings' => [], 'reminders' => [], 'updates' => []];

        try {
            $today = today_string();
            $open  = app(LedgerService::class)->open();

            // ---- overdue ----
            $overdue = $open->filter(fn (UtangRecord $r) => substr((string) $r->due_date, 0, 10) < $today);
            if ($overdue->isNotEmpty()) {
                $groups['warnings'][] = [
                    'text'  => $overdue->count() . ' overdue utang',
                    'sub'   => peso($overdue->sum(fn ($r) => $r->balance)) . ' unpaid, ' . $overdue->pluck('customer_id')->unique()->count() . ' customer(s)',
                    'url'   => safe_route('reminders.index', ['view' => 'overdue']),
                    'tone'  => 'danger', 'badge' => true, 'n' => $overdue->count(),
                ];
            }

            // ---- who still needs a text today (also used for the load check) ----
            $needs   = app(NeedsTextService::class)->build($open, $today);
            $pending = (int) $needs['pending'];

            // ---- low load ----
            if (Setting::value('notify_low_load') === '1') {
                $load = app(LoadService::class)->forToday($pending);
                if ($load) {
                    $groups['warnings'][] = [
                        'text'  => !empty($load['short']) ? 'Load may not cover today\'s texts' : 'Your load is running low',
                        'sub'   => 'About ' . peso($load['balance']) . ' left' . ($load['need'] > 0 ? ', ' . $load['texts'] . ' text(s) need about ' . peso($load['need']) : '') . '. Use the Load button to top up.',
                        'url'   => null,
                        'tone'  => 'warning', 'badge' => true, 'n' => 1,
                    ];
                }
            }

            // ---- failed texts today ----
            $failed = SmsLog::query()->where('status', SmsLog::FAILED)->where('created_at', '>=', $today . ' 00:00:00')->count();
            if ($failed > 0) {
                $groups['warnings'][] = [
                    'text' => $failed . ' text(s) failed today',
                    'sub'  => 'Open the SMS history to try again.',
                    'url'  => safe_route('sms.history', ['status' => SmsLog::FAILED]),
                    'tone' => 'danger', 'badge' => true, 'n' => $failed,
                ];
            }

            // ---- reminders ----
            $dueToday = $open->filter(fn (UtangRecord $r) => substr((string) $r->due_date, 0, 10) === $today);
            if ($dueToday->isNotEmpty()) {
                $groups['reminders'][] = [
                    'text' => $dueToday->count() . ' due today',
                    'sub'  => peso($dueToday->sum(fn ($r) => $r->balance)) . ' to collect',
                    'url'  => safe_route('reminders.index', ['view' => 'due_today']),
                    'tone' => 'warning', 'badge' => true, 'n' => $dueToday->count(),
                ];
            }
            if ($pending > 0 && Setting::value('notify_needs_text') === '1') {
                $groups['reminders'][] = [
                    'text' => $pending . ' customer(s) still to text',
                    'sub'  => 'Overdue or due today, no reminder saved yet. Tap to review one by one.',
                    'url'  => Route::has('sms.queue') ? route('sms.queue', ['restart' => 1]) : safe_route('reminders.index'),
                    'tone' => 'danger', 'badge' => false, 'n' => 0,
                ];
            }
            $soon     = date_offset(7);
            $upcoming = $open->filter(function (UtangRecord $r) use ($today, $soon) {
                $d = substr((string) $r->due_date, 0, 10);
                return $d > $today && $d <= $soon;
            });
            if ($upcoming->isNotEmpty()) {
                $groups['reminders'][] = [
                    'text' => $upcoming->count() . ' due in the next 7 days',
                    'sub'  => peso($upcoming->sum(fn ($r) => $r->balance)) . ' coming up',
                    'url'  => safe_route('reminders.index', ['view' => 'upcoming']),
                    'tone' => 'info', 'badge' => false, 'n' => 0,
                ];
            }

            // ---- updates: payments received today ----
            $paid = Payment::query()->whereDate('payment_date', $today)->get();
            if ($paid->isNotEmpty()) {
                $groups['updates'][] = [
                    'text' => peso($paid->sum('amount_paid')) . ' received today',
                    'sub'  => $paid->count() . ' payment(s)',
                    'url'  => safe_route('payments.index'),
                    'tone' => 'success', 'badge' => false, 'n' => 0,
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // ---- updates: new accounts (admin only) ----
        try {
            $new = AdminNotices::for($request);
            if ($new['count'] > 0) {
                $names = $new['items']->take(3)->pluck('name')->filter()->implode(', ');
                $groups['updates'][] = [
                    'text' => $new['count'] . ' new account(s) joined',
                    'sub'  => $names !== '' ? $names : 'Open Accounts to see them.',
                    'url'  => safe_route('admin.users'),
                    'tone' => 'info', 'badge' => true, 'n' => (int) $new['count'],
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $count = 0;
        foreach ($groups as $items) {
            foreach ($items as $i) {
                if ($i['badge']) { $count += $i['n']; }
            }
        }

        $out = ['count' => $count, 'groups' => $groups];
        $request->attributes->set('app_notices', $out);

        return $out;
    }
}
