<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\PosService;
use App\Services\UtangItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Point of Sale > Sell: tap items, take the payment, complete the sale. Each sold line keeps a copy of the item's name, price and unit (pcs, kg ...). */
class PosController extends Controller
{
    public function index(PosService $pos): View
    {
        $today = today_string();

        return view('pos.index', [
            'today'       => $today,
            'items'       => Item::active()->orderBy('name')->get(),
            'totals'      => $pos->dayTotals($today),
            'recentSales' => Sale::where('sale_date', $today)->orderByDesc('id')->limit(5)->get(),
            'methods'     => Payment::METHODS,
        ]);
    }

    public function store(Request $request, UtangItemService $items): RedirectResponse
    {
        // The server works out the prices and the total again; the browser total is never trusted.
        [$lines, $total, $errors] = $items->parse($request->all());

        if (empty($lines) && empty($errors)) {
            $errors[] = 'Add at least one item to the sale.';
        }

        $method = (string) $request->input('payment_method', 'Cash');
        if (!in_array($method, Payment::METHODS, true)) {
            $errors[] = 'Invalid payment method.';
            $method   = 'Cash';
        }

        $receivedIn = trim(str_replace(',', '', (string) $request->input('amount_received', '')));
        $received   = $total;
        if ($method === 'Cash' && $receivedIn !== '') {
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $receivedIn)) {
                $errors[] = 'Cash received must be a valid amount.';
            } else {
                $received = (float) $receivedIn;
                if (round($received, 2) < round($total, 2) && empty($errors)) {
                    $errors[] = 'Cash received (' . peso($received) . ') is less than the total (' . peso($total) . ').';
                }
            }
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors(['sale' => $errors]);
        }

        $sale = DB::transaction(function () use ($lines, $total, $received, $method) {
            $sale = Sale::create([
                'sale_date'       => today_string(),
                'total'           => number_format($total, 2, '.', ''),
                'amount_received' => number_format($received, 2, '.', ''),
                'payment_method'  => $method,
            ]);
            foreach ($lines as $l) {
                SaleItem::create(['sale_id' => $sale->id] + $l);
            }
            return $sale;
        });

        $change = round($received - $total, 2);

        return redirect()->route('pos.index')->with('success', 'Sale #' . $sale->id . ' saved: ' . peso($total)
            . ($method === 'Cash' && $change > 0 ? '. Change: ' . peso($change) : '') . '.');
    }
}
