<?php
 
namespace App\Http\Controllers;
 
use App\Models\SmsLog;
use App\Models\UtangRecord;
use App\Services\LedgerService;
use App\Services\ReminderService;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsComposer;
use App\Services\Sms\SmsLink;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
 
/** Reminders: who is overdue or due soon, and a "Send Reminder" button per utang. */
class ReminderController extends Controller
{
    public const VIEWS = [
        ''          => 'All',
        'overdue'   => 'Overdue',
        'due_today' => 'Due Today',
        'upcoming'  => 'Upcoming (next 7 days)',
    ];
 
    public function index(Request $request, LedgerService $ledger, ReminderService $reminders, SmsGateway $sms): View
    {
        $today = today_string();
        $soon  = date_offset(7);
 
        $view = (string) $request->query('view', '');
        if (!array_key_exists($view, self::VIEWS)) {
            $view = '';
        }
 
        // Unpaid utang that is overdue, due today, or due within 7 days (oldest due date first).
        $open = $ledger->open()
            ->filter(fn (UtangRecord $r) => (string) $r->due_date <= $soon)
            ->sortBy([fn ($a, $b) => strcmp((string) $a->due_date, (string) $b->due_date), fn ($a, $b) => $a->id <=> $b->id])
            ->values();
 
        // Today's latest reminder per utang, so each card can show whether it was sent.
        $todayLogs = SmsLog::query()->whereNotNull('utang_id')
            ->where('created_at', '>=', $today . ' 00:00:00')->orderBy('id')->get()->keyBy('utang_id');

        $lastReminder = SmsLog::query()->whereNotNull('utang_id')
            ->selectRaw('utang_id, MAX(created_at) as last_at')->groupBy('utang_id')->pluck('last_at', 'utang_id');
 
        $device = SmsLink::device($request->userAgent(), null);
 
        $count = ['overdue' => 0, 'due_today' => 0, 'upcoming' => 0];
        $total = ['overdue' => 0.0, 'due_today' => 0.0, 'upcoming' => 0.0];
        $aging = ['1-7 days' => 0.0, '8-30 days' => 0.0, '31+ days' => 0.0];
        $overdueCustomers = [];
        $items = [];
 
        foreach ($open as $r) {
            $due     = substr((string) $r->due_date, 0, 10);
            $balance = $r->balance;   // includes interest
 
            if ($due < $today) {
                $group    = 'overdue';
                $daysLate = days_between($due, $today);
                $overdueCustomers[$r->customer_id] = true;
                if ($daysLate <= 7) {
                    $aging['1-7 days'] += $balance;
                } elseif ($daysLate <= 30) {
                    $aging['8-30 days'] += $balance;
                } else {
                    $aging['31+ days'] += $balance;
                }
            } elseif ($due === $today) {
                $group = 'due_today';
            } else {
                $group = 'upcoming';
            }
 
            $count[$group]++;
            $total[$group] += $balance;
 
            $last    = $lastReminder->get($r->id);
            $message = $reminders->message($r->customer->full_name, $balance, $due, $today, (float) $r->interest);
            $phone   = PhoneNumber::normalize($r->customer->phone);
            $items[] = [
                'sms_url'       => $phone ? SmsLink::url($phone, $message, $device) : null,
                'wa_url'        => $phone ? 'https://wa.me/' . $phone . '?text=' . rawurlencode($message) : null,
                'record'        => $r,
                'group'         => $group,
                'balance'       => $balance,
                'due'           => $due,
                'status'        => $r->status,
                'message'       => $message,
                'last_reminder' => $last,
                'today_log'     => $todayLogs->get($r->id),
                'prepared_today' => $last !== null && substr((string) $last, 0, 10) === $today,
                'when'          => match ($group) {
                    'overdue'   => days_between($due, $today) . ' day(s) overdue',
                    'due_today' => 'Due today',
                    default     => 'Due in ' . days_between($today, $due) . ' day(s)',
                },
            ];
        }
 
        $shown = collect($items)->filter(fn ($i) => $view === '' || $i['group'] === $view)->values();
 
        $log = SmsLog::query()->with('customer')->orderByDesc('id')->limit(10)->get();
 
        $preparedToday = SmsLog::where('created_at', '>=', $today . ' 00:00:00')
            ->where('created_at', '<', date_offset(1, $today) . ' 00:00:00')->count();
 
        return view('reminders.index', [
            'views'            => self::VIEWS,
            'view'             => $view,
            'count'            => $count,
            'total'            => $total,
            'aging'            => $aging,
            'overdueCustomers' => count($overdueCustomers),
            'allCount'         => count($items),
            'shown'            => $shown,
            'log'              => $log,
            'preparedToday'    => $preparedToday,
            'smsEnabled'       => $sms->enabled(),
        ]);
    }
 
    public function store(Request $request, SmsComposer $composer, SmsGateway $sms): RedirectResponse
    {
        $view = (string) $request->input('view', '');
        $back = redirect()->route('reminders.index', array_key_exists($view, self::VIEWS) && $view !== '' ? ['view' => $view] : []);
 
        $utang = UtangRecord::query()->withPaid()->with('customer')->find((int) $request->input('utang_id'));
 
        if (!$utang) {
            return $back->with('error', 'Utang record not found.');
        }
        if ($utang->balance <= 0) {
            return $back->with('error', 'This utang is already fully paid. No reminder is needed.');
        }
 
        // "again" means the owner confirmed "prepare another one?"; otherwise a second tap the same day reuses the first row.
        $made = $composer->forUtang($utang, $sms->enabled() ? SmsLog::METHOD_GATEWAY : null, $request->boolean('again'));
 
        if (!$made['created']) {
            if ($made['log']->canBeSent() || $made['log']->isSent()) {
                return $back->with('error', 'A reminder was already prepared today for ' . $utang->customer->full_name . ', so no second one was made.');
            }
        }
 
        return $this->report($back, $made['log']->load('customer'), $sms);
    }
 
    public function setStatus(Request $request, SmsComposer $composer): RedirectResponse
    {
        $view = (string) $request->input('view', '');
        $back = redirect()->route('reminders.index', array_key_exists($view, self::VIEWS) && $view !== '' ? ['view' => $view] : []);

        $result = (string) $request->input('result');
        if (!in_array($result, ['sent', 'not_sent'], true)) {
            return $back->with('error', 'Unknown status.');
        }

        $utang = UtangRecord::query()->withPaid()->with('customer')->find((int) $request->input('utang_id'));
        if (!$utang) {
            return $back->with('error', 'Utang record not found.');
        }

        $log = SmsLog::query()->where('utang_id', $utang->id)
            ->where('created_at', '>=', today_string() . ' 00:00:00')
            ->whereNotIn('status', [SmsLog::SKIPPED, SmsLog::CANCELLED])
            ->orderByDesc('id')->first();

        if (!$log) {
            if ($utang->balance <= 0) {
                return $back->with('error', 'This utang is already fully paid. No reminder is needed.');
            }
            $log = $composer->forUtang($utang, SmsLog::METHOD_MANUAL, true)['log'];
        }

        $name = $utang->customer->full_name;

        if ($result === 'sent') {
            $log->forceFill([
                'status'         => SmsLog::SENT,
                'method'         => $log->method ?: SmsLog::METHOD_MANUAL,
                'sent_at'        => now(),
                'confirmed_at'   => now(),
                'failure_reason' => null,
            ])->save();

            return $back->with('success', "Marked as sent to $name.");
        }

        $log->forceFill([
            'status'         => SmsLog::FAILED,
            'failure_reason' => 'You said the text was not sent.',
            'dedupe_key'     => null,
        ])->save();

        return $back->with('error', "Marked as not sent to $name. You can send it again and mark it sent.");
    }

    /** Try again to send a reminder that is still "prepared" or that "failed". */
    public function resend(SmsLog $log, SmsGateway $sms): RedirectResponse
    {
        $back = redirect()->route('reminders.index');
 
        if ($log->isSent()) {
            return $back->with('error', 'That reminder was already sent.');
        }
        if (!$log->canBeSent()) {
            return $back->with('error', 'That reminder was ' . strtolower($log->status_label) . ' and can no longer be sent.');
        }
        if (!$sms->enabled()) {
            return $back->with('error', 'No SMS service is connected, so the message cannot be sent.');
        }
 
        return $this->report($back, $log->load('customer'), $sms);
    }
 
    private function report(RedirectResponse $back, SmsLog $log, SmsGateway $sms): RedirectResponse
    {
        $name = $log->customer->full_name;
 
        if (!$sms->enabled()) {
            return $back->with('success', "Reminder prepared successfully for $name. No text message was sent because no SMS service is connected yet.");
        }
 
        if ($sms->send($log)) {
            return $back->with('success', "Text message sent to $name.");
        }
 
        $log->refresh();
 
        return $log->status === SmsLog::SKIPPED
            ? $back->with('error', "No text was sent to $name: " . $log->status_note)
            : $back->with('error', "The text to $name could not be sent. See the reminder log below; you can try again.");
    }
}