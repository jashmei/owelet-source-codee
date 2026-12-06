<?php
 
namespace App\Http\Controllers;
 
use App\Models\Customer;
use App\Models\Payment;
use App\Models\UtangRecord;
use App\Services\LedgerService;
use App\Services\NeedsTextService;
use App\Services\ReminderService;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsLink;
 
class DashboardController extends Controller
{
    public function index(LedgerService $ledger, NeedsTextService $needsText, ReminderService $reminders)
    {
        $today = today_string();
        $soon  = date_offset(7);
 
        $open = $ledger->open();   // utang records that still have a balance (interest included)
 
        /* ---------- Summary cards ---------- */
 
        $overdue = $open->filter(fn (UtangRecord $r) => (string) $r->due_date < $today);
 
        $stats = [
            'outstanding'       => $open->sum(fn ($r) => $r->balance),
            'due_today'         => $open->filter(fn ($r) => (string) $r->due_date === $today)->sum(fn ($r) => $r->balance),
            'overdue'           => $overdue->sum(fn ($r) => $r->balance),
            'overdue_customers' => $overdue->pluck('customer_id')->unique()->count(),
        ];
 
        $totalCustomers = Customer::count();
        $totalCollected = (float) Payment::sum('amount_paid');
 
        /* ---------- Recent transactions (utang and payments together) ---------- */
 
        $recent = UtangRecord::with('customer')->orderByDesc('date_borrowed')->orderByDesc('created_at')->limit(8)->get()
            ->map(fn ($u) => [
                'customer_id' => $u->customer_id,
                'full_name'   => $u->customer->full_name,
                'type'        => 'Utang',
                'amount'      => $u->amount,
                'tx_date'     => (string) $u->date_borrowed,
                'created_at'  => (string) $u->created_at,
            ])
            ->concat(
                Payment::with('utang.customer')->orderByDesc('payment_date')->orderByDesc('created_at')->limit(8)->get()
                    ->map(fn ($p) => [
                        'customer_id' => $p->utang->customer_id,
                        'full_name'   => $p->utang->customer->full_name,
                        'type'        => 'Payment',
                        'amount'      => $p->amount_paid,
                        'tx_date'     => (string) $p->payment_date,
                        'created_at'  => (string) $p->created_at,
                    ])
            )
            ->sortBy([['tx_date', 'desc'], ['created_at', 'desc']])
            ->take(8)
            ->values();
 
        /* ---------- Upcoming due dates (today up to 7 days ahead) ---------- */
 
        $upcoming = $open
            ->filter(fn ($r) => (string) $r->due_date >= $today && (string) $r->due_date <= $soon)
            ->sortBy('due_date')
            ->take(10)
            ->values();
 
        /* ---------- Overdue customers (one row per customer) ---------- */
 
        $overdueList = $overdue
            ->groupBy('customer_id')
            ->map(fn ($rows) => [
                'customer'        => $rows->first()->customer,
                'overdue_balance' => $rows->sum(fn ($r) => $r->balance),
                'oldest_due'      => $rows->min('due_date'),
                'overdue_interest' => $rows->sum(fn ($r) => $r->interest),
            ])
            ->sortBy('oldest_due')
            ->take(10)
            ->values();
 
        /* ---------- Click-to-text / click-to-WhatsApp links (no server-side SMS API needed) ---------- */
 
        $device = SmsLink::device(request()->userAgent(), null);
 
        // Returns ['sms' => url, 'whatsapp' => url] or null when the customer has no valid PH mobile number.
        $contactLinks = function (?string $phone, string $name, float $balance, string $dueDate, ?float $interest = null) use ($reminders, $device, $today) {
            $normalized = PhoneNumber::normalize($phone);
            if ($normalized === null) {
                return null;
            }
            $message = $reminders->message($name, $balance, substr($dueDate, 0, 10), $today, $interest);
 
            return [
                'sms'      => SmsLink::url($normalized, $message, $device),
                'whatsapp' => 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message),
            ];
        };
 
        // Keyed by utang record id (upcoming list) ...
        $upcomingLinks = $upcoming->mapWithKeys(fn ($r) => [
            $r->id => $contactLinks($r->customer->phone, $r->customer->full_name, (float) $r->balance, (string) $r->due_date, (float) $r->interest),
        ]);
 
        // ... and by customer id (overdue list, one combined message per customer).
        $overdueLinks = $overdueList->mapWithKeys(fn ($row) => [
            $row['customer']->id => $contactLinks($row['customer']->phone, $row['customer']->full_name, (float) $row['overdue_balance'], (string) $row['oldest_due'], (float) $row['overdue_interest']),
        ]);
 
        /* ---------- SMS Phase 2: customers still to text today ---------- */
 
        $needsTextPending = $needsText->build($open, $today)['pending'];
 
        /* ---------- Greeting (display only) ---------- */
 
        $hour     = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
 
        return view('dashboard', [
            'today'          => $today,
            'greeting'       => $greeting,
            'ownerFirst'     => auth()->user()->firstName(),
            'totalCustomers' => $totalCustomers,
            'totalCollected' => $totalCollected,
            'stats'          => $stats,
            'recent'         => $recent,
            'upcoming'       => $upcoming,
            'overdueList'    => $overdueList,
            'upcomingLinks'  => $upcomingLinks,
            'overdueLinks'   => $overdueLinks,
            'needsTextPending' => $needsTextPending,
        ]);
    }
}
