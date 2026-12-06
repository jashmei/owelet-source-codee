<x-layouts.app title="Customer Profile" active="customers">

<x-page-header :title="$customer->full_name" subtitle="Customer profile: contact details, balances and full history."
               :back="['Customers', route('customers.index')]">
    @if (Route::has('utang.create'))
        <a href="{{ route('utang.create', ['customer_id' => $customer->id]) }}" class="btn btn-primary">Add Utang</a>
    @endif
    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary">Edit</a>
    <form method="post" action="{{ route('customers.destroy', $customer) }}" class="inline-form"
          data-confirm="Delete {{ $customer->full_name }}{{ $records->isNotEmpty() ? ' and ALL their ' . $records->count() . ' utang record(s), payments and reminders' : '' }}? This cannot be undone.">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Delete</button>
    </form>
</x-page-header>

<div class="stats-grid">
    <x-stat-card label="Total Utang" :value="peso($totalUtang)" note="Original amounts borrowed" icon="utang" />
    <x-stat-card label="Interest" :value="peso($totalInterest)" note="Added for late payment" tone="warning" icon="trend" />
    <x-stat-card label="Total Paid" :value="peso($totalPaid)" note="Payments received" tone="success" icon="payments" />
    <x-stat-card label="Remaining Balance" :value="peso($remaining)" note="Still to be collected" tone="danger" icon="reminders" />
</div>

<div class="card">
    <x-card-head title="Customer Information" subtitle="Contact details and account status." />
    <dl class="detail-list detail-list-cols">
        <dt>Name</dt>
        <dd>{{ $customer->full_name }}</dd>

        <dt>Phone</dt>
        <dd>{{ $customer->phone }}</dd>

        <dt>Address</dt>
        <dd>@if ($customer->address){{ $customer->address }}@else<span class="text-muted">Not provided</span>@endif</dd>

        <dt>Status</dt>
        <dd><span class="badge {{ $customer->isActive() ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($customer->status) }}</span></dd>

        <dt>Date Registered</dt>
        <dd>{{ format_date($customer->created_at) }}</dd>
    </dl>
</div>

<div class="card">
    <x-card-head title="Utang Records" subtitle="Each time this customer borrowed on credit.">
        @if (Route::has('utang.create'))
            <a href="{{ route('utang.create', ['customer_id' => $customer->id]) }}" class="card-link">Add Utang</a>
        @endif
    </x-card-head>

    @if ($records->isEmpty())
        <p class="empty-state">This customer has no utang records yet.</p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Due Date</th>
                        <th class="amount">Original</th>
                        <th class="amount">Interest</th>
                        <th class="amount">Paid</th>
                        <th class="amount">Remaining</th>
                        <th>Status</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $r)
                        @php $interest = $r->interest; @endphp
                        <tr>
                            <td data-label="#">{{ $r->id }}</td>
                            <td data-label="Due Date">{{ format_date($r->due_date) }}</td>
                            <td class="amount" data-label="Original">{{ peso($r->amount) }}</td>
                            <td class="amount {{ $interest > 0 ? 'text-danger' : 'text-muted' }}" data-label="Interest">{!! $interest > 0 ? '+' . e(peso($interest)) : '&mdash;' !!}</td>
                            <td class="amount" data-label="Paid">{{ peso($r->paid) }}</td>
                            <td class="amount" data-label="Remaining">{{ peso($r->balance) }}</td>
                            <td data-label="Status"><x-utang-status :status="$r->status" /></td>
                            <td class="col-actions">
                                <div class="button-row">
                                    @if ($r->status !== 'paid' && Route::has('payments.create'))
                                        <a href="{{ route('payments.create', ['utang_id' => $r->id]) }}" class="btn btn-primary btn-sm">Pay</a>
                                    @endif
                                    @if (Route::has('utang.show'))
                                        <a href="{{ route('utang.show', $r) }}" class="btn btn-secondary btn-sm">View</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <x-card-head title="Transaction History" subtitle="Utang, interest and payments in date order, with the running balance." />

    @if (empty($history))
        <p class="empty-state">This customer has no transactions yet.</p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th class="amount">Amount</th>
                        <th class="amount">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $row)
                        <tr>
                            <td data-label="Date">{{ format_date($row['tx_date']) }}</td>
                            <td data-label="Type">
                                <span class="badge {{ $row['type'] === 'Payment' ? 'badge-type-payment' : ($row['type'] === 'Interest' ? 'badge-overdue' : 'badge-type-utang') }}">{{ $row['type'] }}</span>
                            </td>
                            <td class="amount" data-label="Amount">{{ peso($row['amount']) }}</td>
                            <td class="amount" data-label="Balance">{{ peso($row['balance']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

</x-layouts.app>
