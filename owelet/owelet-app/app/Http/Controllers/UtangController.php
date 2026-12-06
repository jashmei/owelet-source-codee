<?php

namespace App\Http\Controllers;

use App\Http\Requests\UtangRequest;
use App\Models\Customer;
use App\Models\UtangRecord;
use App\Services\InterestCalculator;
use App\Services\UtangItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Utang records: list + filter, add (with items and interest), details, edit. */
class UtangController extends Controller
{
    public const FILTERS = [
        ''          => 'All',
        'upcoming'  => 'Upcoming',
        'due_today' => 'Due Today',
        'overdue'   => 'Overdue',
        'partial'   => 'Partially Paid',
        'paid'      => 'Paid',
    ];

    public function __construct(private UtangItemService $items, private InterestCalculator $interest)
    {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        if (!array_key_exists($status, self::FILTERS)) {
            $status = '';
        }
        $search = trim((string) $request->query('q', ''));

        $query = UtangRecord::query()->with('customer')->withPaid();
        if ($search !== '') {
            $like = '%' . like_escape($search) . '%';
            $query->whereHas('customer', fn ($q) => $q->whereRaw("full_name LIKE ? ESCAPE '!'", [$like]));
        }

        // Paid records go to the bottom; everything else is sorted by nearest due date.
        $records = $query->get()
            ->when($status !== '', fn ($c) => $c->filter(fn (UtangRecord $r) => $r->status === $status))
            ->sortBy([
                fn ($a, $b) => ($a->status === 'paid') <=> ($b->status === 'paid'),
                fn ($a, $b) => strcmp((string) $a->due_date, (string) $b->due_date),
                fn ($a, $b) => $b->id <=> $a->id,
            ])
            ->values();

        return view('utang.index', [
            'filters' => self::FILTERS,
            'status'  => $status,
            'search'  => $search,
            'records' => $records,
        ]);
    }

    public function create(Request $request): View
    {
        $oldRows = $this->items->rows(old() ?: []);

        return view('utang.create', [
            'customers'    => Customer::where('status', 'active')->orderBy('full_name')->get(),
            'customerId'   => (int) old('customer_id', $request->query('customer_id', 0)),
            'storeItems'   => $this->items->storeItems(),
            'itemRows'     => $oldRows,
            'lockedPrices' => [],
            'lockedUnits'  => [],
            'utang'        => null,
            'defaults'     => [
                'date_borrowed' => today_string(),
                'due_date'      => date_offset($this->interest->defaultDueDays()),   // default length comes from Settings
            ],
        ]);
    }

    public function store(UtangRequest $request): RedirectResponse
    {
        $utang = DB::transaction(function () use ($request) {
            $utang = UtangRecord::create(['customer_id' => (int) $request->input('customer_id')] + $request->utangData());
            $this->items->save($utang, $request->lines);
            return $utang;
        });

        return redirect()->route('utang.show', $utang)->with('success', 'Utang record added successfully.');
    }

    public function show(UtangRecord $utang): View
    {
        $utang->load(['customer', 'items']);
        $payments = $utang->payments()->orderBy('payment_date')->orderBy('id')->get();

        $today     = today_string();
        $original  = (float) $utang->amount;
        $interest  = $utang->interest;              // frozen once the utang is fully paid
        $remaining = $utang->balance;

        // When will the interest go up next? (looks ahead day by day, at most one year)
        $nextIncrease = null;
        if ($remaining > 0 && $utang->interest_frozen === null) {
            for ($i = 1; $i <= 366; $i++) {
                $d = date_offset($i, $today);
                if ($utang->interestAsOf($d) > $interest) {
                    $nextIncrease = $d;
                    break;
                }
            }
        }

        return view('utang.show', [
            'utang'        => $utang,
            'payments'     => $payments,
            'original'     => $original,
            'interest'     => $interest,
            'totalPaid'    => $utang->paid,
            'remaining'    => $remaining,
            'status'       => $utang->status,
            'ruleText'     => $this->interest->ruleText($utang),
            'nextIncrease' => $nextIncrease,
        ]);
    }

    public function edit(UtangRecord $utang): View
    {
        $utang->load(['customer', 'items']);
        $locked = $this->items->lockedPrices($utang);

        // After a failed save, show what was typed; otherwise show what is saved.
        if (old('item_id') !== null) {
            $rows = $this->items->rows(old());
        } else {
            $rows = [];
            foreach ($utang->items as $it) {
                if ($it->item_id !== null) {
                    $rows[] = ['item_id' => (int) $it->item_id, 'qty' => qty($it->quantity)];
                }
            }
        }

        return view('utang.edit', [
            'utang'        => $utang,
            'customers'    => collect(),
            'customerId'   => $utang->customer_id,
            'storeItems'   => $this->items->storeItems(array_keys($locked)),
            'itemRows'     => $rows,
            'lockedPrices' => $locked,
            'lockedUnits'  => $this->items->lockedUnits($utang),
            'defaults'     => ['date_borrowed' => $utang->date_borrowed, 'due_date' => $utang->due_date],
        ]);
    }

    public function update(UtangRequest $request, UtangRecord $utang): RedirectResponse
    {
        $data      = $request->utangData();
        $totalPaid = $utang->paid;
        $hadOrphanItems = $utang->items->contains(fn ($i) => $i->item_id === null);   // an item deleted from the store list

        $data['interest_frozen']     = null;
        $data['interest_settled_on'] = null;
        if (!empty($utang->interest_settled_on)) {
            $settled = substr((string) $utang->interest_settled_on, 0, 10);
            $then    = $this->interest->calc([
                'amount'               => $data['amount'],
                'due_date'             => $data['due_date'],
                'interest_mode'        => $data['interest_mode'],
                'interest_rate'        => $data['interest_rate'],
                'interest_period_days' => $data['interest_period_days'],
                'interest_frozen'      => null,
            ], $settled);

            if (round($totalPaid, 2) >= round((float) $data['amount'] + $then, 2)) {
                $data['interest_frozen']     = $then;
                $data['interest_settled_on'] = $settled;
            }
        }

        DB::transaction(function () use ($utang, $data, $request, $hadOrphanItems) {
            $utang->update($data);

            // Items are only replaced when the form has items (so old records without items stay as they are).
            if (!empty($request->lines) || !$hadOrphanItems) {
                $this->items->save($utang, $request->lines);
            }
        });

        return redirect()->route('utang.show', $utang)->with('success', 'Utang record updated successfully.');
    }

    /** Delete an utang with its payments and items. Reminder texts stay in the SMS history (just unlinked). */
    public function destroy(UtangRecord $utang): RedirectResponse
    {
        $customerId = $utang->customer_id;

        DB::transaction(function () use ($utang) {
            $utang->payments()->delete();   // payments are protected by the database, so remove them first
            $utang->items()->delete();
            $utang->delete();
        });

        return redirect()->route('customers.show', $customerId)->with('success', 'Utang record deleted.');
    }
}
