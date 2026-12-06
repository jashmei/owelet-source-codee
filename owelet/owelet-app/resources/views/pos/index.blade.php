<x-layouts.app title="Point of Sale" active="pos">

<x-page-header title="Point of Sale" />

<x-pos-tabs current="sell" :date="$today" />

<div class="stats-grid pos-stats">
    <x-stat-card label="Today's Earnings" :value="peso($totals['earnings'])" note="Sales plus utang payments" tone="success" icon="trend" />
    <x-stat-card label="Today's Expenses" :value="peso($totals['expense_total'])" note="Money spent today" tone="danger" icon="expense" />
    <x-stat-card label="Net Today" :value="peso($totals['net'])" note="Earnings minus expenses" icon="pos" />
</div>

<x-form-errors />

@if ($items->isEmpty())
    <div class="card">
        <p class="empty-state">
            There are no store items yet.
            <a href="{{ route('pos.items') }}">Add your store items</a> to start selling.
        </p>
    </div>
@else
<div class="pos-layout" data-pos>
    <section class="card pos-items" id="posItems">
        <div class="pos-items-head">
            <div>
                <h2 class="pos-title">Items</h2>
                <p class="pos-hint">Tap an item to add it to the sale.</p>
            </div>
            <a href="#posCart" class="btn btn-primary btn-sm pos-go-sale" data-pos-goto>Go to sale <span data-pos-goto-count></span> &darr;</a>
        </div>

        @php
            // The kind is saved on the item, or worked out from its name automatically (nothing to tag by hand).
            $kindCounts = $items->groupBy(fn ($it) => $it->kind())->map->count();
            $cats = $kindCounts->keys()->sort(fn ($a, $b) => $a === 'Other' ? 1 : ($b === 'Other' ? -1 : strcmp($a, $b)))->values();
        @endphp
        <div class="pos-filter">
            <div class="pos-filter-row">
                <input type="search" placeholder="Search items" aria-label="Search items" data-pos-search>
                <select aria-label="Sort items" data-pos-sort>
                    <option value="default">Sort: Default</option>
                    <option value="name">Name A–Z</option>
                    <option value="price-asc">Price: low to high</option>
                    <option value="price-desc">Price: high to low</option>
                </select>
            </div>
            <div class="pos-chips pos-kinds" role="group" aria-label="Filter by kind of item">
                <button type="button" class="pos-chip is-on" data-pos-chip="all">All <span>{{ $items->count() }}</span></button>
                <button type="button" class="pos-chip pos-chip-sale" data-pos-chip="cart">In sale <span data-pos-cart-count>0</span></button>
                @foreach ($cats as $c)
                    <button type="button" class="pos-chip" data-pos-chip="kind:{{ $c }}">{{ $c }} <span>{{ $kindCounts[$c] }}</span></button>
                @endforeach
            </div>
            <p class="pos-count" data-pos-count aria-live="polite">{{ $items->count() }} item(s)</p>
        </div>

        <div class="pos-grid" data-pos-grid>
            @foreach ($items as $it)
                <button type="button" class="pos-item" data-pos-item data-order="{{ $loop->index }}" data-id="{{ $it->id }}" data-name="{{ $it->name }}" data-price="{{ $it->price }}" data-unit="{{ unit_clean($it->unit) }}" data-cat="{{ $it->kind() }}" data-measured="{{ unit_measured($it->unit) ? 1 : 0 }}">
                    <span class="pos-item-qty" data-pos-badge hidden></span>
                    <span class="pos-item-name">{{ $it->name }}</span>
                    <span class="pos-item-price">{{ peso($it->price) }} <small>/ {{ unit_clean($it->unit) }}</small></span>
                </button>
            @endforeach
        </div>
        <p class="empty-state" data-pos-nomatch hidden>No items match. Try another search or filter.</p>
    </section>

    <form method="post" action="{{ route('pos.sell') }}" class="card pos-cart" id="posCart" data-pos-form>
        @csrf
        <div class="pos-cart-head"><h2 class="pos-title">Current sale</h2><span class="pos-cart-tools"><a href="#posItems" class="pos-back-link">&#8593; Items</a><button type="button" class="pos-clear-link" data-pos-clear>Clear</button></span></div>

        <div class="pos-lines" data-pos-lines></div>
        <p class="empty-state" data-pos-empty>Tap an item to add it.</p>

        <div class="pos-total-row"><span>Total</span><strong data-pos-total>&#8369;0.00</strong></div>

        <div class="form-group">
            <label for="payment_method">Payment</label>
            <select id="payment_method" name="payment_method" data-pos-method>
                @foreach ($methods as $m)
                    <option @selected(old('payment_method', 'Cash') === $m)>{{ $m }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" data-pos-cash>
            <label for="amount_received">Cash received (₱)</label>
            <input type="number" id="amount_received" name="amount_received" step="0.01" min="0" inputmode="decimal" placeholder="0.00" value="{{ old('amount_received') }}" data-pos-received>
            <p class="field-hint">Change: <strong data-pos-change>&#8369;0.00</strong></p>
        </div>

        <div class="form-actions pos-actions">
            <button type="submit" class="btn btn-primary btn-block" data-pos-submit disabled>Complete Sale</button>
        </div>
    </form>
</div>

@endif

<div class="card">
    <x-card-head title="Latest sales today" subtitle="Sales rung up so far today.">
        @if (Route::has('pos.daily'))
            <a href="{{ route('pos.daily') }}" class="card-link">Daily summary</a>
        @endif
    </x-card-head>
    @if ($recentSales->isEmpty())
        <p class="empty-state">No sales yet today.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Time</th><th>Method</th><th class="amount">Total</th></tr></thead>
                <tbody>
                @foreach ($recentSales as $s)
                    <tr>
                        <td>{{ $s->id }}</td>
                        <td>{{ $s->created_at->format('g:i A') }}</td>
                        <td>{{ $s->payment_method }}</td>
                        <td class="amount">{{ peso($s->total) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

</x-layouts.app>
