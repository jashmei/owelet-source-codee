<x-layouts.app title="Customers" active="customers">

<x-page-header title="Customers" subtitle="The people who buy on credit. Open a customer to see everything they owe and have paid.">
    <a href="{{ route('customers.create') }}" class="btn btn-primary">Add Customer</a>
</x-page-header>

<div class="card">
    <div class="toolbar">
        <form method="get" action="{{ route('customers.index') }}" class="search-form">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search by name or phone number" aria-label="Search customers">
            <button type="submit" class="btn btn-secondary">Search</button>
            @if ($search !== '')
                <a href="{{ route('customers.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>
        <p class="toolbar-note">{{ $customers->count() }} customer(s)</p>
    </div>

    @if ($customers->isEmpty())
        <p class="empty-state">
            {{ $search !== '' ? 'No customers match your search.' : 'No customers yet. Click "Add Customer" to create the first one.' }}
        </p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th class="amount">Balance</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $c)
                        @php $balance = $balances[$c->id] ?? 0; @endphp
                        <tr>
                            <td data-label="Name"><a href="{{ route('customers.show', $c) }}">{{ $c->full_name }}</a></td>
                            <td data-label="Phone">{{ $c->phone }}</td>
                            <td data-label="Status">
                                <span class="badge {{ $c->isActive() ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($c->status) }}</span>
                            </td>
                            <td class="amount {{ $balance > 0 ? 'text-danger' : '' }}" data-label="Balance">{{ peso($balance) }}</td>
                            <td class="col-actions">
                                <div class="button-row">
                                    <a href="{{ route('customers.show', $c) }}" class="btn btn-secondary btn-sm">View</a>
                                    <a href="{{ route('customers.edit', $c) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="post" action="{{ route('customers.destroy', $c) }}" class="inline-form"
                                          data-confirm="Delete {{ $c->full_name }} and ALL their utang, payments and reminders? This cannot be undone.">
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
