<x-layouts.app title="Utang Details" active="utang">

<x-page-header :title="'Utang #' . $utang->id" :subtitle="'Details of this utang for ' . $utang->customer->full_name . ', with its items and payments.'"
               :back="['Utang Records', route('utang.index')]">
    @if ($remaining > 0)
        <a href="{{ route('payments.create', ['utang_id' => $utang->id]) }}" class="btn btn-primary">Record Payment</a>
    @endif
    <a href="{{ route('utang.edit', $utang) }}" class="btn btn-secondary">Edit</a>
    <form method="post" action="{{ route('utang.destroy', $utang) }}" class="inline-form"
          data-confirm="Delete utang #{{ $utang->id }} and its payments? This cannot be undone.">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Delete</button>
    </form>
</x-page-header>

<div class="stats-grid">
    <x-stat-card label="Original Utang" :value="peso($original)" note="Amount borrowed" icon="utang" />
    <x-stat-card label="Interest" :value="peso($interest)" note="Added for late payment" tone="warning" icon="trend" />
    <x-stat-card label="Total Paid" :value="peso($totalPaid)" note="Payments received" tone="success" icon="payments" />
    <x-stat-card label="Remaining" :value="peso($remaining)" note="Still to be collected" tone="danger" icon="reminders" />
</div>

<div class="card">
    <x-card-head title="Utang Information" subtitle="Who borrowed, when, and the interest rule that applies." />
    <dl class="detail-list">
        <dt>Customer</dt>
        <dd><a href="{{ route('customers.show', $utang->customer_id) }}">{{ $utang->customer->full_name }}</a> ({{ $utang->customer->phone }})</dd>

        <dt>Status</dt>
        <dd><x-utang-status :status="$status" /></dd>

        <dt>Date Borrowed</dt>
        <dd>{{ format_date($utang->date_borrowed) }}</dd>

        <dt>Due Date</dt>
        <dd>{{ format_date($utang->due_date) }}</dd>

        <dt>Interest</dt>
        <dd>
            {{ $ruleText }}
            @if ($nextIncrease !== null)
                <br><span class="text-muted">Next increase on {{ format_date($nextIncrease) }}</span>
            @elseif ($utang->interest_frozen !== null || $remaining <= 0)
                <br><span class="text-muted">Interest stopped when this utang was fully paid.</span>
            @endif
        </dd>

        <dt>Extra note</dt>
        <dd>@if ($utang->notes){!! nl2br(e($utang->notes)) !!}@else<span class="text-muted">None</span>@endif</dd>
    </dl>
</div>

@if ($utang->items->isNotEmpty())
<div class="card">
    <x-card-head title="Items Taken" subtitle="What the customer took on credit." />
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="amount">Price per unit</th>
                    <th class="amount">Qty</th>
                    <th class="amount">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($utang->items as $it)
                    <tr>
                        <td>{{ $it->item_name }}</td>
                        <td class="amount">{{ price_per($it->unit_price, $it->unit) }}</td>
                        <td class="amount">{{ qty_unit($it->quantity, $it->unit) }}</td>
                        <td class="amount">{{ peso($it->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <x-card-head title="Payments on this Utang" subtitle="Every payment received for this record.">
        @if ($remaining > 0)
            <a href="{{ route('payments.create', ['utang_id' => $utang->id]) }}" class="card-link">Record Payment</a>
        @endif
    </x-card-head>
    @if ($payments->isEmpty())
        <p class="empty-state">No payments recorded yet.</p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>Date</th>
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
