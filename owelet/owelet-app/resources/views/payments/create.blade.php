<x-layouts.app title="Record Payment" active="payments">

<x-page-header title="Record Payment" subtitle="Log money received from a customer. It is subtracted from what they owe."
               :back="['Payments', route('payments.index')]" />

<div class="card form-card">
    <x-form-errors />

    @if ($notOpenNotice)
        <div class="alert alert-info">That utang record is already fully paid or does not exist.</div>
    @endif

    @if ($open->isEmpty())
        <div class="alert alert-info">
            There are no unpaid utang records, so there is nothing to collect right now.
            <a href="{{ route('utang.create') }}">Add an utang record</a>.
        </div>
    @else
        <form method="post" action="{{ route('payments.store') }}">
            @csrf

            <div class="form-section">Which utang is being paid?</div>
            <div class="form-group">
                <label for="utang_id">Customer and Utang Record</label>
                <select id="utang_id" name="utang_id" required>
                    <option value="">-- Select utang record --</option>
                    @foreach ($open as $o)
                        <option value="{{ $o->id }}" @selected($utangId === $o->id)>
                            {{ $o->customer->full_name }} - Utang #{{ $o->id }}
                            (due {{ format_date($o->due_date) }}, remaining incl. interest {{ peso($o->balance) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-section">Payment details</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="amount_paid">Amount Paid (₱)</label>
                    <input type="number" id="amount_paid" name="amount_paid" value="{{ old('amount_paid') }}" step="0.01" min="0.01" inputmode="decimal" placeholder="0.00" required>
                </div>

                <div class="form-group">
                    <label for="payment_date">Payment Date</label>
                    <input type="date" id="payment_date" name="payment_date" value="{{ old('payment_date', $today) }}" max="{{ $today }}" required>
                </div>

                <div class="form-group span-2">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method">
                        @foreach ($methods as $m)
                            <option value="{{ $m }}" @selected(old('payment_method', 'Cash') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group span-2">
                    <label for="notes">Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Payment</button>
                <a href="{{ route('payments.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    @endif
</div>

</x-layouts.app>
