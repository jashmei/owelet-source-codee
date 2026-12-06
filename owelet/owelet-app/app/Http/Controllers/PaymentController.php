<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\UtangRecord;
use App\Services\InterestCalculator;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Payments: history with filters, and recording a payment against an utang. */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $method = (string) $request->query('method', '');
        $from   = trim((string) $request->query('from', ''));
        $to     = trim((string) $request->query('to', ''));

        if (!in_array($method, Payment::METHODS, true)) {
            $method = '';
        }
        // Ignore dates that are not real dates.
        $from = is_valid_date($from) ? $from : '';
        $to   = is_valid_date($to) ? $to : '';

        $query = Payment::query()->with('utang.customer');
        if ($search !== '') {
            $like = '%' . like_escape($search) . '%';
            $query->whereHas('utang.customer', fn ($q) => $q->whereRaw("full_name LIKE ? ESCAPE '!'", [$like]));
        }
        if ($method !== '') {
            $query->where('payment_method', $method);
        }
        if ($from !== '') {
            $query->where('payment_date', '>=', $from);
        }
        if ($to !== '') {
            $query->where('payment_date', '<=', $to);
        }

        $payments = $query->orderByDesc('payment_date')->orderByDesc('id')->get();

        return view('payments.index', [
            'payments'  => $payments,
            'total'     => round((float) $payments->sum('amount_paid'), 2),
            'search'    => $search,
            'method'    => $method,
            'from'      => $from,
            'to'        => $to,
            'hasFilter' => ($search !== '' || $method !== '' || $from !== '' || $to !== ''),
            'methods'   => Payment::METHODS,
        ]);
    }

    public function create(Request $request, LedgerService $ledger): View
    {
        $utangId = (int) old('utang_id', $request->query('utang_id', 0));

        // Utang records that still have a balance (for the dropdown), by customer then due date.
        $open = $ledger->open()
            ->sortBy([
                fn ($a, $b) => strcasecmp($a->customer->full_name, $b->customer->full_name),
                fn ($a, $b) => strcmp((string) $a->due_date, (string) $b->due_date),
            ])
            ->values();

        return view('payments.create', [
            'today'         => today_string(),
            'open'          => $open,
            'utangId'       => $utangId,
            'methods'       => Payment::METHODS,
            'notOpenNotice' => $utangId > 0 && !$open->contains('id', $utangId) && !session()->hasOldInput(),
        ]);
    }

    public function store(Request $request, InterestCalculator $calc): RedirectResponse
    {
        $today   = today_string();
        $utangId = (int) $request->input('utang_id');

        return DB::transaction(function () use ($request, $calc, $today, $utangId) {
            $utang = UtangRecord::query()->whereKey($utangId)->lockForUpdate()->first();
            if (!$utang) {
                return back()->withInput()->withErrors(['utang_id' => 'Please choose a valid utang record.']);
            }

            $paidSoFar = $utang->paid;

            // Interest is worked out as of the payment date (a payment dated earlier than today owes less interest).
            $payDateIn = (string) $request->input('payment_date', $today);
            $asOf      = (is_valid_date($payDateIn) && $payDateIn <= $today) ? $payDateIn : $today;
            $interest  = $calc->forRecord($utang, $asOf);
            $remaining = round((float) $utang->amount + $interest - $paidSoFar, 2);

            if ($remaining <= 0) {
                return back()->withInput()->withErrors(['utang_id' => 'This utang record is already fully paid.']);
            }

            $input = [
                'amount_paid'    => trim(str_replace(',', '', (string) $request->input('amount_paid', ''))),
                'payment_date'   => trim((string) $request->input('payment_date', '')),
                'payment_method' => $request->input('payment_method') ?: 'Cash',
                'notes'          => trim((string) $request->input('notes', '')),
            ];
            $borrowed = substr((string) $utang->date_borrowed, 0, 10);

            $amountMsg = 'Amount paid must be a number greater than zero (up to 2 decimal places).';
            $validator = Validator::make($input, [
                'amount_paid' => ['bail', 'required', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'gt:0',
                    function ($attr, $value, $fail) use ($remaining) {
                        if (round((float) $value, 2) > round($remaining, 2)) {
                            $fail('Amount paid (' . peso($value) . ') is more than the remaining balance (' . peso($remaining) . ').');
                        }
                    },
                ],
                'payment_date' => ['bail', 'required', function ($attr, $value, $fail) use ($today, $borrowed) {
                    if (!is_valid_date($value)) {
                        $fail('Please enter a valid payment date.');
                    } elseif ($value > $today) {
                        $fail('Payment date cannot be in the future.');
                    } elseif ($value < $borrowed) {
                        $fail('Payment date cannot be earlier than the date borrowed (' . format_date($borrowed) . ').');
                    }
                }],
                'payment_method' => ['required', 'in:' . implode(',', Payment::METHODS)],
                'notes'          => ['nullable', 'string', 'max:1000'],
            ], [
                'amount_paid.required' => 'Amount paid is required.',
                'amount_paid.regex'    => $amountMsg,
                'amount_paid.numeric'  => $amountMsg,
                'amount_paid.gt'       => $amountMsg,
                'payment_date.required' => 'Please enter a valid payment date.',
                'payment_method.in'       => 'Invalid payment method.',
                'payment_method.required' => 'Invalid payment method.',
                'notes.max'               => 'Notes must be 1000 characters or less.',
            ]);

            if ($validator->fails()) {
                return back()->withInput()->withErrors($validator);
            }

            Payment::create([
                'utang_id'       => $utang->id,
                'amount_paid'    => number_format((float) $input['amount_paid'], 2, '.', ''),
                'payment_date'   => $input['payment_date'],
                'payment_method' => $input['payment_method'],
                'notes'          => $input['notes'] !== '' ? $input['notes'] : null,
            ]);

            $newRemaining = round($remaining - (float) $input['amount_paid'], 2);

            // Fully paid: freeze the interest so it stops growing.
            if ($newRemaining <= 0) {
                $utang->update(['interest_frozen' => $interest, 'interest_settled_on' => $input['payment_date']]);
            }

            $message = $newRemaining <= 0
                ? 'Payment recorded. This utang is now fully PAID.'
                : 'Payment recorded. Remaining balance: ' . peso($newRemaining) . '.';

            return redirect()->route('utang.show', $utang)->with('success', $message);
        });
    }

    /** Delete a wrongly entered payment. If the utang was fully paid, it becomes open again and interest counts again. */
    public function destroy(Payment $payment): RedirectResponse
    {
        $utang = $payment->utang;

        DB::transaction(function () use ($payment, $utang) {
            $payment->delete();
            $utang->update(['interest_frozen' => null, 'interest_settled_on' => null]);
        });

        return redirect()->route('utang.show', $utang)->with('success', 'Payment deleted. The balance was recalculated.');
    }
}
