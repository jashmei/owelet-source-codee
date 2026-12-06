<x-layouts.app title="Expenses" active="pos">

<x-page-header title="Expenses" subtitle="Write down money spent on the store (stock, utilities, fare) so your daily profit is accurate." />

<x-pos-tabs current="expenses" :date="$date" />

<div class="settings-grid">
    <form method="post" action="{{ route('pos.expenses.store', ['date' => $date]) }}" class="card settings-form">
        @csrf
        <x-card-head title="Add expense" subtitle="Record something you paid for." />

        <x-form-errors />

        <div class="form-group">
            <label for="expense_date">Date</label>
            <input type="date" id="expense_date" name="expense_date" value="{{ old('expense_date', $date) }}" max="{{ $today }}" required>
        </div>
        <div class="form-group">
            <label for="category">Category</label>
            <select id="category" name="category">
                @foreach ($categories as $c)
                    <option @selected(old('category', $categories[0]) === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="description">What was it for?</label>
            <input type="text" id="description" name="description" value="{{ old('description') }}" maxlength="150" required placeholder="e.g. Bought 1 sack of rice">
        </div>
        <div class="form-group">
            <label for="amount">Amount (₱)</label>
            <input type="number" id="amount" name="amount" value="{{ old('amount') }}" step="0.01" min="0.01" inputmode="decimal" placeholder="0.00" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Expense</button>
        </div>
    </form>

    <div class="card">
        <x-card-head :title="'Expenses on ' . format_date($date)" subtitle="Choose another day to see its expenses." />
        <div class="toolbar">
            <form method="get" action="{{ route('pos.expenses') }}" class="search-form">
                <input type="date" name="date" value="{{ $date }}" max="{{ $today }}" aria-label="Date">
                <button type="submit" class="btn btn-secondary">Go to date</button>
            </form>
        </div>

        @if ($expenses->isEmpty())
            <p class="empty-state">No expenses recorded for this day.</p>
        @else
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead><tr><th>Category</th><th>Description</th><th class="amount">Amount</th><th class="col-actions">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($expenses as $x)
                        <tr>
                            <td data-label="Category">{{ $x->category }}</td>
                            <td data-label="Description">{{ $x->description }}</td>
                            <td class="amount" data-label="Amount">{{ peso($x->amount) }}</td>
                            <td class="col-actions">
                                <form method="post" action="{{ route('pos.expenses.destroy', ['expense' => $x, 'date' => $date]) }}" class="inline-form" data-confirm="Delete this expense?">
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
            <p class="table-note"><strong>Total: {{ peso($total) }}</strong></p>
        @endif
    </div>
</div>

</x-layouts.app>
