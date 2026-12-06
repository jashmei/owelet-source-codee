<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Point of Sale > Expenses: money spent on the store, by day. */
class ExpenseController extends Controller
{
    public function index(Request $request, PosService $pos): View
    {
        $date     = $pos->dateFrom($request->query('date'));
        $expenses = Expense::where('expense_date', $date)->orderByDesc('id')->get();

        return view('pos.expenses', [
            'today'      => today_string(),
            'date'       => $date,
            'categories' => Expense::CATEGORIES,
            'expenses'   => $expenses,
            'total'      => round((float) $expenses->sum('amount'), 2),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $data = $request->expenseData();
        Expense::create($data);

        return redirect()->route('pos.expenses', ['date' => $data['expense_date']])->with('success', 'Expense saved.');
    }

    public function destroy(Request $request, Expense $expense, PosService $pos): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('pos.expenses', ['date' => $pos->dateFrom($request->input('date', $request->query('date')))])
            ->with('success', 'Expense deleted.');
    }
}
