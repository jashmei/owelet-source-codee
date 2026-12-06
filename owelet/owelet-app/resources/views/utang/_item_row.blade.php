{{-- One "item taken" row. $row = ['item_id' => .., 'qty' => ..] (empty for the blank template). --}}
@php
    $selected    = (int) ($row['item_id'] ?? 0);
    $qtyValue    = $row['qty'] ?? '1';
    $locked      = ($selected && isset($lockedPrices[$selected])) ? (string) $lockedPrices[$selected] : '';
    $lockedUnit  = ($selected && isset($lockedUnits[$selected])) ? (string) $lockedUnits[$selected] : '';
    $chosen      = $storeItems->firstWhere('id', $selected);
    $unitNow     = $lockedUnit !== '' ? $lockedUnit : unit_clean($chosen->unit ?? null);
    $measured    = $selected ? unit_measured($unitNow) : false;
@endphp
<div class="item-row" data-item-row @if ($locked !== '') data-locked-id="{{ $selected }}" data-locked-price="{{ $locked }}" data-locked-unit="{{ $lockedUnit }}" @endif>
    <div class="item-combo" data-item-combo>
        <input type="text" class="item-search" placeholder="Tap to search item…" value="{{ $chosen->name ?? '' }}" autocomplete="off" aria-label="Search item" data-item-search>
        <div class="item-results" data-item-results hidden></div>
    <select name="item_id[]" aria-label="Item" data-item-select hidden>
        <option value="">-- Select item --</option>
        @foreach ($storeItems as $it)
            <option value="{{ $it->id }}" data-price="{{ $it->price }}" data-name="{{ $it->name }}" data-unit="{{ unit_clean($it->unit) }}" data-measured="{{ unit_measured($it->unit) ? 1 : 0 }}" @selected($selected === $it->id)>{{ $it->name }} - {{ price_per($it->price, $it->unit) }}{{ $it->is_active ? '' : ' (hidden)' }}</option>
        @endforeach
    </select>
    </div>
    <div class="item-qty-box">
        <input type="number" name="item_qty[]" value="{{ $qtyValue }}" min="0.01" step="any" inputmode="{{ $measured ? 'decimal' : 'numeric' }}" aria-label="Quantity" data-item-qty>
        <span class="item-unit" data-item-unit>{{ $selected ? $unitNow : '' }}</span>
    </div>
    <span class="item-line" data-item-line>&nbsp;</span>
    <button type="button" class="btn btn-secondary btn-sm" data-item-remove aria-label="Remove item">&times;</button>
</div>
