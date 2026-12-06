<x-layouts.app title="Daily Summary" active="pos">

<x-page-header title="Daily Summary" :subtitle="'Earnings, expenses and profit for ' . date('l, F j, Y', strtotime($date)) . '.'">
    <a href="{{ route('pos.daily', ['date' => $prev]) }}" class="btn btn-secondary">&larr; Previous day</a>
    @if ($next)
        <a href="{{ route('pos.daily', ['date' => $next]) }}" class="btn btn-secondary">Next day &rarr;</a>
    @endif
    @if ($date !== $today)
        <a href="{{ route('pos.daily') }}" class="btn btn-secondary">Today</a>
    @endif
</x-page-header>

<x-pos-tabs current="daily" :date="$date" />

<div class="stats-grid">
    <x-stat-card label="Total Earnings" :value="peso($totals['earnings'])" :note="peso($totals['sales_total']) . ' sales + ' . peso($totals['utang_collected']) . ' utang paid'" tone="success" icon="trend" />
    <x-stat-card label="Total Expenses" :value="peso($totals['expense_total'])" :note="$totals['expense_count'] . ' expense(s)'" tone="danger" icon="expense" />
    <x-stat-card :label="'Net ' . ($totals['net'] >= 0 ? 'Profit' : 'Loss')" :value="peso(abs($totals['net']))" note="Earnings minus expenses" :tone="$totals['net'] >= 0 ? 'success' : 'danger'" icon="pos" />
</div>

<div class="card">
    <x-card-head :title="'Sales (' . $totals['sales_count'] . ')'" subtitle="Every sale rung up on this day." />
    <div class="toolbar">
        <form method="get" action="{{ route('pos.daily') }}" class="search-form">
            <input type="date" name="date" value="{{ $date }}" max="{{ $today }}" aria-label="Jump to date">
            <button type="submit" class="btn btn-secondary">Go to date</button>
        </form>
    </div>
    @if ($sales->isEmpty())
        <p class="empty-state">No sales recorded for this day.</p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>#</th><th>Time</th><th>Items</th><th>Method</th><th class="amount">Total</th><th class="col-actions">Actions</th></tr></thead>
                <tbody>
                @foreach ($sales as $s)
                    <tr>
                        <td data-label="#">{{ $s->id }}</td>
                        <td data-label="Time">{{ $s->created_at->format('g:i A') }}</td>
                        <td data-label="Items">{{ $s->lines->map(fn ($l) => $l->item_name . ' ×' . qty_unit($l->quantity, $l->unit))->implode(', ') }}</td>
                        <td data-label="Method">{{ $s->payment_method }}</td>
                        <td class="amount" data-label="Total">{{ peso($s->total) }}</td>
                        <td class="col-actions">
                            <form method="post" action="{{ route('pos.sales.destroy', ['sale' => $s, 'date' => $date]) }}" class="inline-form"
                                  data-confirm="Delete sale #{{ $s->id }}? This removes it from the earnings.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@if ($byItem->isNotEmpty())
<div class="card">
    <x-card-head title="Items sold" subtitle="How much of each item was sold on this day, in the unit it was sold in." />
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Item</th><th class="amount">Qty</th><th class="amount">Sales</th></tr></thead>
            <tbody>
            @foreach ($byItem as $b)
                <tr>
                    <td>{{ $b->item_name }}</td>
                    <td class="amount">{{ qty_unit($b->qty, $b->unit) }}</td>
                    <td class="amount">{{ peso($b->total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <x-card-head :title="'Expenses (' . $totals['expense_count'] . ')'" subtitle="Money spent on this day.">
        <a href="{{ route('pos.expenses', ['date' => $date]) }}" class="card-link">Manage expenses</a>
    </x-card-head>
    @if ($expenses->isEmpty())
        <p class="empty-state">No expenses recorded for this day.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Category</th><th>Description</th><th class="amount">Amount</th></tr></thead>
                <tbody>
                @foreach ($expenses as $x)
                    <tr><td>{{ $x->category }}</td><td>{{ $x->description }}</td><td class="amount">{{ peso($x->amount) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

</x-layouts.app>
