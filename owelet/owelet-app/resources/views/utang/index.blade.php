<x-layouts.app title="Utang Records" active="utang">

<x-page-header title="Utang Records" subtitle="Every amount borrowed on credit, with what is paid and what is still owed.">
    <a href="{{ route('utang.create') }}" class="btn btn-primary">Add Utang</a>
</x-page-header>

<div class="card">
    <div class="toolbar">
        <form method="get" action="{{ route('utang.index') }}" class="search-form">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search by customer name" aria-label="Search by customer name">
            <select name="status" class="filter-select" aria-label="Status">
                @foreach ($filters as $value => $label)
                    <option value="{{ $value }}" @selected($status === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary">Filter</button>
            @if ($status !== '' || $search !== '')
                <a href="{{ route('utang.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>
        <p class="toolbar-note">{{ $records->count() }} record(s)</p>
    </div>

    @if ($records->isEmpty())
        <p class="empty-state">
            {{ ($status !== '' || $search !== '') ? 'No utang records match your filter.' : 'No utang records yet. Click "Add Utang" to create the first one.' }}
        </p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Borrowed</th>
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
                        @php $interest = $r->interest; $st = $r->status; @endphp
                        <tr>
                            <td data-label="#">{{ $r->id }}</td>
                            <td data-label="Customer"><a href="{{ route('customers.show', $r->customer_id) }}">{{ $r->customer->full_name }}</a></td>
                            <td data-label="Borrowed">{{ format_date($r->date_borrowed) }}</td>
                            <td data-label="Due Date">{{ format_date($r->due_date) }}</td>
                            <td class="amount" data-label="Original">{{ peso($r->amount) }}</td>
                            <td class="amount {{ $interest > 0 ? 'text-danger' : 'text-muted' }}" data-label="Interest">{!! $interest > 0 ? '+' . e(peso($interest)) : '&mdash;' !!}</td>
                            <td class="amount" data-label="Paid">{{ peso($r->paid) }}</td>
                            <td class="amount" data-label="Remaining">{{ peso($r->balance) }}</td>
                            <td data-label="Status"><x-utang-status :status="$st" /></td>
                            <td class="col-actions">
                                <div class="button-row">
                                    @if ($st !== 'paid')
                                        <a href="{{ route('payments.create', ['utang_id' => $r->id]) }}" class="btn btn-primary btn-sm">Pay</a>
                                    @endif
                                    <a href="{{ route('utang.show', $r) }}" class="btn btn-secondary btn-sm">View</a>
                                    <a href="{{ route('utang.edit', $r) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="post" action="{{ route('utang.destroy', $r) }}" class="inline-form"
                                          data-confirm="Delete utang #{{ $r->id }} and its payments? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

</x-layouts.app>
