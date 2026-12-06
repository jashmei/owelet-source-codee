{{-- Shared by Add and Edit utang. $utang is null when adding. --}}
@php
    $isEdit = $utang !== null;
    $mode   = old('interest_mode', $utang->interest_mode ?? 'default');
    $rate   = old('interest_rate', $utang->interest_rate ?? '');
    $period = old('interest_period_days', $utang->interest_period_days ?? '');
    $ic     = app(\App\Services\InterestCalculator::class)->config();
    $defaultText = $ic['enabled']
        ? 'Use the default from Settings (' . rtrim(rtrim(number_format($ic['rate'], 2), '0'), '.') . '% every ' . $ic['period_days'] . ' day(s) after the due date)'
        : 'Use the default from Settings (interest is currently OFF)';
@endphp

<div class="form-section">Who is borrowing?</div>
@if ($isEdit)
    <div class="form-group">
        <label>Customer</label>
        <input type="text" value="{{ $utang->customer->full_name }}" disabled>
    </div>
@else
    <div class="form-group">
        <label for="customer_id">Customer</label>
        <select id="customer_id" name="customer_id" required>
            <option value="">-- Select customer --</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected($customerId === $c->id)>{{ $c->full_name }} ({{ $c->phone }})</option>
            @endforeach
        </select>
    </div>
@endif

@php $hasItemRows = collect($itemRows)->contains(fn ($r) => (int) ($r['item_id'] ?? 0) > 0); @endphp
<div class="form-section">What was taken?<small>Optional. Press Add items to pick from your store list, or just type the amount below.</small></div>
<fieldset class="items-box {{ $hasItemRows ? '' : 'is-collapsed' }}" data-items-box>
    @if ($storeItems->isEmpty())
        <p class="field-hint">
            There are no store items yet.
            <a href="{{ safe_route('pos.items') }}">Add your store items</a>
            to pick them here. You can still type the amount yourself below.
        </p>
    @else
        <button type="button" class="btn btn-secondary btn-sm" data-items-open @if ($hasItemRows) hidden @endif>+ Add items</button>

        <div data-item-panel @unless ($hasItemRows) hidden @endunless>
            <div data-item-rows>
                @foreach ($itemRows as $row)
                    @if ((int) ($row['item_id'] ?? 0) > 0)
                        @include('utang._item_row', ['row' => $row])
                    @endif
                @endforeach
            </div>
            <template data-item-template>@include('utang._item_row', ['row' => []])</template>

            <div class="items-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-item-add>+ Add item</button>
                <div class="items-total">Items total: <strong data-items-total>&#8369;0.00</strong></div>
            </div>
            <p class="field-hint">When items are chosen, the amount below is worked out from them.</p>
        </div>
    @endif
</fieldset>

<div class="form-section">Amount and dates</div>
<div class="form-grid">
    <div class="form-group span-2">
        <label for="amount">Amount (₱)</label>
        <input type="number" id="amount" name="amount" value="{{ old('amount', $utang->amount ?? '') }}" step="0.01" min="0.01" inputmode="decimal" placeholder="0.00" required>
    </div>

    <div class="form-group">
        <label for="date_borrowed">Date Borrowed</label>
        <input type="date" id="date_borrowed" name="date_borrowed" value="{{ old('date_borrowed', substr((string) $defaults['date_borrowed'], 0, 10)) }}" required>
    </div>

    <div class="form-group">
        <label for="due_date">Due Date</label>
        <input type="date" id="due_date" name="due_date" value="{{ old('due_date', substr((string) $defaults['due_date'], 0, 10)) }}" required>
    </div>

    <div class="form-group span-2">
        <label for="notes">Extra note (optional)</label>
        <textarea id="notes" name="notes" rows="3" maxlength="1000">{{ old('notes', $utang->notes ?? '') }}</textarea>
    </div>
</div>

<div class="form-section">Late interest<small>Charged only after the due date has passed.</small></div>
<fieldset class="interest-box" data-interest-box>
    <div class="form-group">
        <label for="interest_mode">Interest for this utang</label>
        <select id="interest_mode" name="interest_mode" data-interest-mode>
            <option value="default" @selected($mode === 'default')>{{ $defaultText }}</option>
            <option value="custom" @selected($mode === 'custom')>Set a custom rate for this utang</option>
            <option value="none" @selected($mode === 'none')>No interest on this utang</option>
        </select>
    </div>

    <div class="interest-custom" data-interest-custom>
        <div class="form-group">
            <label for="interest_rate">Interest rate (%)</label>
            <input type="number" id="interest_rate" name="interest_rate" value="{{ $rate }}" step="0.01" min="0.01" max="100" inputmode="decimal" placeholder="5">
        </div>
        <div class="form-group">
            <label for="interest_period_days">Added every (days)</label>
            <input type="number" id="interest_period_days" name="interest_period_days" value="{{ $period }}" step="1" min="1" max="365" inputmode="numeric" placeholder="7">
            <p class="field-hint">7 = every week. Interest only starts after the due date.</p>
        </div>
    </div>
</fieldset>
