<x-layouts.app title="Payments" active="payments">

<x-page-header title="Payments" subtitle="Every payment received from customers. Use the filters to find a specific one.">
    <a href="{{ route('payments.create') }}" class="btn btn-primary">Record Payment</a>
</x-page-header>

<div class="stats-grid">
    <x-stat-card :label="$hasFilter ? 'Collected (filtered)' : 'Total Collected'" :value="peso($total)" :note="$hasFilter ? 'Matching your filters' : 'All payments received'" tone="success" icon="payments" />
    <x-stat-card label="Payments" :value="number_format($payments->count())" :note="$hasFilter ? 'Matching your filters' : 'Payments recorded'" icon="check" />
</div>

<div class="card">
    <div class="toolbar">
        <form method="get" action="{{ route('payments.index') }}" class="search-form">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search by customer name" aria-label="Search by customer name">
            <select name="method" class="filter-select" aria-label="Payment method">
                <option value="">All methods</option>
                @foreach ($methods as $m)
                    <option value="{{ $m }}" @selected($method === $m)>{{ $m }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $from }}" class="filter-date" aria-label="From date" title="From date">
            <input type="date" name="to" value="{{ $to }}" class="filter-date" aria-label="To date" title="To date">
            <button type="submit" class="btn btn-secondary">Filter</button>
            @if ($hasFilter)
                <a href="{{ route('payments.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>
    </div>

    @if ($payments->isEmpty())
        <p class="empty-state">
            {{ $hasFilter ? 'No payments match your filter.' : 'No payments recorded yet. Click "Record Payment" to add the first one.' }}
        </p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Utang</th>
                        <th class="amount">Amount</th>
                        <th>Method</th>
                        <th>Notes</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $p)
                        <tr>
                            <td data-label="Date">{{ format_date($p->payment_date) }}</td>
                            <td data-label="Customer"><a href="{{ route('customers.show', $p->utang->customer_id) }}">{{ $p->utang->customer->full_name }}</a></td>
                            <td data-label="Utang"><a href="{{ route('utang.show', $p->utang_id) }}">#{{ $p->utang_id }}</a></td>
                            <td class="amount" data-label="Amount">{{ peso($p->amount_paid) }}</td>
                            <td data-label="Method">{{ $p->payment_method }}</td>
                            <td data-label="Notes">{{ $p->notes }}</td>
                            <td class="col-actions">
                                <form method="post" action="{{ route('payments.destroy', $p) }}" class="inline-form"
                                      data-confirm="Delete this {{ peso($p->amount_paid) }} payment? The balance will go back up.">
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

</x-layouts.app>
