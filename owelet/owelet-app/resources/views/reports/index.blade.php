<x-layouts.app title="Reports" active="reports">

<x-page-header title="Reports" subtitle="Totals for any date range, plus where your utang stands today.">
    <button type="button" class="btn btn-secondary no-print" data-print>Print</button>
</x-page-header>

<div class="card no-print">
    <x-card-head title="Choose a period" subtitle="Pick two dates, or use a quick choice. The first section below follows this period." />
    <form method="get" action="{{ route('reports.index') }}" class="filter-form">
        <div class="form-group">
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="{{ $from }}">
        </div>
        <div class="form-group">
            <label for="to">To</label>
            <input type="date" id="to" name="to" value="{{ $to }}">
        </div>
        <div class="form-group filter-buttons">
            <button type="submit" class="btn btn-primary">Apply</button>
            <a href="{{ route('reports.index') }}" class="btn btn-secondary">All time</a>
            <a href="{{ route('reports.index', ['from' => $monthStart, 'to' => $today]) }}" class="btn btn-secondary">This month</a>
            <a href="{{ route('reports.index', ['from' => $last30, 'to' => $today]) }}" class="btn btn-secondary">Last 30 days</a>
        </div>
    </form>
</div>

<div class="section-head">
    <h2 class="section-title">Period: {{ $periodLabel }}</h2>
    <p>These two cards follow the dates you chose above.</p>
</div>

<div class="stats-grid">
    <x-stat-card label="Total Utang Given" :value="peso($utangPeriod['total'])" :note="$utangPeriod['records'] . ' record(s) borrowed in this period'" icon="utang" />
    <x-stat-card label="Payments Collected" :value="peso($payPeriod['total'])" :note="$payPeriod['payments'] . ' payment(s) in this period'" tone="success" icon="payments" />
</div>

<div class="section-head">
    <h2 class="section-title">Current Snapshot</h2>
    <p>Always shows the situation as of today ({{ format_date($today) }}). It does not change with the dates above.</p>
</div>

<div class="stats-grid">
    <x-stat-card label="Total Customers" :value="number_format($totalCustomers)" note="In your records" icon="customers" />
    <x-stat-card label="Outstanding Balance" :value="peso($snap['outstanding'])" :note="$snap['open_records'] . ' unpaid record(s)'" tone="warning" icon="utang" />
    <x-stat-card label="Overdue Customers" :value="(string) $snap['overdue_customers']" :note="peso($snap['overdue_amount']) . ' overdue'" tone="danger" icon="reminders" />
    <x-stat-card label="Paid Records" :value="(string) $snap['paid_records']" note="Fully paid utang" tone="success" icon="check" />
</div>

<div class="grid-2">
    <div class="card">
        <x-card-head title="Collected by Payment Method" :subtitle="'Period: ' . $periodLabel" />
        @if ($byMethod->isEmpty())
            <p class="empty-state">No payments in this period.</p>
        @else
            @foreach ($byMethod as $m)
                @php $pct = $methodMax > 0 ? round(((float) $m->total / $methodMax) * 100) : 0; @endphp
                <div class="bar-row">
                    <div class="bar-label">
                        <span>{{ $m->payment_method }} ({{ (int) $m->payments }})</span>
                        <strong>{{ peso($m->total) }}</strong>
                    </div>
                    <div class="bar-track"><div class="bar-fill" style="width: {{ (int) $pct }}%;"></div></div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="card">
        <x-card-head title="Highest Balances" subtitle="The 5 customers who owe the most right now." />
        @if ($topDebtors->isEmpty())
            <p class="empty-state">Nobody owes anything right now.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Records</th>
                            <th class="amount">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topDebtors as $d)
                            <tr>
                                <td><a href="{{ route('customers.show', $d->id) }}">{{ $d->full_name }}</a></td>
                                <td>{{ $d->open_records }}</td>
                                <td class="amount">{{ peso($d->balance) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

</x-layouts.app>
