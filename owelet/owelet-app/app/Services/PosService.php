<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Sale;

/** Point of Sale numbers for one day. */
class PosService
{
    /** The day shown on the POS pages (?date=Y-m-d). Never in the future; anything odd means today. */
    public function dateFrom(mixed $value): string
    {
        $today = today_string();
        $d     = is_string($value) ? $value : '';

        return (is_valid_date($d) && $d <= $today) ? $d : $today;
    }

    /** Totals for one day (Y-m-d): sales, utang payments collected, expenses and the net. */
    public function dayTotals(string $date): array
    {
        $salesTotal = (float) Sale::where('sale_date', $date)->sum('total');
        $collected  = (float) Payment::where('payment_date', $date)->sum('amount_paid');
        $expenses   = (float) Expense::where('expense_date', $date)->sum('amount');
        $earnings   = $salesTotal + $collected;

        return [
            'sales_count'     => Sale::where('sale_date', $date)->count(),
            'sales_total'     => $salesTotal,
            'utang_collected' => $collected,
            'earnings'        => $earnings,
            'expense_count'   => Expense::where('expense_date', $date)->count(),
            'expense_total'   => $expenses,
            'net'             => round($earnings - $expenses, 2),
        ];
    }
}
