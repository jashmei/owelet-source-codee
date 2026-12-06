<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Point of Sale > Daily Summary: earnings, expenses and profit for one day. */
class DailySummaryController extends Controller
{
    public function index(Request $request, PosService $pos): View
    {
        $today = today_string();
        $date  = $pos->dateFrom($request->query('date'));

        $sales = Sale::with('lines')->where('sale_date', $date)->orderByDesc('id')->get();

        $byItem = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.sale_date', $date)
            ->selectRaw('sale_items.item_name as item_name, sale_items.unit as unit, SUM(sale_items.quantity) as qty, SUM(sale_items.line_total) as total')
            ->groupBy('sale_items.item_name', 'sale_items.unit')   // the same name sold in two units stays on two lines
            ->get()
            ->sortByDesc(fn ($r) => (float) $r->total)->values();

        $prev = date_offset(-1, $date);
        $next = date_offset(1, $date);

        return view('pos.daily', [
            'today'    => $today,
            'date'     => $date,
            'prev'     => $prev,
            'next'     => $next <= $today ? $next : null,
            'totals'   => $pos->dayTotals($date),
            'sales'    => $sales,
            'byItem'   => $byItem,
            'expenses' => Expense::where('expense_date', $date)->orderByDesc('id')->get(),
        ]);
    }

    /** Void (delete) a sale that was entered by mistake. */
    public function destroy(Request $request, Sale $sale, PosService $pos): RedirectResponse
    {
        DB::transaction(fn () => $sale->delete());   // its lines go with it

        return redirect()->route('pos.daily', ['date' => $pos->dateFrom($request->input('date', $request->query('date')))])
            ->with('success', 'Sale deleted.');
    }
}
