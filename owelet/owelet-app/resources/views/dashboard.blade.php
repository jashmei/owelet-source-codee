<x-layouts.app title="Dashboard" active="dashboard">
 
<x-page-header :title="$greeting . ', ' . $ownerFirst" :subtitle="'Here is where your utang stands today, ' . now()->format('l, F j, Y') . '.'">
    <a href="{{ safe_route('customers.create') }}" class="btn btn-secondary">Add Customer</a>
    <a href="{{ safe_route('utang.create') }}" class="btn btn-primary">Add Utang</a>
</x-page-header>
 
<div class="stats-grid">
    <x-stat-card label="Customers" :value="number_format($totalCustomers)" note="View all customers" icon="customers" :href="safe_route('customers.index', [], '')" />
    <x-stat-card label="Outstanding Utang" :value="peso($stats['outstanding'])" :note="peso($totalCollected) . ' collected so far'" icon="utang" :href="safe_route('utang.index', [], '')" />
    <x-stat-card label="Due Today" :value="peso($stats['due_today'])" note="View reminders" tone="warning" icon="clock" :href="safe_route('reminders.index', ['view' => 'due_today'], '')" />
    <x-stat-card label="Overdue" :value="peso($stats['overdue'])" :note="$stats['overdue_customers'] . ' customer(s)'" tone="danger" icon="reminders" :href="safe_route('reminders.index', ['view' => 'overdue'], '')" />
</div>
 
<div class="dash-grid">
    <div class="dash-main">
        <section class="card">
            <x-card-head title="Upcoming Due Dates" subtitle="Unpaid balances due in the next 7 days.">
                @if (Route::has('reminders.index'))
                    <a href="{{ route('reminders.index', ['view' => 'upcoming']) }}" class="card-link">View all</a>
                @endif
            </x-card-head>
 
            @if ($upcoming->isEmpty())
                <p class="empty-state">Nothing due in the next 7 days.</p>
            @else
                <ul class="list-rows">
                    @foreach ($upcoming as $row)
                        @php
                            $days = days_between($today, (string) $row->due_date);
                            $dueIn = $days === 0 ? 'Due today' : ($days === 1 ? 'Due tomorrow' : 'Due in ' . $days . ' days');
                        @endphp
                        <li class="list-row">
                            <div class="row-main">
                                <a class="row-name" href="{{ safe_route('customers.show', $row->customer_id) }}">{{ $row->customer->full_name }}</a>
                                <div class="row-sub">{{ $dueIn }} &middot; {{ format_date($row->due_date) }}</div>
                            </div>
                            <div class="row-side">
                                <div class="row-top">
                                    <div class="row-amount">{{ peso($row->balance) }}</div>
                                    @if ((string) $row->due_date === $today)
                                        <span class="badge badge-due">Due Today</span>
                                    @endif
                                </div>
                                <div class="row-actions">
                                    @include('partials.contact-buttons', ['links' => $upcomingLinks[$row->id] ?? null])
                                    <a href="{{ safe_route('payments.create', ['utang_id' => $row->id]) }}" class="btn btn-secondary btn-sm is-wide">Pay</a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
 
        <section class="card">
            <x-card-head title="Overdue Customers" subtitle="Unpaid balances past their due date.">
                @if (Route::has('reminders.index'))
                    <a href="{{ route('reminders.index', ['view' => 'overdue']) }}" class="card-link">View all</a>
                @endif
            </x-card-head>
 
            @if ($overdueList->isEmpty())
                <p class="empty-state">No overdue customers.</p>
            @else
                <ul class="list-rows">
                    @foreach ($overdueList as $row)
                        @php $daysLate = days_between((string) $row['oldest_due'], $today); @endphp
                        <li class="list-row">
                            <div class="row-main">
                                <a class="row-name" href="{{ safe_route('customers.show', $row['customer']->id) }}">{{ $row['customer']->full_name }}</a>
                                <div class="row-sub">
                                    @if (!empty($row['customer']->phone))
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $row['customer']->phone) }}">{{ $row['customer']->phone }}</a>
                                    @else
                                        No phone number
                                    @endif
                                </div>
                            </div>
                            <div class="row-side">
                                <div class="row-top">
                                    <div class="row-amount is-late">{{ peso($row['overdue_balance']) }}</div>
                                    <span class="badge badge-overdue">{{ $daysLate }} day(s) late</span>
                                </div>
                                <div class="row-actions">
                                    @include('partials.contact-buttons', ['links' => $overdueLinks[$row['customer']->id] ?? null])
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
 
    <aside class="dash-rail">
        <section class="card">
            <x-card-head title="Recent Transactions" subtitle="The latest utang and payments.">
                @if (Route::has('payments.index'))
                    <a href="{{ route('payments.index') }}" class="card-link">View all</a>
                @endif
            </x-card-head>
 
            @if ($recent->isEmpty())
                <p class="empty-state">No transactions yet.</p>
            @else
                <ul class="feed">
                    @foreach ($recent as $row)
                        @php $isPayment = $row['type'] !== 'Utang'; @endphp
                        <li class="feed-item">
                            <span class="feed-dot {{ $isPayment ? 'payment' : '' }}" aria-hidden="true">
                                {!! \App\Support\Icons::svg($isPayment ? 'payments' : 'utang') !!}
                            </span>
                            <div class="feed-body">
                                <div class="feed-top">
                                    <a class="row-name" href="{{ safe_route('customers.show', $row['customer_id']) }}">{{ $row['full_name'] }}</a>
                                    <span class="feed-amount">{{ peso($row['amount']) }}</span>
                                </div>
                                <div class="feed-sub">
                                    <span class="badge {{ $isPayment ? 'badge-type-payment' : 'badge-type-utang' }}">{{ $row['type'] }}</span>
                                    <span>{{ format_date($row['tx_date']) }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </aside>
</div>
 
</x-layouts.app>
 