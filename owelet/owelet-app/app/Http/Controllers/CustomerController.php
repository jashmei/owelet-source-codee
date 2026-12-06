<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\SmsLog;
use App\Models\UtangItem;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Customers: list + search, add, edit, profile (with full history) and delete. */
class CustomerController extends Controller
{
    public function index(Request $request, LedgerService $ledger): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = Customer::query()->orderBy('full_name');
        if ($search !== '') {
            $like = '%' . like_escape($search) . '%';
            $query->where(fn ($q) => $q
                ->whereRaw("full_name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$like]));
        }

        return view('customers.index', [
            'search'    => $search,
            'customers' => $query->get(),
            'balances'  => $ledger->balancesByCustomer(),
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->customerData());

        return redirect()->route('customers.show', $customer)->with('success', 'Customer added successfully.');
    }

    public function show(Customer $customer): View
    {
        $today   = today_string();
        $records = $customer->utangRecords()->withPaid()
            ->orderBy('due_date')->orderByDesc('id')->get();

        /* ---------- Totals (worked out from the records, never stored) ---------- */

        $totalUtang    = round((float) $records->sum('amount'), 2);
        $totalInterest = round((float) $records->sum(fn ($r) => $r->interest), 2);
        $totalPaid     = round((float) $records->sum(fn ($r) => $r->paid), 2);
        $remaining     = max(0.0, round($totalUtang + $totalInterest - $totalPaid, 2));

        /* ---------- Transaction history, oldest first, with a running balance ---------- */

        $history = [];
        foreach ($records as $r) {
            $history[] = [
                'type' => 'Utang', 'tx_date' => substr((string) $r->date_borrowed, 0, 10),
                'amount' => (float) $r->amount, 'created_at' => (string) $r->created_at, 'sort' => 0,
            ];
            if ($r->interest > 0) {
                // Interest is dated when the utang was paid off, otherwise today.
                $history[] = [
                    'type' => 'Interest', 'tx_date' => $r->interest_settled_on ? substr((string) $r->interest_settled_on, 0, 10) : $today,
                    'amount' => $r->interest, 'created_at' => '9999-12-31 00:00:00', 'sort' => 0.5,
                ];
            }
        }
        if ($records->isNotEmpty()) {
            foreach (Payment::whereIn('utang_id', $records->pluck('id'))->get() as $p) {
                $history[] = [
                    'type' => 'Payment', 'tx_date' => substr((string) $p->payment_date, 0, 10),
                    'amount' => (float) $p->amount_paid, 'created_at' => (string) $p->created_at, 'sort' => 1,
                ];
            }
        }
        usort($history, fn ($a, $b) => [$a['tx_date'], $a['sort'], $a['created_at']] <=> [$b['tx_date'], $b['sort'], $b['created_at']]);

        $running = 0.0;
        foreach ($history as $i => $row) {
            $running += $row['type'] === 'Payment' ? -$row['amount'] : $row['amount'];
            $history[$i]['balance'] = max(0.0, round($running, 2));
        }

        return view('customers.show', compact(
            'customer', 'records', 'history', 'totalUtang', 'totalInterest', 'totalPaid', 'remaining'
        ));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->customerData());

        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        // Deleting a customer also deletes their utang, payments and reminder history (the confirm box warns about this).
        DB::transaction(function () use ($customer) {
            $utangIds = $customer->utangRecords()->pluck('id');
            if ($utangIds->isNotEmpty()) {
                Payment::whereIn('utang_id', $utangIds)->delete();
                UtangItem::whereIn('utang_id', $utangIds)->delete();
            }
            SmsLog::where('customer_id', $customer->id)->delete();
            $customer->utangRecords()->delete();
            $customer->delete();
        });

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }
}
